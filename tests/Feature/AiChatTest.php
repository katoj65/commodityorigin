<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureProfileIsComplete;
use App\Models\AiChat;
use App\Models\User;
use App\Services\AiChatService;
use App\Tools\SearchCoffeeListings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use App\Agents\BeanOriginChatAgent;
use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Responses\Data\ToolCall;
use Tests\TestCase;

class AiChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureProfileIsComplete::class);
        config(['ai.providers.openrouter.key' => 'test-key']);
        Sleep::fake();
    }

    public function test_chat_saves_the_exchange_only_after_a_successful_openrouter_response(): void
    {
        $user = User::factory()->create();
        $this->fakeOpenRouterReplies(['Check the market listing details before proceeding.']);

        $this->send($user, 'Find Arabica listings')
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ai_chats', ['user_id' => $user->id, 'role' => 'user', 'message' => 'Find Arabica listings']);
        $this->assertDatabaseHas('ai_chats', ['user_id' => $user->id, 'role' => 'assistant', 'message' => 'No eligible public listings matched those requirements on Bean Origin. You can adjust your search and try again.']);
        $this->assertDatabaseCount('ai_chats', 2);
    }

    public function test_streamed_chat_sends_text_deltas_and_saves_the_complete_exchange(): void
    {
        $user = User::factory()->create();
        BeanOriginChatAgent::fake(['A streamed reply.']);

        $response = $this->actingAs($user)
            ->withHeader('Accept', 'text/event-stream')
            ->post(route('chat.messages.store'), [
                'message' => 'Hello',
                'request_id' => (string) str()->uuid(),
            ])
            ->assertOk();

        $this->assertStringContainsString('text/event-stream', (string) $response->headers->get('Content-Type'));
        $stream = $response->streamedContent();
        $this->assertStringContainsString('event: delta', $stream);
        $this->assertStringContainsString('A streamed reply.', $stream);
        $this->assertStringContainsString('event: complete', $stream);
        $this->assertDatabaseCount('ai_chats', 2);
    }

    public function test_streamed_provider_retry_resets_partial_text_before_retrying(): void
    {
        $user = User::factory()->create();
        $attempt = 0;
        BeanOriginChatAgent::fake(function () use (&$attempt): string {
            $attempt++;
            if ($attempt === 1) {
                throw ProviderOverloadedException::forProvider('openrouter', 503, new \RuntimeException('Busy'));
            }

            return 'Recovered streamed reply.';
        });

        $response = $this->actingAs($user)
            ->withHeader('Accept', 'text/event-stream')
            ->post(route('chat.messages.store'), [
                'message' => 'Hello',
                'request_id' => (string) str()->uuid(),
            ])
            ->assertOk();

        $stream = $response->streamedContent();
        $this->assertStringContainsString('event: reset', $stream);
        $this->assertStringContainsString('Recovered streamed reply.', $stream);
        $this->assertDatabaseCount('ai_chats', 2);
        $this->assertSame(2, $attempt);
    }

    public function test_stream_request_keeps_validation_failures_as_json(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json, text/event-stream')
            ->post(route('chat.messages.store'), [
                'message' => '',
                'request_id' => (string) str()->uuid(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');
    }

    public function test_chat_performance_log_contains_timings_without_message_content(): void
    {
        $user = User::factory()->create();
        $requestId = (string) str()->uuid();
        BeanOriginChatAgent::fake(['A measurable reply.']);
        Log::shouldReceive('info')->once()->with('AI chat performance.', \Mockery::on(function (array $context) use ($requestId): bool {
            return ($context['request_id'] ?? null) === $requestId
                && isset($context['total_ms'], $context['database_query_count'], $context['database_ms'], $context['provider_steps'])
                && ! array_key_exists('message', $context)
                && ! array_key_exists('prompt', $context)
                && ! array_key_exists('api_key', $context);
        }));

        $this->actingAs($user)->postJson(route('chat.messages.store'), [
            'message' => 'This private prompt should not appear in logs.',
            'request_id' => $requestId,
        ])->assertOk();
    }

    public function test_streamed_discovery_preserves_tool_results_and_saved_cards(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $this->createDiscoveryListing($seller);
        BeanOriginChatAgent::fake([
            new ToolCall('stream-discovery-call', 'SearchCoffeeListings', ['coffee_type' => 'Robusta']),
            'I found one eligible listing.',
        ]);

        $response = $this->actingAs($buyer)
            ->withHeader('Accept', 'text/event-stream')
            ->post(route('chat.messages.store'), [
                'message' => 'Find Robusta coffee',
                'request_id' => (string) str()->uuid(),
            ])
            ->assertOk();

        $stream = $response->streamedContent();
        $this->assertStringContainsString('event: complete', $stream);
        $this->assertStringContainsString('CHAT-ROBUSTA-1', $stream);
        $this->assertDatabaseHas('ai_chats', [
            'user_id' => $buyer->id,
            'role' => 'assistant',
            'message' => 'I found 1 coffee listing on Bean Origin. Review the product cards below to check the recorded details. If one meets your needs, choose a quantity and add it to your cart.',
        ]);
    }

    public function test_identical_search_tool_calls_in_one_request_reuse_discovery_results(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $this->createDiscoveryListing($seller);
        BeanOriginChatAgent::fake([
            new ToolCall('duplicate-search-one', 'SearchCoffeeListings', ['coffee_type' => 'Robusta']),
            new ToolCall('duplicate-search-two', 'SearchCoffeeListings', ['coffee_type' => 'Robusta']),
            'I found one eligible listing.',
        ]);
        $marketSelects = 0;
        Event::listen(\Illuminate\Database\Events\QueryExecuted::class, function ($query) use (&$marketSelects): void {
            if (str_contains(strtolower($query->sql), 'from "markets"') || str_contains(strtolower($query->sql), 'from `markets`')) {
                $marketSelects++;
            }
        });

        $this->send($buyer, 'Find Robusta coffee')->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(1, $marketSelects);
    }

    public function test_shared_chat_history_does_not_rebuild_legacy_discovery_snapshots(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $this->createDiscoveryListing($seller);
        $requestId = (string) str()->uuid();
        AiChat::query()->create([
            'user_id' => $buyer->id,
            'role' => 'user',
            'status' => 'sent',
            'request_id' => $requestId,
            'message' => 'Find Robusta coffee from Uganda.',
        ]);
        $assistant = AiChat::query()->create([
            'user_id' => $buyer->id,
            'role' => 'assistant',
            'status' => 'sent',
            'request_id' => $requestId,
            'message' => 'Older reply without cards.',
        ]);

        $sharedMessages = app(AiChatService::class)->messagesForUser($buyer->id, rebuildLegacyDiscovery: false);

        $this->assertNull($sharedMessages->firstWhere('id', $assistant->id)->discovery_data);
        $this->assertSame('Older reply without cards.', $sharedMessages->firstWhere('id', $assistant->id)->message);
    }

    public function test_authenticated_json_submission_returns_and_persists_the_exchange_without_inertia_navigation(): void
    {
        $user = User::factory()->create();
        $requestId = (string) str()->uuid();
        $this->fakeOpenRouterReplies(['Real listings will be checked before you choose.']);

        $response = $this->actingAs($user)->postJson(route('chat.messages.store'), [
            'message' => 'Find Ugandan Arabica for Dubai',
            'request_id' => $requestId,
        ]);

        $response->assertOk()
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.0.role', 'user')
            ->assertJsonPath('messages.1.role', 'assistant');

        BeanOriginChatAgent::assertPrompted(fn ($prompt) => str_contains($prompt->agent->instructions, 'Coffee Pulse Uganda Limited')
            && str_contains($prompt->agent->instructions, 'do not claim coffee is unavailable elsewhere')
            && str_contains($prompt->agent->instructions, 'Report an offer only when linked in the result offers array')
            && str_contains($prompt->agent->instructions, 'Do not claim a separate full-record lookup')
            && str_contains($prompt->agent->instructions, 'leave any follow-up question to the interface')
            && str_contains($prompt->agent->instructions, 'Do not use Markdown, asterisks, or dash bullets')
            && str_contains($prompt->agent->instructions, 'Do not recommend a listing as best based only on lowest price')
            && collect($prompt->agent->tools)->contains(fn ($tool) => $tool instanceof SearchCoffeeListings));

        $this->assertDatabaseCount('ai_chats', 2);
    }

    public function test_discovery_results_are_saved_with_assistant_reply_and_returned_as_historical_snapshot(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $this->createDiscoveryListing($seller);
        BeanOriginChatAgent::fake([
            new ToolCall('discovery-call-1', 'SearchCoffeeListings', ['coffee_type' => 'Robusta']),
            'I found one eligible listing. Would you like to request a sample?',
        ]);

        $response = $this->actingAs($buyer)->postJson(route('chat.messages.store'), [
            'message' => 'Find Robusta coffee',
            'request_id' => (string) str()->uuid(),
        ])->assertOk()
            ->assertJsonPath('messages.1.discovery_data.count', 1)
            ->assertJsonPath('messages.1.discovery_data.results.0.coffee_type', 'Robusta')
            ->assertJsonPath('messages.1.discovery_data.results.0.listing_reference', 'CHAT-ROBUSTA-1');

        $assistant = AiChat::query()->where('role', 'assistant')->firstOrFail();
        $this->assertSame(1, $assistant->discovery_data['count']);
        $this->assertNotEmpty($assistant->discovery_data['captured_at']);
        $this->assertSame($response->json('messages.1.discovery_data'), $assistant->discovery_data);
    }

    public function test_search_without_model_tool_call_still_returns_real_database_cards_instead_of_model_table(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $this->createDiscoveryListing($seller);
        BeanOriginChatAgent::fake([
            'DEMO-ROBUSTA-01 costs USD 4.10. Open http://127.0.0.1:8000/market/129 for details.',
        ]);

        $response = $this->actingAs($buyer)->postJson(route('chat.messages.store'), [
            'message' => 'I need Robusta coffee from Uganda.',
            'request_id' => (string) str()->uuid(),
        ])->assertOk()
            ->assertJsonPath('messages.1.discovery_data.count', 1)
            ->assertJsonPath('messages.1.discovery_data.results.0.listing_reference', 'CHAT-ROBUSTA-1')
            ->assertJsonPath('messages.1.discovery_data.results.0.listing_price', '7.50')
            ->assertJsonPath('messages.1.discovery_data.results.0.available_quantity', 1200)
            ->assertJsonPath('messages.1.discovery_data.results.0.can_buy', true);

        $reply = $response->json('messages.1.message');
        $this->assertStringContainsString('product cards below', $reply);
        $this->assertStringNotContainsString('DEMO-ROBUSTA', $reply);
        $this->assertStringNotContainsString('127.0.0.1', $reply);
    }

    public function test_legacy_or_empty_discovery_reply_is_rendered_from_real_market_records_when_chat_history_loads(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $this->createDiscoveryListing($seller);
        $requestId = (string) str()->uuid();
        AiChat::query()->create([
            'user_id' => $buyer->id,
            'role' => 'user',
            'status' => 'sent',
            'request_id' => $requestId,
            'message' => 'I need Robusta coffee from Uganda.',
        ]);
        $oldReply = '**Current public Robusta listings** DEMO-ROBUSTA-01 USD 4.10';
        $assistant = AiChat::query()->create([
            'user_id' => $buyer->id,
            'role' => 'assistant',
            'status' => 'sent',
            'request_id' => $requestId,
            'message' => $oldReply,
            'discovery_data' => ['criteria' => ['coffee_type' => 'Robusta'], 'count' => 0, 'results' => []],
        ]);

        $messages = app(AiChatService::class)->messagesForUser($buyer->id, rebuildLegacyDiscovery: true);
        $renderedAssistant = $messages->firstWhere('id', $assistant->id);

        $this->assertSame(1, $renderedAssistant->discovery_data['count']);
        $this->assertSame('CHAT-ROBUSTA-1', $renderedAssistant->discovery_data['results'][0]['listing_reference']);
        $this->assertTrue($renderedAssistant->discovery_data['results'][0]['can_buy']);
        $this->assertStringContainsString('product cards below', $renderedAssistant->message);
        $this->assertSame($oldReply, $assistant->fresh()->message);
        $this->assertSame(0, $assistant->fresh()->discovery_data['count']);
    }

    public function test_standalone_obusta_query_loads_real_robusta_cards_from_marketplace_history(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $this->createDiscoveryListing($seller);
        $requestId = (string) str()->uuid();
        AiChat::query()->create([
            'user_id' => $buyer->id,
            'role' => 'user',
            'status' => 'sent',
            'request_id' => $requestId,
            'message' => 'obusta',
        ]);
        $assistant = AiChat::query()->create([
            'user_id' => $buyer->id,
            'role' => 'assistant',
            'status' => 'sent',
            'request_id' => $requestId,
            'message' => 'No results found.',
        ]);

        $renderedAssistant = app(AiChatService::class)->messagesForUser($buyer->id, rebuildLegacyDiscovery: true)->firstWhere('id', $assistant->id);

        $this->assertSame('Robusta', $renderedAssistant->discovery_data['criteria']['coffee_type']);
        $this->assertSame('CHAT-ROBUSTA-1', $renderedAssistant->discovery_data['results'][0]['listing_reference']);
        $this->assertTrue($renderedAssistant->discovery_data['results'][0]['can_buy']);
    }

    public function test_no_results_are_saved_as_an_accurate_marketplace_scoped_snapshot(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        BeanOriginChatAgent::fake([
            new ToolCall('discovery-call-empty', 'SearchCoffeeListings', ['coffee_type' => 'Robusta']),
            'No matching eligible listing was found on Bean Origin for those criteria.',
        ]);

        $response = $this->actingAs($buyer)->postJson(route('chat.messages.store'), [
            'message' => 'Find Robusta coffee',
            'request_id' => (string) str()->uuid(),
        ])->assertOk()
            ->assertJsonPath('messages.1.discovery_data.count', 0)
            ->assertJsonCount(0, 'messages.1.discovery_data.results')
            ->assertJsonPath('messages.1.discovery_data.message', 'No eligible public listing record was found in the Bean Origin marketplace for these criteria. This does not establish whether coffee is available elsewhere.');
    }

    public function test_follow_up_prompt_receives_only_the_authenticated_users_bounded_listing_snapshot(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $this->createDiscoveryListing($seller);
        BeanOriginChatAgent::fake([
            new ToolCall('discovery-context-call', 'SearchCoffeeListings', ['coffee_type' => 'Robusta']),
            'One current marketplace match was found.',
            'The saved snapshot identifies that listing by reference.',
        ]);

        $this->actingAs($buyer)->postJson(route('chat.messages.store'), [
            'message' => 'Find Robusta coffee',
            'request_id' => (string) str()->uuid(),
        ])->assertOk();

        $this->actingAs($buyer)->postJson(route('chat.messages.store'), [
            'message' => 'Tell me about CHAT-ROBUSTA-1',
            'request_id' => (string) str()->uuid(),
        ])->assertOk();

        BeanOriginChatAgent::assertPrompted(fn ($prompt) => $prompt->prompt === 'Tell me about CHAT-ROBUSTA-1'
            && str_contains($prompt->agent->instructions, 'historical snapshot')
            && str_contains($prompt->agent->instructions, 'CHAT-ROBUSTA-1')
            && str_contains($prompt->agent->instructions, 're-run search_coffee_listings'));
    }

    public function test_ai_comparison_revalidates_two_selected_listings_and_highlights_its_recommendation(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $first = $this->createDiscoveryListing($seller, 'CHAT-R-101', 'Natural', 7.5);
        $second = $this->createDiscoveryListing($seller, 'CHAT-R-102', 'Washed', 8.25);
        $results = app(\App\Services\CoffeeDiscoveryService::class)->search([
            'coffee_type' => 'Robusta',
            'origin_country' => 'Uganda',
        ], $buyer->id);
        $this->saveComparisonContext($buyer, $results);
        BeanOriginChatAgent::fake([
            'I would prioritize CHAT-R-102 because its recorded details best suit the stated requirements.',
        ]);

        $response = $this->actingAs($buyer)->postJson(route('chat.messages.store'), [
            'message' => 'Compare CHAT-R-101 and CHAT-R-102 for my Robusta Uganda requirements.',
            'request_id' => (string) str()->uuid(),
        ])->assertOk()
            ->assertJsonPath('messages.1.discovery_data.is_comparison', true)
            ->assertJsonPath('messages.1.discovery_data.count', 2)
            ->assertJsonPath('messages.1.discovery_data.recommended_listing_id', $second->id)
            ->assertJsonPath('messages.1.discovery_data.results.0.can_buy', true);

        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            array_column($response->json('messages.1.discovery_data.results'), 'listing_id'),
        );
        BeanOriginChatAgent::assertPrompted(fn ($prompt) => str_contains($prompt->agent->instructions, 'Current listing data JSON:')
            && str_contains($prompt->agent->instructions, 'Do not recommend by lowest price alone')
            && str_contains($prompt->agent->instructions, 'strengths and weaknesses')
            && str_contains($prompt->agent->instructions, 'trade-off'));
    }

    public function test_ai_comparison_revalidates_three_selected_listings_and_recommends_only_an_exact_match(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $first = $this->createDiscoveryListing($seller, 'CHAT-R-201', 'Natural', 7.5);
        $second = $this->createDiscoveryListing($seller, 'CHAT-R-202', 'Washed', 8.25);
        $third = $this->createDiscoveryListing($seller, 'CHAT-R-203', 'Honey', 9.0);
        $results = app(\App\Services\CoffeeDiscoveryService::class)->search([
            'coffee_type' => 'Robusta',
            'origin_country' => 'Uganda',
        ], $buyer->id);
        $this->saveComparisonContext($buyer, $results);
        BeanOriginChatAgent::fake([
            'All three meet your stated origin and coffee type. Their processing methods and asking prices differ. Recommendation: CHAT-R-203',
        ]);

        $response = $this->actingAs($buyer)->postJson(route('chat.messages.store'), [
            'message' => 'Compare CHAT-R-201, CHAT-R-202, and CHAT-R-203.',
            'request_id' => (string) str()->uuid(),
        ])->assertOk()
            ->assertJsonPath('messages.1.discovery_data.is_comparison', true)
            ->assertJsonPath('messages.1.discovery_data.count', 3)
            ->assertJsonPath('messages.1.discovery_data.recommended_listing_id', $third->id);

        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id, $third->id],
            array_column($response->json('messages.1.discovery_data.results'), 'listing_id'),
        );
    }

    public function test_ai_comparison_never_highlights_an_alternative_as_the_recommendation(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $exact = $this->createDiscoveryListing($seller, 'CHAT-R-301');
        $alternative = $this->createDiscoveryListing($seller, 'CHAT-R-302');
        $alternative->update(['metadata' => ['type' => 'Robusta', 'origin' => 'Kenya']]);
        $results = app(\App\Services\CoffeeDiscoveryService::class)->search([
            'coffee_type' => 'Robusta',
            'origin_country' => 'Uganda',
        ], $buyer->id);
        $this->saveComparisonContext($buyer, $results);
        BeanOriginChatAgent::fake([
            'The Kenya listing does not meet your Uganda origin requirement. Recommendation: CHAT-R-302',
        ]);

        $response = $this->actingAs($buyer)->postJson(route('chat.messages.store'), [
            'message' => 'Compare CHAT-R-301 and CHAT-R-302 for Robusta from Uganda.',
            'request_id' => (string) str()->uuid(),
        ])->assertOk()
            ->assertJsonPath('messages.1.discovery_data.recommended_listing_id', $exact->id);

        $this->assertSame('alternative', collect($response->json('messages.1.discovery_data.results'))
            ->firstWhere('listing_id', $alternative->id)['match']);
        $this->assertStringNotContainsString('CHAT-R-302', $response->json('messages.1.message'));
    }

    public function test_ai_comparison_fallback_uses_price_only_when_recorded_specifications_are_equal(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $first = $this->createDiscoveryListing($seller, 'CHAT-R-401', 'Natural', 8.0);
        $second = $this->createDiscoveryListing($seller, 'CHAT-R-402', 'Natural', 6.5);
        $results = app(\App\Services\CoffeeDiscoveryService::class)->search([
            'coffee_type' => 'Robusta',
            'origin_country' => 'Uganda',
        ], $buyer->id);
        $this->saveComparisonContext($buyer, $results);
        BeanOriginChatAgent::fake([
            'Both exact matches have the same recorded origin, processing, grade, and delivery information.',
        ]);

        $response = $this->actingAs($buyer)->postJson(route('chat.messages.store'), [
            'message' => 'Compare CHAT-R-401 and CHAT-R-402 for Robusta from Uganda.',
            'request_id' => (string) str()->uuid(),
        ])->assertOk()
            ->assertJsonPath('messages.1.discovery_data.recommended_listing_id', $second->id);

        $this->assertStringContainsString('lower asking price', $response->json('messages.1.message'));
        $this->assertNotSame($first->id, $response->json('messages.1.discovery_data.recommended_listing_id'));
    }

    public function test_json_submission_replay_returns_the_original_exchange_without_duplicate_records(): void
    {
        $user = User::factory()->create();
        $requestId = (string) str()->uuid();
        $this->fakeOpenRouterReplies(['A single saved reply.']);
        $payload = ['message' => 'Search Uganda coffee', 'request_id' => $requestId];

        $first = $this->actingAs($user)->postJson(route('chat.messages.store'), $payload)->assertOk();
        $replay = $this->actingAs($user)->postJson(route('chat.messages.store'), $payload)->assertOk();

        $this->assertSame($first->json('messages'), $replay->json('messages'));
        $this->assertDatabaseCount('ai_chats', 2);
    }

    public function test_json_chat_route_requires_session_authentication(): void
    {
        $this->postJson(route('chat.messages.store'), [
            'message' => 'Find Ugandan coffee',
            'request_id' => (string) str()->uuid(),
        ])->assertUnauthorized();

        $this->assertDatabaseCount('ai_chats', 0);
    }

    public function test_chat_context_is_scoped_to_the_authenticated_user(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();
        BeanOriginChatAgent::fake(['First private exchange.', 'Second private exchange.']);

        $this->send($firstUser, 'First private message')->assertRedirect();
        $this->send($secondUser, 'Second private message')->assertRedirect();

        BeanOriginChatAgent::assertPrompted(fn ($prompt) => $prompt->prompt === 'Second private message'
            && $prompt->agent->messages() === []);
        $this->assertCount(2, app(AiChatService::class)->messagesForUser($firstUser->id));
        $this->assertCount(2, app(AiChatService::class)->messagesForUser($secondUser->id));
    }

    public function test_temporary_503_is_retried_and_chat_only_gateway_does_not_add_sdk_retries(): void
    {
        $user = User::factory()->create();
        Http::fakeSequence()->push(['error' => ['message' => 'busy']], 503, ['Retry-After' => '1'])
            ->push(['choices' => [['message' => ['content' => 'Recovered reply.']]]], 200);

        $this->send($user, 'Find Arabica listings')
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['model'] === 'openrouter/free');
        $this->assertDatabaseCount('ai_chats', 2);
        Sleep::assertSleptTimes(1);
    }

    public function test_repeated_503_responses_exhaust_three_total_attempts_without_saving_messages(): void
    {
        $user = User::factory()->create();
        Http::fake(fn () => Http::response(['error' => ['message' => 'busy']], 503, ['Retry-After' => '1']));

        $this->send($user, 'Find Arabica listings')
            ->assertRedirect(route('chat.index'))
            ->assertSessionHasErrors('message');

        Http::assertSentCount(3);
        $this->assertDatabaseCount('ai_chats', 0);
        Sleep::assertSleptTimes(2);
    }

    public function test_retry_after_date_header_is_respected(): void
    {
        $user = User::factory()->create();
        $retryAfter = gmdate('D, d M Y H:i:s', time() + 1).' GMT';
        Http::fakeSequence()->push(['error' => ['message' => 'busy']], 503, ['Retry-After' => $retryAfter])
            ->push(['choices' => [['message' => ['content' => 'Recovered.']]]], 200);

        $this->send($user, 'Hello')->assertRedirect()->assertSessionHasNoErrors();

        Http::assertSentCount(2);
        Sleep::assertSlept(fn ($duration) => $duration->totalMicroseconds >= 500_000, 1);
    }

    public function test_retry_sleep_never_exceeds_two_and_a_half_second_budget_when_next_backoff_does_not_fit(): void
    {
        $user = User::factory()->create();
        Http::fakeSequence()
            ->push(['error' => ['message' => 'busy']], 503, ['Retry-After' => '2'])
            ->push(['error' => ['message' => 'busy']], 503)
            ->push(['error' => ['message' => 'busy']], 503);

        $this->send($user, 'Hello')->assertSessionHasErrors('message');

        $this->assertGreaterThanOrEqual(2, Http::recorded()->count());
        $this->assertLessThanOrEqual(3, Http::recorded()->count());
        $totalWaitMs = 0;
        Sleep::assertSlept(function ($duration) use (&$totalWaitMs): bool {
            $totalWaitMs += $duration->totalMicroseconds / 1000;
            return true;
        });
        $this->assertLessThanOrEqual(2500, $totalWaitMs);
        $this->assertDatabaseCount('ai_chats', 0);
    }

    public function test_rate_limited_429_is_retried(): void
    {
        $user = User::factory()->create();
        Http::fakeSequence()->push(['error' => ['message' => 'rate limited']], 429)
            ->push(['choices' => [['message' => ['content' => 'Reply after rate limit.']]]], 200);

        $this->send($user, 'Hello')->assertRedirect()->assertSessionHasNoErrors();
        Http::assertSentCount(2);
        $this->assertDatabaseCount('ai_chats', 2);
    }

    public function test_temporary_connection_failure_is_retried(): void
    {
        $user = User::factory()->create();
        $attempts = 0;
        BeanOriginChatAgent::fake(function () use (&$attempts) {
            $attempts++;
            if ($attempts === 1) {
                throw ProviderConnectionException::forProvider('openrouter');
            }
            return 'Connection recovered.';
        });

        $this->send($user, 'Hello')->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, $attempts);
    }

    public function test_invalid_api_key_is_not_retried(): void
    {
        $user = User::factory()->create();
        $attempts = 0;
        BeanOriginChatAgent::fake(function () use (&$attempts) {
            $attempts++;
            throw new InvalidApiKeyException('openrouter', Http::response(['error' => ['message' => 'bad key']], 401));
        });

        $this->send($user, 'Hello')->assertSessionHasErrors('message');
        $this->assertSame(1, $attempts);
        $this->assertDatabaseCount('ai_chats', 0);
        Sleep::assertNeverSlept();
    }

    public function test_quota_or_billing_failure_is_not_retried(): void
    {
        $user = User::factory()->create();
        $attempts = 0;
        BeanOriginChatAgent::fake(function () use (&$attempts) {
            $attempts++;
            throw InsufficientCreditsException::forProvider('openrouter');
        });

        $this->send($user, 'Hello')->assertSessionHasErrors('message');
        $this->assertSame(1, $attempts);
        $this->assertDatabaseCount('ai_chats', 0);
        Sleep::assertNeverSlept();
    }

    public function test_openrouter_quota_payload_on_429_is_not_retried(): void
    {
        $user = User::factory()->create();
        Http::fake(fn () => Http::response([
            'error' => [
                'type' => 'insufficient_quota',
                'code' => 'insufficient_quota',
                'message' => 'Quota exceeded for this project.',
            ],
        ], 429, ['Retry-After' => '1']));

        $this->send($user, 'Hello')->assertSessionHasErrors('message');

        Http::assertSentCount(1);
        $this->assertDatabaseCount('ai_chats', 0);
        Sleep::assertNeverSlept();
    }

    public function test_openrouter_structured_rate_limit_payload_on_429_is_retried(): void
    {
        $user = User::factory()->create();
        Http::fakeSequence()
            ->push(['error' => ['code' => 'rate_limit_exceeded', 'type' => 'rate_limit_exceeded', 'message' => 'Too many requests.']], 429)
            ->push(['choices' => [['message' => ['content' => 'Recovered.']]]], 200);

        $this->send($user, 'Hello')->assertRedirect()->assertSessionHasNoErrors();

        Http::assertSentCount(2);
        $this->assertDatabaseCount('ai_chats', 2);
    }

    public function test_openrouter_billing_payload_is_not_retried(): void
    {
        $user = User::factory()->create();
        Http::fake(fn () => Http::response([
            'error' => [
                'code' => 403,
                'status' => 'BILLING_DISABLED',
                'message' => 'Billing is not enabled for this project.',
                'details' => [['reason' => 'billingNotEnabled']],
            ],
        ], 403));

        $this->send($user, 'Hello')->assertSessionHasErrors('message');

        Http::assertSentCount(1);
        $this->assertDatabaseCount('ai_chats', 0);
        Sleep::assertNeverSlept();
    }

    public function test_failed_request_keeps_the_message_and_request_identifier_in_old_input_for_retry(): void
    {
        $user = User::factory()->create();
        BeanOriginChatAgent::fake(fn () => throw ProviderOverloadedException::forProvider('openrouter'));
        $requestId = (string) str()->uuid();

        $this->actingAs($user)->from(route('chat.index'))->post(route('chat.store'), [
            'message' => 'Keep this draft for later',
            'request_id' => $requestId,
        ])->assertRedirect(route('chat.index'))
            ->assertSessionHasErrors('message')
            ->assertSessionHas('_old_input.message', 'Keep this draft for later')
            ->assertSessionHas('_old_input.request_id', $requestId);

        $this->assertDatabaseCount('ai_chats', 0);
    }

    public function test_repeated_submission_with_same_request_id_does_not_duplicate_conversation_records(): void
    {
        $user = User::factory()->create();
        $requestId = (string) str()->uuid();
        $this->fakeOpenRouterReplies(['One saved reply.']);

        $this->send($user, 'Only once', $requestId)->assertRedirect();
        $this->send($user, 'Only once', $requestId)->assertRedirect();

        $this->assertDatabaseCount('ai_chats', 2);
    }

    public function test_same_request_id_with_different_message_is_rejected(): void
    {
        $user = User::factory()->create();
        $requestId = (string) str()->uuid();
        $this->fakeOpenRouterReplies(['Original reply.']);

        $this->send($user, 'Original message', $requestId)->assertRedirect();
        $this->send($user, 'Different message', $requestId)
            ->assertRedirect(route('chat.index'))
            ->assertSessionHasErrors('message');

        $this->assertDatabaseCount('ai_chats', 2);
        $this->assertDatabaseHas('ai_chats', ['user_id' => $user->id, 'role' => 'user', 'request_id' => $requestId, 'message' => 'Original message']);
    }

    public function test_database_unique_index_resolves_a_concurrent_same_request_race(): void
    {
        $user = User::factory()->create();
        $requestId = (string) str()->uuid();
        BeanOriginChatAgent::fake(function () use ($user, $requestId) {
            AiChat::query()->create(['user_id' => $user->id, 'role' => 'user', 'request_id' => $requestId, 'message' => 'Same payload']);
            AiChat::query()->create(['user_id' => $user->id, 'role' => 'assistant', 'request_id' => $requestId, 'message' => 'First committed reply']);

            return 'Second provider reply';
        });

        $this->send($user, 'Same payload', $requestId)->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseCount('ai_chats', 2);
        $this->assertDatabaseHas('ai_chats', ['user_id' => $user->id, 'role' => 'assistant', 'request_id' => $requestId, 'message' => 'First committed reply']);
    }

    public function test_cache_clearing_does_not_remove_database_idempotency(): void
    {
        $user = User::factory()->create();
        $requestId = (string) str()->uuid();
        $this->fakeOpenRouterReplies(['Original reply.']);

        $this->send($user, 'Original message', $requestId)->assertRedirect();
        Cache::flush();
        $this->travel(2)->days();
        $this->send($user, 'Original message', $requestId)->assertRedirect();

        $this->assertDatabaseCount('ai_chats', 2);
    }

    public function test_database_unique_constraint_prevents_duplicate_roles_for_a_request_id(): void
    {
        $user = User::factory()->create();
        $requestId = (string) str()->uuid();
        AiChat::query()->create(['user_id' => $user->id, 'role' => 'user', 'request_id' => $requestId, 'message' => 'Message']);

        $this->expectException(QueryException::class);
        AiChat::query()->create(['user_id' => $user->id, 'role' => 'user', 'request_id' => $requestId, 'message' => 'Message']);
    }

    public function test_failed_database_exchange_recording_is_not_reported_as_success(): void
    {
        $user = User::factory()->create();
        $this->fakeOpenRouterReplies(['Provider response is available.']);
        AiChat::creating(function (): void {
            throw new \RuntimeException('idempotent write failed');
        });

        try {
            $this->send($user, 'Hello')
                ->assertRedirect(route('chat.index'))
                ->assertSessionHasErrors('message');
        } finally {
            Event::forget('eloquent.creating: '.AiChat::class);
        }

        $this->assertDatabaseCount('ai_chats', 0);
    }

    public function test_missing_openrouter_configuration_does_not_call_provider_or_write_messages(): void
    {
        $user = User::factory()->create();
        config(['ai.providers.openrouter.key' => null]);

        $this->send($user, 'Find Arabica listings')->assertSessionHasErrors('message');
        $this->assertDatabaseCount('ai_chats', 0);
    }

    public function test_unexpected_submission_failure_returns_a_visible_message_and_keeps_the_draft(): void
    {
        $user = User::factory()->create();
        $service = \Mockery::mock(AiChatService::class);
        $service->shouldReceive('sendMessage')->once()->andThrow(new \RuntimeException('internal cache failure'));
        $this->app->instance(AiChatService::class, $service);
        $requestId = (string) str()->uuid();

        $this->actingAs($user)->from(route('chat.index'))->post(route('chat.store'), [
            'message' => 'Please keep my draft',
            'request_id' => $requestId,
        ])->assertRedirect(route('chat.index'))
            ->assertSessionHasErrors(['message' => 'The message could not be completed. Your draft is still here. Please refresh the chat before retrying.'])
            ->assertSessionHas('_old_input.message', 'Please keep my draft')
            ->assertSessionHas('_old_input.request_id', $requestId);

        $this->assertDatabaseCount('ai_chats', 0);
    }

    private function send(User $user, string $message, ?string $requestId = null)
    {
        return $this->actingAs($user)->from(route('chat.index'))->post(route('chat.store'), [
            'message' => $message,
            'request_id' => $requestId ?? (string) str()->uuid(),
        ]);
    }

    private function fakeOpenRouterReplies(array $replies): void
    {
        BeanOriginChatAgent::fake($replies);
    }

    private function createDiscoveryListing(User $seller, string $reference = 'CHAT-ROBUSTA-1', string $process = 'Natural', float $price = 7.5): \App\Models\Market
    {
        $lot = \App\Models\Lot::query()->create([
            'user_id' => $seller->id,
            'lot_number' => $reference,
            'process' => $process,
            'grade' => 'AA',
            'variety' => 'Robusta',
            'origin' => 'Uganda',
            'quantity_bags' => 20,
            'bag_weight_kg' => 60,
            'net_weight_kg' => 1200,
            'status' => 'listing_ready',
        ]);
        return \App\Models\Market::query()->create([
            'lot_id' => $lot->id,
            'user_id' => $seller->id,
            'title' => "Uganda Robusta {$process}",
            'quantity' => 1200,
            'available_quantity' => 1200,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => $price,
            'minimum_order_quantity' => 50,
            'status' => 'live',
            'is_public' => true,
            'metadata' => ['type' => 'Robusta', 'origin' => 'Uganda'],
        ]);
    }

    /** @param array<int, array<string, mixed>> $results */
    private function saveComparisonContext(User $buyer, array $results): void
    {
        $requestId = (string) str()->uuid();
        AiChat::query()->create([
            'user_id' => $buyer->id,
            'role' => 'user',
            'status' => 'sent',
            'request_id' => $requestId,
            'message' => 'Find Robusta coffee from Uganda',
        ]);
        AiChat::query()->create([
            'user_id' => $buyer->id,
            'role' => 'assistant',
            'status' => 'sent',
            'request_id' => $requestId,
            'message' => 'I found current listings.',
            'discovery_data' => [
                'criteria' => ['coffee_type' => 'Robusta', 'origin_country' => 'Uganda'],
                'count' => count($results),
                'results' => $results,
                'captured_at' => now()->toIso8601String(),
            ],
        ]);
    }
}
