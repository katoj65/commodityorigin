<?php

namespace Tests\Feature;

use App\Models\Farm;
use App\Models\FarmSoilProfile;
use App\Models\SoilProfileMetadata;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\WeatherForecast;
use App\Services\WeatherForecastService;
use Database\Seeders\SoilProfileMetadataSeeder;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FarmAgroEcologicalManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_create_and_update_climate_observations_on_a_farm(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->makeFarm();

        $this->actingAs($admin)->patch(route('farm.agro-ecological-metrics.update', $farm), [
            'annual_rainfall_mm' => 1450.5,
            'minimum_temperature_c' => 12,
            'average_temperature_c' => 19.5,
            'maximum_temperature_c' => 27,
            'relative_humidity_percent' => 76,
            'climate_reference_year' => 2025,
            'climate_data_source' => 'District agriculture office',
            'climate_notes' => 'Long term station average.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('farms', [
            'id' => $farm->id,
            'annual_rainfall_mm' => 1450.5,
            'average_temperature_c' => 19.5,
            'climate_reference_year' => 2025,
        ]);

        $this->actingAs($admin)->get(route('farm.show', $farm))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('farm.annual_rainfall_mm', 1450.5)
                ->where('farm.average_temperature_c', 19.5)
                ->where('farm.climate_data_source', 'District agriculture office'));
    }

    public function test_climate_measurements_are_validated_for_ranges_and_temperature_order(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->makeFarm();

        $this->actingAs($admin)->patch(route('farm.agro-ecological-metrics.update', $farm), [
            'relative_humidity_percent' => 105,
        ])->assertSessionHasErrors('relative_humidity_percent');

        $this->actingAs($admin)->patch(route('farm.agro-ecological-metrics.update', $farm), [
            'minimum_temperature_c' => 30,
            'average_temperature_c' => 20,
            'maximum_temperature_c' => 10,
        ])->assertSessionHasErrors('minimum_temperature_c');

        $this->actingAs($admin)->patch(route('farm.agro-ecological-metrics.update', $farm), [
            'minimum_temperature_c' => 10,
            'average_temperature_c' => 25,
            'maximum_temperature_c' => 20,
        ])->assertSessionHasErrors('average_temperature_c');
    }

    public function test_general_farm_edit_does_not_update_agro_ecological_metrics(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->makeFarm();

        $this->actingAs($admin)->patch(route('farm.update', $farm), [
            'name' => 'General Details Updated',
            'annual_rainfall_mm' => 1700,
            'soil_ph' => 5.5,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('farms', ['id' => $farm->id, 'name' => 'General Details Updated', 'annual_rainfall_mm' => null]);
    }

    public function test_administrator_can_create_edit_and_delete_structured_soil_assessments(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->makeFarm();
        (new SoilProfileMetadataSeeder())->run();
        $texture = SoilProfileMetadata::query()->where('is_active', true)->firstOrFail();

        $this->actingAs($admin)->patch(route('farm.agro-ecological-metrics.update', $farm), [
            'annual_rainfall_mm' => 1300,
            'item' => $texture->slug,
            'soil_ph' => 5.8,
            'drainage' => 'Well drained',
            'fertility_classification' => 'Moderate',
            'organic_matter_percentage' => 4.2,
            'soil_data_source' => 'Soil lab',
            'soil_notes' => 'Upper slope sample',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('farms', ['id' => $farm->id, 'annual_rainfall_mm' => 1300]);
        $profile = FarmSoilProfile::query()->where('farm_id', $farm->id)->firstOrFail();
        $this->assertSame(5.8, (float) $profile->soil_ph);

        $this->actingAs($admin)->patch(route('farm.agro-ecological-metrics.update', $farm), [
            'soil_profile_id' => $profile->id,
            'item' => $texture->slug,
            'soil_ph' => 6.1,
            'drainage' => 'Moderate',
            'fertility_classification' => 'High',
            'organic_matter_percentage' => 5.5,
            'soil_data_source' => 'Updated lab test',
            'soil_notes' => 'Repeat sample',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('farm_soil_profiles', [
            'id' => $profile->id,
            'soil_ph' => 6.1,
            'fertility_classification' => 'High',
            'data_source' => 'Updated lab test',
        ]);

        $this->actingAs($admin)->delete(route('farm.agro-ecological-metrics.climate.destroy', $farm))
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('farms', ['id' => $farm->id, 'annual_rainfall_mm' => null]);
        $this->assertDatabaseHas('farm_soil_profiles', ['id' => $profile->id, 'farm_id' => $farm->id]);

        $this->actingAs($admin)->delete(route('farm.soil-profiles.destroy', [$farm, $profile]))
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseMissing('farm_soil_profiles', ['id' => $profile->id]);
    }

    public function test_non_admin_cannot_write_soil_assessments_and_cross_farm_updates_are_rejected(): void
    {
        $admin = $this->userWithProfile('admin');
        $buyer = $this->userWithProfile('buyer');
        $farm = $this->makeFarm();
        $otherFarm = $this->makeFarm();
        (new SoilProfileMetadataSeeder())->run();
        $texture = SoilProfileMetadata::query()->where('is_active', true)->firstOrFail();
        $profile = FarmSoilProfile::query()->create(['farm_id' => $otherFarm->id, 'item' => $texture->slug]);

        $this->actingAs($buyer)->post(route('farm.soil-profiles.store', $farm), ['item' => $texture->slug])
            ->assertForbidden();
        $this->actingAs($buyer)->patch(route('farm.agro-ecological-metrics.update', $farm), ['annual_rainfall_mm' => 1000])
            ->assertForbidden();
        $this->actingAs($buyer)->delete(route('farm.agro-ecological-metrics.climate.destroy', $farm))
            ->assertForbidden();
        $this->actingAs($admin)->patch(route('farm.agro-ecological-metrics.update', $farm), [
            'soil_profile_id' => $profile->id,
            'item' => $texture->slug,
        ])->assertSessionHasErrors('soil_profile_id');
        $this->actingAs($admin)->patch(route('farm.soil-profiles.update', [$farm, $profile]), [
            'item' => $texture->slug,
        ])->assertNotFound();
        $this->assertDatabaseHas('farm_soil_profiles', ['id' => $profile->id, 'farm_id' => $otherFarm->id]);
    }

    public function test_weather_directory_is_admin_only_and_unmatched_location_has_no_fallback_forecast(): void
    {
        $buyer = $this->userWithProfile('buyer');
        $this->actingAs($buyer)->get(route('farm.weather'))->assertForbidden();

        WeatherForecast::query()->create([
            'region' => 'Mbale',
            'forecast_date' => now()->startOfMonth()->toDateString(),
            'condition' => 'Sunny',
            'temperature_min' => 14,
            'temperature_max' => 24,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service = app(WeatherForecastService::class);
        $this->assertNull($service->matchRegionFor('Kampala'));
        $this->assertSame('Mbale', $service->matchRegionFor('Mbale District'));
    }

    public function test_farm_weather_dashboard_builds_four_consecutive_months_across_year_end_without_inventing_metrics(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 14:00:00', 'UTC'));

        try {
            $dashboard = app(WeatherForecastService::class)->farmProfileDashboard(null);

            $this->assertNull($dashboard['location']);
            $this->assertSame(['2026-12', '2027-01', '2027-02', '2027-03'], array_column($dashboard['forecast_months'], 'key'));
            $this->assertCount(4, $dashboard['forecast_months']);
            $this->assertSame('unavailable', $dashboard['source_status']);
            $this->assertNull($dashboard['current_conditions']['condition']);
            $this->assertSame([], $dashboard['historical_observations']);

            foreach ($dashboard['forecast_months'] as $month) {
                $this->assertNull($month['average_temperature_c']);
                $this->assertNull($month['temperature_min']);
                $this->assertNull($month['temperature_max']);
                $this->assertNull($month['rainfall_mm']);
                $this->assertNull($month['humidity_percentage']);
                $this->assertNull($month['condition']);
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_farm_profile_does_not_present_unverified_seeded_weather_as_a_forecast(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->makeFarm([
            'district' => 'Mbale',
            'region' => 'Eastern',
            'country' => 'Uganda',
        ]);

        WeatherForecast::query()->create([
            'region' => 'Mbale',
            'forecast_date' => now()->startOfMonth()->toDateString(),
            'condition' => 'Sunny',
            'temperature_min' => 14,
            'temperature_max' => 24,
            'rainfall_mm' => 0,
            'humidity_percentage' => 55,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)->get(route('farm.show', $farm))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Farm/FarmProfile')
                ->where('weatherDashboard.location', 'Mbale, Eastern, Uganda')
                ->where('weatherDashboard.source_status', 'unavailable')
                ->has('weatherDashboard.forecast_months', 4)
                ->where('weatherDashboard.forecast_months.0.rainfall_mm', null)
                ->missing('weatherOutlook')
            );
    }

    private function makeFarm(array $attributes = []): Farm
    {
        return Farm::query()->create(['name' => 'Test Farm', ...$attributes]);
    }

    private function userWithProfile(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }
}
