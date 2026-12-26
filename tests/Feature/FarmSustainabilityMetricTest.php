<?php

namespace Tests\Feature;

use App\Models\Farm;
use App\Models\FarmSustainabilityMetric;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmSustainabilityMetricTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_record_each_metric_category_including_descriptive_records_without_values(): void
    {
        $admin = $this->admin();
        $farm = $this->farm();
        $records = [
            ['category' => 'water_conservation', 'metric_name' => 'Rainwater harvesting', 'description' => 'Collection tanks installed.'],
            ['category' => 'carbon_sequestration', 'metric_name' => 'Estimated carbon stored', 'measured_value' => 3.25, 'unit' => 'tCO2e/ha'],
            ['category' => 'soil_health', 'metric_name' => 'Erosion control', 'measured_value' => 12, 'unit' => 'ha'],
        ];

        foreach ($records as $record) {
            $this->actingAs($admin)->post(route('farm.sustainability-metrics.store', $farm), $record)
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertDatabaseHas('farm_sustainability_metrics', [
                'farm_id' => $farm->id,
                'category' => $record['category'],
                'metric_name' => $record['metric_name'],
                'created_by_user_id' => $admin->id,
            ]);
        }

        $this->actingAs($admin)->get(route('farm.show', $farm))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('sustainabilityMetrics', 3)
                ->where('sustainabilityMetrics.0.category', 'soil_health')
                ->where('sustainabilityMetrics.2.measured_value', null)
                ->where('sustainabilityMetrics.2.created_by.name', $admin->name));
    }

    public function test_administrator_can_edit_and_delete_a_metric(): void
    {
        $admin = $this->admin();
        $farm = $this->farm();
        $metric = $this->metric($farm, ['created_by_user_id' => $admin->id]);

        $this->actingAs($admin)->patch(route('farm.sustainability-metrics.update', [$farm, $metric]), [
            'category' => 'carbon_sequestration',
            'metric_name' => 'Carbon stock estimate',
            'measured_value' => 6.75,
            'unit' => 'tCO2e/ha',
            'observation_date' => '2026-11-20',
            'assessment_method' => 'Tree inventory',
            'data_source' => 'Field team',
            'notes' => 'Updated estimate',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('farm_sustainability_metrics', [
            'id' => $metric->id,
            'farm_id' => $farm->id,
            'metric_name' => 'Carbon stock estimate',
            'measured_value' => 6.75,
            'created_by_user_id' => $admin->id,
        ]);

        $this->actingAs($admin)->delete(route('farm.sustainability-metrics.destroy', [$farm, $metric]))
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseMissing('farm_sustainability_metrics', ['id' => $metric->id]);
    }

    public function test_invalid_category_and_measurement_are_rejected(): void
    {
        $admin = $this->admin();
        $farm = $this->farm();

        $this->actingAs($admin)->post(route('farm.sustainability-metrics.store', $farm), [
            'category' => 'climate',
            'metric_name' => 'Invalid category',
        ])->assertSessionHasErrors('category');

        $this->actingAs($admin)->post(route('farm.sustainability-metrics.store', $farm), [
            'category' => 'soil_health',
            'metric_name' => 'Invalid measurement',
            'measured_value' => 'not-a-number',
        ])->assertSessionHasErrors('measured_value');

        $this->actingAs($admin)->post(route('farm.sustainability-metrics.store', $farm), [
            'category' => 'carbon_sequestration',
            'metric_name' => 'Excess precision',
            'measured_value' => '1.12345',
        ])->assertSessionHasErrors('measured_value');
    }

    public function test_non_administrators_cannot_manage_metrics(): void
    {
        $farm = $this->farm();
        $metric = $this->metric($farm);
        $buyer = $this->userWithProfile('buyer');

        $this->actingAs($buyer)->post(route('farm.sustainability-metrics.store', $farm), [
            'category' => 'water_conservation',
            'metric_name' => 'Unauthorized',
        ])->assertForbidden();
        $this->actingAs($buyer)->patch(route('farm.sustainability-metrics.update', [$farm, $metric]), [
            'category' => 'soil_health',
            'metric_name' => 'Unauthorized',
        ])->assertForbidden();
        $this->actingAs($buyer)->delete(route('farm.sustainability-metrics.destroy', [$farm, $metric]))
            ->assertForbidden();

        $this->assertDatabaseHas('farm_sustainability_metrics', ['id' => $metric->id]);
    }

    public function test_metrics_cannot_be_accessed_through_a_different_farm(): void
    {
        $admin = $this->admin();
        $farm = $this->farm();
        $otherFarm = $this->farm();
        $metric = $this->metric($otherFarm);

        $this->actingAs($admin)->patch(route('farm.sustainability-metrics.update', [$farm, $metric]), [
            'category' => 'soil_health',
            'metric_name' => 'Cross farm attempt',
        ])->assertNotFound();
        $this->actingAs($admin)->delete(route('farm.sustainability-metrics.destroy', [$farm, $metric]))
            ->assertNotFound();

        $this->assertDatabaseHas('farm_sustainability_metrics', ['id' => $metric->id, 'farm_id' => $otherFarm->id]);
    }

    public function test_general_farm_edits_preserve_sustainability_history_and_hard_delete_is_restricted(): void
    {
        $admin = $this->admin();
        $farm = $this->farm();
        $metric = $this->metric($farm);

        $this->actingAs($admin)->patch(route('farm.update', $farm), [
            'name' => 'Farm profile updated',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('farm_sustainability_metrics', ['id' => $metric->id, 'farm_id' => $farm->id]);

        try {
            $farm->delete();
            $this->fail('The database should prevent a farm deletion while sustainability history is attached.');
        } catch (QueryException) {
            $this->assertDatabaseHas('farm_sustainability_metrics', ['id' => $metric->id, 'farm_id' => $farm->id]);
        }
    }

    private function metric(Farm $farm, array $overrides = []): FarmSustainabilityMetric
    {
        return FarmSustainabilityMetric::query()->create(array_merge([
            'farm_id' => $farm->id,
            'category' => 'water_conservation',
            'metric_name' => 'Water recycling',
        ], $overrides));
    }

    private function farm(): Farm
    {
        return Farm::query()->create(['name' => 'Sustainability Test Farm']);
    }

    private function admin(): User
    {
        return $this->userWithProfile('admin');
    }

    private function userWithProfile(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }
}
