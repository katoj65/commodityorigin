<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\InventoryActivationCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class InventoryActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_inventory_automatically_creates_one_pending_inventory_and_displays_a_five_digit_code(): void
    {
        $this->travelTo(now()->startOfSecond());
        $user = $this->userWithProfile();
        $this->useCodes('00123');
        Notification::fake();
        Queue::fake();

        $this->assertDatabaseMissing('inventories', ['user_id' => $user->id]);

        $this->actingAs($user)->get(route('inventory.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Inventory/Inventory')
                ->where('inventoryState', 'pending_activation')
                ->where('activationCode', '00123')
                ->where('activationRemainingSeconds', 3600)
            );

        $inventory = Inventory::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(Inventory::STATUS_PENDING_ACTIVATION, $inventory->status);
        $this->assertTrue(Hash::check('00123', $inventory->activation_code_hash));
        $this->assertSame(now()->addHour()->timestamp, $inventory->activation_code_expires_at->timestamp);

        Notification::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_refresh_reuses_the_valid_pending_code_without_generating_another_inventory_or_code(): void
    {
        $this->travelTo(now()->startOfSecond());
        $user = $this->userWithProfile();
        $this->useCodes('00987', '22222');

        $this->actingAs($user)->get(route('inventory.index'))
            ->assertInertia(fn ($page) => $page->where('activationCode', '00987'));
        $inventory = Inventory::query()->where('user_id', $user->id)->firstOrFail();
        $originalExpiry = $inventory->activation_code_expires_at->timestamp;

        $this->travel(5)->minutes();
        $this->actingAs($user)->get(route('inventory.index'))
            ->assertInertia(fn ($page) => $page
                ->where('activationCode', '00987')
                ->where('activationRemainingSeconds', 3300)
            );

        $this->assertSame($originalExpiry, $inventory->fresh()->activation_code_expires_at->timestamp);
        $this->assertDatabaseCount('inventories', 1);
    }

    public function test_user_with_unverified_email_can_open_inventory_and_activate_without_redirect(): void
    {
        $user = $this->userWithProfile(verified: false);
        $this->useCodes('40621');
        Notification::fake();
        Queue::fake();

        $this->actingAs($user)->get(route('inventory.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Inventory/Inventory')
                ->where('inventoryState', 'pending_activation')
                ->where('activationCode', '40621')
                ->missing('accountVerified')
            )
            ->assertDontSee('Account verification required')
            ->assertDontSee('Verify account');

        $this->actingAs($user)->post(route('inventory.verify-code'), ['code' => '40621'])
            ->assertRedirect(route('inventory.index'));

        $this->assertDatabaseHas('inventories', [
            'user_id' => $user->id,
            'status' => Inventory::STATUS_ACTIVE,
        ]);
        Notification::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_expired_pending_code_is_replaced_when_inventory_page_is_opened(): void
    {
        $this->travelTo(now()->startOfSecond());
        $user = $this->userWithProfile();
        $this->useCodes('32109', '00987');

        $this->actingAs($user)->get(route('inventory.index'))->assertInertia(fn ($page) => $page->where('activationCode', '32109'));
        $inventory = Inventory::query()->where('user_id', $user->id)->firstOrFail();
        $inventory->forceFill(['activation_code_expires_at' => now()->subSecond()])->save();

        $this->actingAs($user)->get(route('inventory.index'))
            ->assertInertia(fn ($page) => $page
                ->where('inventoryState', 'pending_activation')
                ->where('activationCode', '00987')
                ->where('activationRemainingSeconds', 3600)
            );

        $inventory->refresh();
        $this->assertTrue(Hash::check('00987', $inventory->activation_code_hash));
        $this->assertFalse(Hash::check('32109', $inventory->activation_code_hash));
        $this->assertDatabaseCount('inventories', 1);
        $this->actingAs($user)->from(route('inventory.index'))
            ->post(route('inventory.verify-code'), ['code' => '32109'])
            ->assertSessionHasErrors('code');
    }

    public function test_correct_code_including_leading_zeroes_activates_inventory_once(): void
    {
        $user = $this->userWithProfile();
        $this->useCodes('00042');

        $this->actingAs($user)->get(route('inventory.index'))
            ->assertInertia(fn ($page) => $page->where('activationCode', '00042'));

        $this->actingAs($user)->post(route('inventory.verify-code'), ['code' => '00042'])
            ->assertRedirect(route('inventory.index'));

        $inventory = Inventory::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(Inventory::STATUS_ACTIVE, $inventory->status);
        $this->assertNotNull($inventory->activated_at);
        $this->assertNull($inventory->activation_code_hash);
        $this->assertNull($inventory->activation_code_expires_at);
        $this->assertDatabaseCount('inventories', 1);

        $this->actingAs($user)->get(route('inventory.index'))
            ->assertInertia(fn ($page) => $page->where('inventoryState', 'active')->where('activationCode', null));
        $this->actingAs($user)->from(route('inventory.index'))
            ->post(route('inventory.verify-code'), ['code' => '00042'])
            ->assertSessionHasErrors('code');
    }

    public function test_incorrect_expired_and_consumed_codes_are_rejected(): void
    {
        $user = $this->userWithProfile();
        $this->useCodes('82714');
        $this->actingAs($user)->get(route('inventory.index'));

        $this->actingAs($user)->from(route('inventory.index'))
            ->post(route('inventory.verify-code'), ['code' => '11111'])
            ->assertSessionHasErrors('code');
        $this->assertSame(1, Inventory::query()->where('user_id', $user->id)->value('activation_attempts'));

        $this->travel(1)->hour();
        $this->actingAs($user)->from(route('inventory.index'))
            ->post(route('inventory.verify-code'), ['code' => '82714'])
            ->assertSessionHasErrors('code');

        // A page load after expiration issues a replacement; the expired code stays invalid.
        $this->useCodes('88112');
        $this->actingAs($user)->get(route('inventory.index'));
        $this->actingAs($user)->post(route('inventory.verify-code'), ['code' => '82714'])
            ->assertSessionHasErrors('code');
        $this->actingAs($user)->post(route('inventory.verify-code'), ['code' => '88112'])
            ->assertRedirect(route('inventory.index'));
        $this->actingAs($user)->from(route('inventory.index'))
            ->post(route('inventory.verify-code'), ['code' => '88112'])
            ->assertSessionHasErrors('code');
    }

    public function test_active_inventory_opens_directly_without_generating_another_code(): void
    {
        $user = $this->userWithProfile();
        $inventory = Inventory::query()->create([
            'user_id' => $user->id,
            'status' => Inventory::STATUS_ACTIVE,
            'activated_at' => now(),
        ]);

        $this->useCodes();
        $this->actingAs($user)->get(route('inventory.index'))
            ->assertInertia(fn ($page) => $page
                ->where('inventoryState', 'active')
                ->where('activationCode', null)
                ->has('farmCollections')
                ->has('batches')
                ->has('lots')
            );

        $this->assertSame(Inventory::STATUS_ACTIVE, $inventory->fresh()->status);
        $this->assertDatabaseCount('inventories', 1);
    }

    public function test_code_generator_returns_exactly_five_numeric_digits(): void
    {
        $this->assertMatchesRegularExpression('/^\d{5}$/', app(InventoryActivationCodeGenerator::class)->generate());
    }

    public function test_activation_code_is_scoped_to_its_owner_and_inventory_is_not_duplicated(): void
    {
        $owner = $this->userWithProfile();
        $otherUser = $this->userWithProfile();
        $this->useCodes('46280', '13579');

        $this->actingAs($owner)->get(route('inventory.index'))
            ->assertInertia(fn ($page) => $page->where('activationCode', '46280'));
        $this->actingAs($otherUser)->from(route('inventory.index'))
            ->post(route('inventory.verify-code'), ['code' => '46280'])
            ->assertSessionHasErrors('code');

        $this->actingAs($owner)->get(route('inventory.index'))
            ->assertInertia(fn ($page) => $page->where('activationCode', '46280'));

        $this->assertDatabaseCount('inventories', 1);
        $this->assertDatabaseHas('inventories', [
            'user_id' => $owner->id,
            'status' => Inventory::STATUS_PENDING_ACTIVATION,
        ]);
        $this->assertDatabaseMissing('inventories', ['user_id' => $otherUser->id]);
    }

    public function test_activation_code_is_not_returned_by_unrelated_response_and_no_email_is_sent(): void
    {
        $user = $this->userWithProfile();
        $this->useCodes('00123');
        Notification::fake();
        Queue::fake();

        $this->actingAs($user)->get(route('inventory.index'))
            ->assertInertia(fn ($page) => $page->where('activationCode', '00123'));
        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('00123');

        Notification::assertNothingSent();
        Queue::assertNothingPushed();
    }

    private function useCodes(string ...$codes): void
    {
        $generator = new class($codes) extends InventoryActivationCodeGenerator
        {
            public function __construct(private array $codes)
            {
            }

            public function generate(): string
            {
                if ($this->codes === []) {
                    throw new \RuntimeException('Unexpected activation code generation.');
                }

                return array_shift($this->codes);
            }
        };

        $this->app->instance(InventoryActivationCodeGenerator::class, $generator);
    }

    private function userWithProfile(bool $verified = true): User
    {
        $user = User::factory()->create([
            'role' => 'user',
            'trade_role' => 'seller',
            'email_verified_at' => $verified ? now() : null,
        ]);

        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }
}
