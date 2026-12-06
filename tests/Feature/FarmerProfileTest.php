<?php

namespace Tests\Feature;

use App\Models\CropVarietyMetadata;
use App\Models\Farm;
use App\Models\FarmCollection;
use App\Models\Farmer;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FarmerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_shows_real_farmer_details_and_only_farms_linked_by_farmer_id(): void
    {
        $administrator = $this->userWithProfile('admin');
        $legacyStakeholder = User::factory()->create(['role' => 'buyer']);
        $farmer = $this->farmer($administrator, ['user_id' => $legacyStakeholder->id]);
        $otherFarmer = $this->farmer($administrator, ['first_name' => 'Other']);

        $firstFarm = $this->farm($administrator, $farmer, 'North Farm');
        $secondFarm = $this->farm($administrator, $farmer, 'South Farm');
        $unrelatedFarm = $this->farm($administrator, $otherFarmer, 'Other Farmer Farm');
        $historicalUnlinkedFarm = $this->farm($administrator, null, 'Unlinked Historical Farm');
        $historicalUnlinkedFarm->update(['user_id' => $legacyStakeholder->id]);
        $variety = CropVarietyMetadata::query()->create([
            'slug' => 'arabica-test',
            'name' => 'Arabica',
            'is_active' => true,
        ]);
        $firstFarm->cropVarieties()->attach($variety->id);
        FarmCollection::query()->create([
            'farm_id' => $firstFarm->id,
            'user_id' => $administrator->id,
            'collection_date' => '2026-01-15',
            'coffee_type' => 'Arabica',
            'quantity' => 125.5,
            'unit' => 'kg',
        ]);

        $this->actingAs($administrator)->get(route('farmer.show', $farmer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Farmer/FarmerProfile')
                ->where('farmer.full_name', $farmer->first_name.' '.$farmer->last_name)
                ->where('farmer.farmer_number', $farmer->farmer_number)
                ->where('farmer.registration.admin_user.name', $administrator->name)
                ->where('farmer.registration.created_at', $farmer->registration->created_at->toDateTimeString())
                ->where('canEdit', true)
                ->where('canCreateFarm', true)
                ->where('canEditFarms', true)
                ->has('farms', 2)
                ->where('farms.0.id', $firstFarm->id)
                ->where('farms.0.crop_varieties.0.name', 'Arabica')
                ->where('farms.0.collections_count', 1)
                ->where('farms.0.collected_quantity_kg', 125.5)
                ->where('farms.1.id', $secondFarm->id)
                ->missing('farms.2')
                ->missing('farms.0.user'));

        $this->assertDatabaseHas('farms', ['id' => $unrelatedFarm->id, 'farmer_id' => $otherFarmer->id]);
        $this->assertDatabaseHas('farms', ['id' => $historicalUnlinkedFarm->id, 'farmer_id' => null, 'user_id' => $legacyStakeholder->id]);
    }

    public function test_farmer_with_no_associated_farms_receives_an_empty_collection(): void
    {
        $administrator = $this->userWithProfile('admin');
        $farmer = $this->farmer($administrator);

        $this->actingAs($administrator)->get(route('farmer.show', $farmer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Farmer/FarmerProfile')
                ->has('farms', 0)
                ->where('canCreateFarm', true));
    }

    public function test_administrator_can_add_farm_from_profile_and_profile_then_lists_it(): void
    {
        $administrator = $this->userWithProfile('admin');
        $farmer = $this->farmer($administrator);
        $userCount = User::query()->count();

        $this->actingAs($administrator)
            ->from(route('farmer.show', $farmer))
            ->post(route('farm.store'), $this->validFarmData($farmer))
            ->assertRedirect(route('farmer.show', $farmer))
            ->assertSessionHasNoErrors();

        $farm = Farm::query()->where('name', 'Profile Farm')->firstOrFail();
        $this->assertSame($farmer->id, $farm->farmer_id);
        $this->assertSame($userCount, User::query()->count());

        $this->actingAs($administrator)->get(route('farmer.show', $farmer))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Farmer/FarmerProfile')
                ->has('farms', 1)
                ->where('farms.0.id', $farm->id));
    }

    public function test_administrator_can_update_farmer_and_profile_reflects_saved_information(): void
    {
        $administrator = $this->userWithProfile('admin');
        $farmer = $this->farmer($administrator);

        $this->actingAs($administrator)->patch(route('farmer.update', $farmer), [
            'first_name' => 'Updated',
            'middle_name' => 'A.',
            'last_name' => 'Farmer',
            'tel' => '+256700123456',
            'email' => 'updated@example.com',
            'national_id' => 'CM123456789ABC',
            'gender' => 'other',
            'date_of_birth' => '1980-01-01',
            'country' => 'Uganda',
            'region' => 'Central',
            'district' => 'Masaka',
            'county' => 'Bukoto',
            'subcounty' => 'Kyanamukaka',
            'parish' => 'Buwunga',
            'village' => 'Kyesiiga',
            'status' => 'active',
            'verification_status' => 'pending',
        ])->assertRedirect(route('farmer.show', $farmer))->assertSessionHasNoErrors();

        $this->actingAs($administrator)->get(route('farmer.show', $farmer))
            ->assertInertia(fn (Assert $page) => $page
                ->where('farmer.full_name', 'Updated A. Farmer')
                ->where('farmer.email', 'updated@example.com')
                ->where('farmer.registration.admin_user.name', $administrator->name));
    }


    public function test_administrator_can_open_and_edit_a_farm_from_the_farmer_workspace(): void
    {
        $administrator = $this->userWithProfile('admin');
        $farmer = $this->farmer($administrator);
        $farm = $this->farm($administrator, $farmer, 'Farm Before Edit');

        $this->actingAs($administrator)->get(route('farm.show', $farm).'?edit=1')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Farm/FarmProfile')
                ->where('farm.id', $farm->id)
                ->where('canEdit', true));

        $this->actingAs($administrator)->patch(route('farm.update', $farm), [
            'name' => 'Farm After Edit',
            'district' => 'Mbarara',
            'total_area' => 8.5,
            'coffee_area' => 6.25,
            'coffee_type' => 'Robusta',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('farms', [
            'id' => $farm->id,
            'farmer_id' => $farmer->id,
            'name' => 'Farm After Edit',
            'district' => 'Mbarara',
        ]);
    }

    public function test_non_administrator_cannot_view_or_update_farmer_profile(): void
    {
        $administrator = $this->userWithProfile('admin');
        $unauthorizedUser = $this->userWithProfile('buyer');
        $farmer = $this->farmer($administrator);

        $this->actingAs($unauthorizedUser)->get(route('farmer.show', $farmer))->assertForbidden();
        $this->actingAs($unauthorizedUser)->patch(route('farmer.update', $farmer), [
            'first_name' => 'Unauthorized',
            'last_name' => 'Change',
            'tel' => '+256700111222',
            'district' => 'Masaka',
        ])->assertForbidden();

        $this->assertDatabaseCount('farms', 0);
    }

    private function userWithProfile(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }

    private function farmer(User $administrator, array $overrides = []): Farmer
    {
        $farmer = Farmer::query()->create(array_merge([
            'farmer_number' => 'FMR-2026-'.strtoupper(fake()->unique()->bothify('??####')),
            'first_name' => 'Grace',
            'last_name' => 'Auma',
            'gender' => 'female',
            'date_of_birth' => '1985-06-01',
            'tel' => '+256700555666',
            'email' => 'grace@example.com',
            'country' => 'Uganda',
            'region' => 'Central',
            'district' => 'Masaka',
            'village' => 'Kyesiiga',
            'national_id' => 'CM'.strtoupper(fake()->unique()->bothify('#########??')),
            'status' => 'active',
            'verification_status' => 'pending',
        ], $overrides));
        $farmer->registration()->create(['admin_user_id' => $administrator->id]);

        return $farmer;
    }

    private function farm(User $administrator, ?Farmer $farmer, string $name): Farm
    {
        return Farm::query()->create([
            'farmer_id' => $farmer?->id,
            'user_id' => $administrator->id,
            'name' => $name,
            'farm_code' => strtoupper(fake()->unique()->bothify('FARM-####??')),
            'country' => 'Uganda',
            'region' => 'Central',
            'district' => 'Masaka',
            'village' => 'Kyesiiga',
            'latitude' => 0.3333,
            'longitude' => 31.7333,
            'total_area' => 5.25,
            'coffee_area' => 3.75,
            'coffee_type' => 'Arabica',
            'status' => 'active',
        ]);
    }

    private function validFarmData(Farmer $farmer): array
    {
        return [
            'farmer_id' => $farmer->id,
            'name' => 'Profile Farm',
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
            'total_area' => 5.25,
            'coffee_area' => 3.75,
            'coffee_type' => 'Arabica',
            'tel' => '+256700111222',
            'email' => 'profile-farm@example.com',
        ];
    }
}
