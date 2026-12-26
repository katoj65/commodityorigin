<?php

namespace Tests\Feature;

use App\Models\Farm;
use App\Models\FarmCollection;
use App\Models\Farmer;
use App\Models\Agent;
use App\Models\AgentSubscription;
use App\Models\User;
use App\Models\UserFarmOwnership;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FarmOwnershipCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_create_farm_linked_to_existing_farmer_without_creating_a_login(): void
    {
        $administrator = $this->userWithProfile('admin');
        $farmer = $this->farmer();
        $userCount = User::query()->count();

        $response = $this->actingAs($administrator)->post(route('farm.store'), $this->validFarmData($farmer, 'Farm for Managed Farmer'));

        $farm = Farm::query()->where('name', 'Farm for Managed Farmer')->firstOrFail();
        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertSame($farmer->id, $farm->farmer_id);
        $this->assertSame($administrator->id, $farm->created_by_user_id);
        $this->assertNull($farm->user_id);
        $this->assertSame($userCount, User::query()->count());
        $this->assertDatabaseCount('user_farm_ownership', 0);

        $this->actingAs($administrator)->get(route('farm.show', $farm))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Farm/FarmProfile')
                ->where('farm.farmer.id', $farmer->id)
                ->where('farm.farmer.full_name', 'Grace Auma')
                ->where('farm.creator.id', $administrator->id)
                ->where('farm.user', null)
                ->has('owners', 0)
            );

        $this->actingAs($administrator)->get(route('farm.mine'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Farm/MyFarms')
                ->has('farms', 1)
                ->where('farms.0.creator.id', $administrator->id)
                ->where('farms.0.farmer.full_name', 'Grace Auma')
            );
    }

    public function test_multiple_farms_can_be_associated_with_one_farmer(): void
    {
        $administrator = $this->userWithProfile('admin');
        $farmer = $this->farmer();

        foreach (['North Farm', 'South Farm'] as $index => $name) {
            $this->actingAs($administrator)
                ->post(route('farm.store'), $this->validFarmData($farmer, $name, $index))
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(2, $farmer->farms()->count());
        $this->assertDatabaseHas('farms', ['farmer_id' => $farmer->id, 'name' => 'North Farm']);
        $this->assertDatabaseHas('farms', ['farmer_id' => $farmer->id, 'name' => 'South Farm']);
    }

    public function test_farmer_selection_list_contains_only_active_minimal_records(): void
    {
        $administrator = $this->userWithProfile('admin');
        $activeFarmer = $this->farmer();
        $this->farmer('inactive');

        $this->actingAs($administrator)->get(route('farm.mine'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Farm/MyFarms')
                ->has('farmers', 1)
                ->where('farmers.0.id', $activeFarmer->id)
                ->where('farmers.0.farmer_number', $activeFarmer->farmer_number)
                ->missing('farmers.0.email')
                ->missing('farmers.0.national_id')
            );
    }

    public function test_missing_or_invalid_farmer_is_rejected_without_creating_a_farm_or_login(): void
    {
        $administrator = $this->userWithProfile('admin');
        $farmer = $this->farmer();
        $inactiveFarmer = $this->farmer('inactive');
        $userCount = User::query()->count();
        $validData = $this->validFarmData($farmer, 'Invalid Association Farm');

        $this->actingAs($administrator)
            ->post(route('farm.store'), array_diff_key($validData, ['farmer_id' => true]))
            ->assertSessionHasErrors('farmer_id');

        $this->actingAs($administrator)
            ->post(route('farm.store'), [...$validData, 'farmer_id' => 999999])
            ->assertSessionHasErrors('farmer_id');

        $this->actingAs($administrator)
            ->post(route('farm.store'), [...$validData, 'farmer_id' => $inactiveFarmer->id])
            ->assertSessionHasErrors('farmer_id');

        $this->assertDatabaseCount('farms', 0);
        $this->assertSame($userCount, User::query()->count());
    }

    public function test_existing_user_farm_ownership_records_still_display_and_remain_unchanged(): void
    {
        $administrator = $this->userWithProfile('admin');
        $legacyOwner = User::factory()->create(['email' => 'legacy-owner@example.com']);
        $farm = Farm::query()->create([
            'user_id' => $administrator->id,
            'name' => 'Legacy Ownership Farm',
            'country' => 'Uganda',
            'region' => 'Central',
            'district' => 'Masaka',
            'tel' => '+256700111222',
            'email' => 'legacy-farm@example.com',
        ]);
        $ownership = UserFarmOwnership::query()->create([
            'farm_id' => $farm->id,
            'user_id' => $legacyOwner->id,
            'ownership_percentage' => 40,
            'is_primary' => true,
        ]);

        $this->actingAs($administrator)->get(route('farm.show', $farm))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Farm/FarmProfile')
                ->where('farm.legacy_user.id', $administrator->id)
                ->where('farm.user.id', $administrator->id)
                ->has('owners', 1)
                ->where('owners.0.id', $ownership->id)
                ->where('owners.0.email', 'legacy-owner@example.com')
                ->where('owners.0.ownership_percentage', 40)
            );

        $this->assertDatabaseHas('user_farm_ownership', [
            'id' => $ownership->id,
            'farm_id' => $farm->id,
            'user_id' => $legacyOwner->id,
        ]);
    }

    public function test_deleting_a_farmer_keeps_the_farm_and_its_administrator_recording_user(): void
    {
        $administrator = $this->userWithProfile('admin');
        $farmer = $this->farmer();
        $this->actingAs($administrator)->post(route('farm.store'), $this->validFarmData($farmer, 'Preserved Farm'));
        $farm = Farm::query()->where('name', 'Preserved Farm')->firstOrFail();

        $farmer->delete();

        $this->assertDatabaseHas('farms', [
            'id' => $farm->id,
            'farmer_id' => null,
            'created_by_user_id' => $administrator->id,
            'user_id' => null,
            'name' => 'Preserved Farm',
        ]);
    }

    public function test_deleting_farm_creator_preserves_farm_and_nulls_audit_attribution(): void
    {
        $administrator = $this->userWithProfile('admin');
        $farmer = $this->farmer();
        $farm = Farm::query()->create([
            'farmer_id' => $farmer->id,
            'created_by_user_id' => $administrator->id,
            'user_id' => $administrator->id,
            'name' => 'Creator Deletion Farm',
            'country' => 'Uganda',
            'region' => 'Central',
            'district' => 'Masaka',
        ]);

        $administrator->delete();

        $this->assertDatabaseHas('farms', [
            'id' => $farm->id,
            'farmer_id' => $farmer->id,
            'created_by_user_id' => null,
            'user_id' => null,
            'name' => 'Creator Deletion Farm',
        ]);
    }

    public function test_new_farm_creation_does_not_rewrite_existing_legacy_user_links(): void
    {
        $administrator = $this->userWithProfile('admin');
        $legacyAccount = User::factory()->create();
        $legacyFarm = Farm::query()->create([
            'user_id' => $legacyAccount->id,
            'name' => 'Legacy User Link Farm',
            'country' => 'Uganda',
            'region' => 'Central',
            'district' => 'Masaka',
        ]);

        $this->actingAs($administrator)
            ->post(route('farm.store'), $this->validFarmData($this->farmer(), 'New Creator Audit Farm'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('farms', [
            'id' => $legacyFarm->id,
            'user_id' => $legacyAccount->id,
            'created_by_user_id' => null,
        ]);
        $this->assertDatabaseHas('farms', [
            'name' => 'New Creator Audit Farm',
            'user_id' => null,
            'created_by_user_id' => $administrator->id,
        ]);
    }

    public function test_farm_creation_and_view_authorization_remain_enforced(): void
    {
        $administrator = $this->userWithProfile('admin');
        $unauthorizedUser = $this->userWithProfile('buyer');
        $agentUser = $this->userWithProfile('buyer');
        $agent = Agent::query()->create([
            'name' => 'Farmer Agent',
            'agent_type' => 'farmer_agent',
            'action' => 'test',
            'status' => 'active',
        ]);
        AgentSubscription::query()->create([
            'user_id' => $agentUser->id,
            'agent_id' => $agent->id,
            'subscription_type' => 'free',
            'token' => Str::random(40),
            'expiry_date' => now()->addYear(),
        ]);
        $farmer = $this->farmer();
        $farmData = $this->validFarmData($farmer, 'Authorized Farm');

        $this->actingAs($unauthorizedUser)
            ->post(route('farm.store'), $farmData)
            ->assertForbidden();
        $this->assertDatabaseCount('farms', 0);

        $this->actingAs($agentUser)
            ->post(route('farm.store'), $farmData)
            ->assertForbidden();
        $this->assertDatabaseCount('farms', 0);

        $this->actingAs($administrator)->post(route('farm.store'), $farmData)->assertSessionHasNoErrors();
        $farm = Farm::query()->where('name', 'Authorized Farm')->firstOrFail();

        $this->actingAs($unauthorizedUser)->get(route('farm.show', $farm))->assertForbidden();
        $this->actingAs($administrator)->get(route('farm.show', $farm))->assertOk();
    }

    public function test_administrator_can_edit_and_archive_a_farm_without_losing_collection_or_legacy_links(): void
    {
        $administrator = $this->userWithProfile('admin');
        $legacyUser = User::factory()->create(['role' => 'buyer']);
        $farmer = $this->farmer();
        $farm = Farm::query()->create([
            'farmer_id' => $farmer->id,
            'created_by_user_id' => $administrator->id,
            'user_id' => $legacyUser->id,
            'name' => 'Retained Farm',
            'status' => 'active',
        ]);
        $collection = FarmCollection::query()->create([
            'farm_id' => $farm->id,
            'user_id' => $administrator->id,
            'collection_date' => now()->toDateString(),
            'coffee_type' => 'Arabica',
            'quantity' => 100,
            'unit' => 'kg',
        ]);

        $this->actingAs($administrator)->patch(route('farm.update', $farm), [
            'name' => 'Retained Farm Updated',
            'district' => 'Masaka',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($administrator)->delete(route('farm.destroy', $farm))
            ->assertRedirect(route('farmer.show', $farmer));

        $this->assertDatabaseHas('farms', [
            'id' => $farm->id,
            'farmer_id' => $farmer->id,
            'created_by_user_id' => $administrator->id,
            'user_id' => $legacyUser->id,
            'name' => 'Retained Farm Updated',
            'status' => 'active',
        ]);
        $this->assertNotNull($farm->fresh()->archived_at);
        $this->assertDatabaseHas('farm_collections', [
            'id' => $collection->id,
            'farm_id' => $farm->id,
        ]);

        $this->actingAs($administrator)->get(route('farm.show', $farm))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('farm.is_archived', true)
                ->where('canEdit', false)
                ->where('canRestore', true)
                ->has('collections', 1));

        $this->actingAs($administrator)->get(route('farmer.show', $farmer))
            ->assertInertia(fn (Assert $page) => $page
                ->has('farms', 1)
                ->where('farms.0.is_archived', true));
    }

    public function test_administrator_can_restore_a_farm_and_its_previous_status_is_preserved(): void
    {
        $administrator = $this->userWithProfile('admin');
        $farm = Farm::query()->create([
            'name' => 'Inactive Archived Farm',
            'status' => 'inactive',
        ]);
        $farm->forceFill(['archived_at' => now()])->save();

        $this->actingAs($administrator)->patch(route('farm.restore', $farm))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('farms', [
            'id' => $farm->id,
            'status' => 'inactive',
            'archived_at' => null,
        ]);
    }

    public function test_database_rejects_hard_deletion_of_a_farm_with_history(): void
    {
        $farm = Farm::query()->create(['name' => 'Restricted Farm']);
        $collection = FarmCollection::query()->create([
            'farm_id' => $farm->id,
            'collection_date' => now()->toDateString(),
            'coffee_type' => 'Arabica',
            'quantity' => 100,
            'unit' => 'kg',
        ]);

        try {
            $farm->delete();
            $this->fail('A farm with dependent history must not be hard-deleted.');
        } catch (QueryException) {
            $this->assertDatabaseHas('farms', ['id' => $farm->id]);
            $this->assertDatabaseHas('farm_collections', ['id' => $collection->id, 'farm_id' => $farm->id]);
        }
    }

    public function test_non_administrator_cannot_edit_or_archive_a_legacy_linked_farm(): void
    {
        $administrator = $this->userWithProfile('admin');
        $legacyUser = $this->userWithProfile('buyer');
        $farm = Farm::query()->create([
            'created_by_user_id' => $administrator->id,
            'user_id' => $legacyUser->id,
            'name' => 'Protected Farm',
        ]);

        $this->actingAs($legacyUser)->patch(route('farm.update', $farm), ['name' => 'Changed'])
            ->assertForbidden();
        $this->actingAs($legacyUser)->delete(route('farm.destroy', $farm))->assertForbidden();
        $this->actingAs($legacyUser)->get(route('farm.show', $farm))->assertForbidden();

        $farm->forceFill(['archived_at' => now()])->save();
        $this->actingAs($legacyUser)->patch(route('farm.restore', $farm))->assertForbidden();

        $this->assertDatabaseHas('farms', [
            'id' => $farm->id,
            'user_id' => $legacyUser->id,
            'name' => 'Protected Farm',
            'status' => 'active',
        ]);
    }

    public function test_administrator_farm_workspace_lists_legacy_and_unlinked_farms_without_reassigning_them(): void
    {
        $administrator = $this->userWithProfile('admin');
        $legacyAccount = User::factory()->create(['role' => 'buyer']);
        $legacyFarm = Farm::query()->create([
            'user_id' => $legacyAccount->id,
            'name' => 'Legacy Farm',
        ]);
        $unlinkedFarm = Farm::query()->create([
            'user_id' => null,
            'farmer_id' => null,
            'name' => 'Unlinked Historical Farm',
        ]);

        $this->actingAs($administrator)->get(route('farm.mine'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Farm/MyFarms')
                ->has('farms', 2));

        $this->assertDatabaseHas('farms', [
            'id' => $legacyFarm->id,
            'user_id' => $legacyAccount->id,
            'farmer_id' => null,
        ]);
        $this->assertDatabaseHas('farms', [
            'id' => $unlinkedFarm->id,
            'user_id' => null,
            'farmer_id' => null,
        ]);
    }

    private function userWithProfile(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }

    private function farmer(string $status = 'active'): Farmer
    {
        return Farmer::query()->create([
            'user_id' => null,
            'farmer_number' => 'FMR-'.now()->format('Y').'-'.strtoupper(fake()->unique()->bothify('??####')),
            'first_name' => 'Grace',
            'last_name' => 'Auma',
            'tel' => '+256700555666',
            'email' => 'grace@example.com',
            'country' => 'Uganda',
            'district' => 'Masaka',
            'status' => $status,
        ]);
    }

    /** @return array<string, mixed> */
    private function validFarmData(Farmer $farmer, string $name, int $index = 0): array
    {
        return [
            'farmer_id' => $farmer->id,
            'name' => $name,
            'country' => 'Uganda',
            'region' => 'Central',
            'district' => 'Masaka',
            'county' => 'Bukoto',
            'subcounty' => 'Kyanamukaka',
            'parish' => 'Buwunga',
            'village' => 'Kyesiiga',
            'latitude' => 0.3333,
            'longitude' => 31.7333,
            'elevation' => 1200,
            'total_area' => 4.5,
            'coffee_area' => 3.2,
            'coffee_type' => 'Arabica',
            'tel' => '+25670011122'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
            'email' => 'farm'.$index.'@example.com',
        ];
    }
}
