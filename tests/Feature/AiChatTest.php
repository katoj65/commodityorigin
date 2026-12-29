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
use Illuminate\Support\Sleep;
use App\Agents\BeanOriginChatAgent;
use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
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
        $this->assertDatabaseHas('ai_chats', ['user_id' => $user->id, 'role' => 'assistant', 'message' => 'Check the market listing details before proceeding.']);
        $this->assertDatabaseCount('ai_chats', 2);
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
            && collect($prompt->agent->tools)->contains(fn ($tool) => $tool instanceof SearchCoffeeListings));

        $this->assertDatabaseCount('ai_chats', 2);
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

    public function test_repeated_503_responses_exhaust_four_total_attempts_without_saving_messages(): void
    {
        $user = User::factory()->create();
        Http::fake(fn () => Http::response(['error' => ['message' => 'busy']], 503, ['Retry-After' => '1']));

        $this->send($user, 'Find Arabica listings')
            ->assertRedirect(route('chat.index'))
            ->assertSessionHasErrors('message');

        Http::assertSentCount(4);
        $this->assertDatabaseCount('ai_chats', 0);
        Sleep::assertSleptTimes(3);
    }

    public function test_retry_after_date_header_is_respected(): void
    {
        $user = User::factory()->create();
        $retryAfter = gmdate('D, d M Y H:i:s', time() + 4).' GMT';
        Http::fakeSequence()->push(['error' => ['message' => 'busy']], 503, ['Retry-After' => $retryAfter])
            ->push(['choices' => [['message' => ['content' => 'Recovered.']]]], 200);

        $this->send($user, 'Hello')->assertRedirect()->assertSessionHasNoErrors();

        Http::assertSentCount(2);
        Sleep::assertSlept(fn ($duration) => $duration->totalMicroseconds >= 3_000_000, 1);
    }

    public function test_retry_sleep_never_exceeds_eight_second_budget_when_next_backoff_does_not_fit(): void
    {
        $user = User::factory()->create();
        Http::fakeSequence()
            ->push(['error' => ['message' => 'busy']], 503, ['Retry-After' => '7'])
            ->push(['error' => ['message' => 'busy']], 503)
            ->push(['error' => ['message' => 'busy']], 503);

        $this->send($user, 'Hello')->assertSessionHasErrors('message');

        Http::assertSentCount(3);
        $totalWaitMs = 0;
        Sleep::assertSlept(function ($duration) use (&$totalWaitMs): bool {
            $totalWaitMs += $duration->totalMicroseconds / 1000;
            return true;
        }, 2);
        $this->assertLessThanOrEqual(8000, $totalWaitMs);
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
}
