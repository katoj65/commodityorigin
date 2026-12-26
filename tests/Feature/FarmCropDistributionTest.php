<?php

namespace Tests\Feature;

use App\Models\CropVarietyMetadata;
use App\Models\CropMetadata;
use App\Models\Farm;
use App\Models\User;
use App\Models\UserProfile;
use Database\Seeders\CropVarietyMetadataSeeder;
use Database\Seeders\CropMetadataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmCropDistributionTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_allocate_multiple_crop_varieties_and_profile_shows_summary_and_hectares(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->farm(['total_area' => 12.5]);
        $coffee = $this->coffeeCrop();
        $this->seed(CropVarietyMetadataSeeder::class);
        $robusta = CropVarietyMetadata::query()->where('slug', 'robusta')->firstOrFail();
        $arabica = CropVarietyMetadata::query()->where('slug', 'arabica')->firstOrFail();

        $this->actingAs($admin)->post(route('farm.crop-distributions.store', $farm), [
            'crop_metadata_id' => $coffee->id, 'crop_variety_metadata_id' => $robusta->id,
            'percentage_occupied' => 35.5, 'notes' => 'Lower slopes',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($admin)->post(route('farm.crop-distributions.store', $farm), [
            'crop_metadata_id' => $coffee->id, 'crop_variety_metadata_id' => $arabica->id,
            'percentage_occupied' => 40, 'notes' => 'Higher elevation plots',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('farm_crop_varieties', [
            'farm_id' => $farm->id,
            'crop_variety_metadata_id' => $robusta->id,
            'percentage_occupied' => 35.5,
            'created_by_user_id' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('farm.show', $farm))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Farm/FarmProfile')
                ->has('cropDistributions', 2)
                ->where('cropDistributionSummary.allocated_percentage', 75.5)
                ->where('cropDistributionSummary.unallocated_percentage', 24.5)
                ->where('cropDistributionSummary.total_area_ha', 12.5)
                ->where('cropDistributions.0.crop_variety.name', 'Robusta')
                ->where('cropDistributions.0.crop.name', 'Coffee')
                ->where('cropDistributions.0.percentage_occupied', '35.50')
            );

        $this->assertEquals(4.4375, (float) $farm->total_area * 35.5 / 100);
    }

    public function test_percentage_must_be_positive_at_most_one_hundred_and_total_cannot_exceed_available_area(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->farm();
        $coffee = $this->coffeeCrop();
        $this->seed(CropVarietyMetadataSeeder::class);
        $varieties = CropVarietyMetadata::query()->orderBy('id')->get();

        foreach ([0, -1, 100.01] as $invalid) {
            $this->actingAs($admin)->post(route('farm.crop-distributions.store', $farm), [
                'crop_metadata_id' => $coffee->id, 'crop_variety_metadata_id' => $varieties[0]->id,
                'percentage_occupied' => $invalid,
            ])->assertSessionHasErrors('percentage_occupied');
        }

        $this->actingAs($admin)->post(route('farm.crop-distributions.store', $farm), [
            'crop_metadata_id' => $coffee->id, 'crop_variety_metadata_id' => $varieties[0]->id,
            'percentage_occupied' => 70,
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post(route('farm.crop-distributions.store', $farm), [
            'crop_metadata_id' => $coffee->id, 'crop_variety_metadata_id' => $varieties[1]->id,
            'percentage_occupied' => 30.01,
        ])->assertSessionHasErrors('percentage_occupied');

        $this->assertDatabaseCount('farm_crop_varieties', 1);
    }

    public function test_edit_excludes_its_previous_percentage_and_delete_releases_allocation_without_deleting_catalogue(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->farm();
        $coffee = $this->coffeeCrop();
        $this->seed(CropVarietyMetadataSeeder::class);
        $varieties = CropVarietyMetadata::query()->orderBy('id')->get();

        $this->actingAs($admin)->post(route('farm.crop-distributions.store', $farm), [
            'crop_metadata_id' => $coffee->id, 'crop_variety_metadata_id' => $varieties[0]->id, 'percentage_occupied' => 60,
        ])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('farm.crop-distributions.store', $farm), [
            'crop_metadata_id' => $coffee->id, 'crop_variety_metadata_id' => $varieties[1]->id, 'percentage_occupied' => 40,
        ])->assertSessionHasNoErrors();
        $allocation = $farm->cropDistributions()->where('crop_variety_metadata_id', $varieties[0]->id)->firstOrFail();

        $this->actingAs($admin)->patch(route('farm.crop-distributions.update', [$farm, $allocation]), [
            'crop_metadata_id' => $coffee->id, 'crop_variety_metadata_id' => $varieties[0]->id, 'percentage_occupied' => 60,
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->delete(route('farm.crop-distributions.destroy', [$farm, $allocation]))
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseMissing('farm_crop_varieties', ['id' => $allocation->id]);
        $this->assertDatabaseHas('crop_variety_metadata', ['id' => $varieties[0]->id, 'name' => $varieties[0]->name]);
    }

    public function test_non_administrators_cannot_write_and_cross_farm_allocations_are_not_accessible(): void
    {
        $admin = $this->userWithProfile('admin');
        $buyer = $this->userWithProfile('buyer');
        $farm = $this->farm();
        $otherFarm = $this->farm();
        $coffee = $this->coffeeCrop();
        $this->seed(CropVarietyMetadataSeeder::class);
        $variety = CropVarietyMetadata::query()->firstOrFail();

        $this->actingAs($admin)->post(route('farm.crop-distributions.store', $otherFarm), [
            'crop_metadata_id' => $coffee->id, 'crop_variety_metadata_id' => $variety->id, 'percentage_occupied' => 25,
        ])->assertSessionHasNoErrors();
        $allocation = $otherFarm->cropDistributions()->firstOrFail();

        $this->actingAs($buyer)->post(route('farm.crop-distributions.store', $farm), [
            'crop_metadata_id' => $coffee->id, 'crop_variety_metadata_id' => $variety->id, 'percentage_occupied' => 10,
        ])->assertForbidden();
        $this->actingAs($buyer)->patch(route('farm.crop-distributions.update', [$otherFarm, $allocation]), [
            'crop_metadata_id' => $coffee->id, 'crop_variety_metadata_id' => $variety->id, 'percentage_occupied' => 30,
        ])->assertForbidden();
        $this->actingAs($buyer)->delete(route('farm.crop-distributions.destroy', [$otherFarm, $allocation]))->assertForbidden();
        $this->actingAs($admin)->patch(route('farm.crop-distributions.update', [$farm, $allocation]), [
            'crop_metadata_id' => $coffee->id, 'crop_variety_metadata_id' => $variety->id, 'percentage_occupied' => 30,
        ])->assertNotFound();

        $this->assertDatabaseHas('farm_crop_varieties', ['id' => $allocation->id, 'farm_id' => $otherFarm->id, 'percentage_occupied' => 25]);
    }

    public function test_legacy_variety_links_remain_without_invented_allocations(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->farm();
        $coffee = $this->coffeeCrop();
        $this->seed(CropVarietyMetadataSeeder::class);
        $variety = CropVarietyMetadata::query()->firstOrFail();
        $farm->cropVarieties()->attach($variety->id);

        $this->actingAs($admin)->get(route('farm.show', $farm))
            ->assertInertia(fn ($page) => $page
                ->has('cropOptions', 20)
                ->where('cropOptions.0.name', 'Maize')
                ->has('cropDistributions', 1)
                ->where('cropDistributions.0.percentage_occupied', null)
                ->where('cropDistributionSummary.allocated_percentage', 0)
                ->where('cropDistributionSummary.unallocated_percentage', null)
                ->where('cropDistributionSummary.has_unallocated_records', true)
            );

        $varieties = CropVarietyMetadata::query()->orderBy('id')->get();
        $this->actingAs($admin)->post(route('farm.crop-distributions.store', $farm), [
            'crop_metadata_id' => $coffee->id, 'crop_variety_metadata_id' => $varieties[1]->id, 'percentage_occupied' => 20,
        ])->assertSessionHasErrors('percentage_occupied');
        $this->assertDatabaseCount('farm_crop_varieties', 1);
    }

    public function test_non_coffee_crop_can_be_recorded_without_a_coffee_variety(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->farm();
        $this->seed(CropMetadataSeeder::class);
        $maize = CropMetadata::query()->where('slug', 'maize')->firstOrFail();

        $this->actingAs($admin)->post(route('farm.crop-distributions.store', $farm), [
            'crop_metadata_id' => $maize->id,
            'percentage_occupied' => 20,
            'notes' => 'North field',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('farm_crop_varieties', [
            'farm_id' => $farm->id,
            'crop_metadata_id' => $maize->id,
            'crop_variety_metadata_id' => null,
            'crop_name' => 'Maize',
            'percentage_occupied' => 20,
            'created_by_user_id' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('farm.show', $farm))
            ->assertInertia(fn ($page) => $page
                ->where('cropDistributions.0.crop.name', 'Maize')
                ->where('cropDistributions.0.crop_variety', null)
            );
    }

    private function farm(array $attributes = []): Farm
    {
        return Farm::query()->create(array_merge(['name' => 'Crop Distribution Farm'], $attributes));
    }

    private function coffeeCrop(): CropMetadata
    {
        $this->seed(CropMetadataSeeder::class);

        return CropMetadata::query()->where('slug', 'coffee')->firstOrFail();
    }

    private function userWithProfile(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }
}
