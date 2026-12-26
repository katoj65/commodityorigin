<?php

namespace Tests\Feature;

use App\Models\Farm;
use App\Models\FarmCollection;
use App\Models\Inventory;
use App\Models\User;
use App\Models\UserFarmOwnership;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FarmCollectionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_create_edit_and_delete_a_collection(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->farm();

        $this->actingAs($admin)->from(route('farm.show', $farm))
            ->post(route('farm.collections.store', $farm), $this->validCollectionData())
            ->assertRedirect(route('farm.show', $farm))
            ->assertSessionHas('success', 'Collection recorded successfully.')
            ->assertSessionHasNoErrors();

        $collection = FarmCollection::query()->firstOrFail();
        $this->assertSame($farm->id, $collection->farm_id);
        $this->assertSame($admin->id, $collection->user_id);

        $this->actingAs($admin)->patch(route('farm.collections.update', [$farm, $collection]), [
            ...$this->validCollectionData(),
            'quantity' => 175,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('farm_collections', [
            'id' => $collection->id,
            'farm_id' => $farm->id,
            'quantity' => 175,
        ]);

        $this->actingAs($admin)->delete(route('farm.collections.destroy', [$farm, $collection]))
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('farm_collections', ['id' => $collection->id]);
    }

    public function test_non_administrator_cannot_create_edit_delete_or_view_farm_collections(): void
    {
        $nonAdmin = $this->userWithProfile('buyer');
        $farm = $this->farm(['user_id' => $nonAdmin->id]);
        $collection = $this->collection($farm, $nonAdmin->id);

        $this->actingAs($nonAdmin)->post(route('farm.collections.store', $farm), $this->validCollectionData())
            ->assertForbidden();
        $this->actingAs($nonAdmin)->patch(route('farm.collections.update', [$farm, $collection]), $this->validCollectionData())
            ->assertForbidden();
        $this->actingAs($nonAdmin)->delete(route('farm.collections.destroy', [$farm, $collection]))
            ->assertForbidden();
        $this->actingAs($nonAdmin)->get(route('farm-collection.show', $collection))->assertForbidden();
        $this->actingAs($nonAdmin)->get(route('farm-collection.index'))->assertForbidden();

        $this->assertDatabaseHas('farm_collections', [
            'id' => $collection->id,
            'farm_id' => $farm->id,
            'user_id' => $nonAdmin->id,
        ]);
    }

    public function test_seller_can_record_a_collection_for_a_farm_they_own_in_their_active_inventory(): void
    {
        $seller = $this->userWithProfile('seller');
        $farm = $this->farm();
        UserFarmOwnership::query()->create([
            'farm_id' => $farm->id,
            'user_id' => $seller->id,
            'ownership_percentage' => 100,
            'is_primary' => true,
        ]);
        $inventory = Inventory::query()->create([
            'user_id' => $seller->id,
            'status' => Inventory::STATUS_ACTIVE,
            'activated_at' => now(),
        ]);

        $this->actingAs($seller)->post(route('inventory.collections.store', $farm), $this->validCollectionData())
            ->assertRedirect(route('inventory.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('farm_collections', [
            'farm_id' => $farm->id,
            'user_id' => $seller->id,
            'inventory_id' => $inventory->id,
            'coffee_type' => 'Arabica',
        ]);
    }

    public function test_seller_can_record_purchased_coffee_from_a_farm_they_do_not_own(): void
    {
        $seller = $this->userWithProfile('seller');
        $farm = $this->farm();
        Inventory::query()->create([
            'user_id' => $seller->id,
            'status' => Inventory::STATUS_ACTIVE,
            'activated_at' => now(),
        ]);

        $this->actingAs($seller)->post(route('inventory.collections.store', $farm), $this->validCollectionData())
            ->assertRedirect(route('inventory.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('farm_collections', [
            'farm_id' => $farm->id,
            'user_id' => $seller->id,
            'inventory_id' => $seller->inventory->id,
        ]);
    }

    public function test_collection_entry_resolves_a_typed_farm_code_instead_of_returning_farm_options(): void
    {
        $seller = $this->userWithProfile('seller');
        $ownedFarm = $this->farm(['name' => 'Seller Farm', 'farm_code' => 'FRM-SELLER-01']);
        $otherFarm = $this->farm(['name' => 'Other Farm', 'farm_code' => 'FRM-OTHER-01']);
        UserFarmOwnership::query()->create([
            'farm_id' => $ownedFarm->id,
            'user_id' => $seller->id,
            'ownership_percentage' => 100,
            'is_primary' => true,
        ]);
        Inventory::query()->create([
            'user_id' => $seller->id,
            'status' => Inventory::STATUS_ACTIVE,
            'activated_at' => now(),
        ]);

        $this->actingAs($seller)->get(route('inventory.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canAddFarmCollections', true)
                ->missing('collectionFarmOptions'));

        $this->actingAs($seller)->getJson(route('farm.find-by-code', ['farm_code' => $otherFarm->farm_code]))
            ->assertOk()
            ->assertJsonPath('id', $otherFarm->id)
            ->assertJsonPath('farm_code', $otherFarm->farm_code);

        $this->assertNotSame($ownedFarm->id, $otherFarm->id);
    }

    public function test_buyer_seller_can_manage_their_own_collection_records(): void
    {
        $seller = $this->userWithProfile('buyer_seller');
        $farm = $this->farm();
        $collection = $this->collection($farm, $seller->id);
        $this->collection($farm, $this->userWithProfile('seller')->id, ['collection_code' => 'COL-OTHER-01']);

        $this->actingAs($seller)->get(route('farm-collection.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('farmCollections', 1)
                ->where('farmCollections.0.id', $collection->id));

        $this->actingAs($seller)->patch(route('farm.collections.update', [$farm, $collection]), [
            ...$this->validCollectionData(),
            'quantity' => 175,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('farm_collections', ['id' => $collection->id, 'quantity' => 175]);
    }

    public function test_collection_index_shows_all_administrator_managed_records_and_real_totals(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->farm();
        $kgCollection = $this->collection($farm, $admin->id, ['quantity' => 125, 'unit' => 'kg']);
        $this->collection($farm, null, ['quantity' => 3, 'unit' => 'bags', 'payment_status' => 'paid']);

        $this->actingAs($admin)->get(route('farm-collection.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('FarmCollection/FarmCollectionIndex')
                ->has('farmCollections', 2)
                ->where('kpiCards.0.value', '2')
                ->where('kpiCards.1.value', '125.00')
                ->where('kpiCards.1.unit', 'kg')
                ->has('farmCollections', 2));
    }

    public function test_archived_farm_keeps_collection_history_and_rejects_new_collection_writes(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->farm();
        $collection = $this->collection($farm, $admin->id);

        $this->actingAs($admin)->delete(route('farm.destroy', $farm))->assertRedirect();

        $this->assertNotNull($farm->fresh()->archived_at);
        $this->assertDatabaseHas('farms', ['id' => $farm->id, 'status' => 'active']);
        $this->assertDatabaseHas('farm_collections', ['id' => $collection->id, 'farm_id' => $farm->id]);

        $this->actingAs($admin)->post(route('farm.collections.store', $farm), $this->validCollectionData())
            ->assertForbidden();
        $this->actingAs($admin)->patch(route('farm.collections.update', [$farm, $collection]), $this->validCollectionData())
            ->assertForbidden();
    }

    /** @return array<string, mixed> */
    private function validCollectionData(): array
    {
        return [
            'collection_date' => now()->toDateString(),
            'coffee_type' => 'Arabica',
            'quantity' => 100,
            'unit' => 'kg',
            'currency' => 'UGX',
            'payment_status' => 'pending',
        ];
    }

    /** @param array<string, mixed> $overrides */
    private function farm(array $overrides = []): Farm
    {
        return Farm::query()->create([
            'name' => 'Managed Farm',
            ...$overrides,
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function collection(Farm $farm, ?int $recorderId, array $overrides = []): FarmCollection
    {
        return FarmCollection::query()->create([
            'farm_id' => $farm->id,
            'user_id' => $recorderId,
            'collection_date' => now()->toDateString(),
            'coffee_type' => 'Arabica',
            'quantity' => 100,
            'unit' => 'kg',
            ...$overrides,
        ]);
    }

    private function userWithProfile(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }
}
