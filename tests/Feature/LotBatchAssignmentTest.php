<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BatchFarmCollection;
use App\Models\Country;
use App\Models\CoffeeGrade;
use App\Models\CropVarietyMetadata;
use App\Models\Farm;
use App\Models\FarmCollection;
use App\Models\Farmer;
use App\Models\Inventory;
use App\Models\Lot;
use App\Models\LotBatch;
use App\Models\Market;
use App\Models\Offer;
use App\Models\ProcessingMetadata;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\LotService;
use App\Services\LotBatchReconciliationService;
use App\Actions\Jetstream\DeleteUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LotBatchAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_lot_can_be_created_from_multiple_batches_without_changing_collection_links(): void
    {
        $context = $this->context();
        $batches = collect([
            $this->batch($context, 'BTH-LOT-101', 300, 'pending'),
            $this->batch($context, 'BTH-LOT-102', 300),
        ]);
        $collectionLinks = $batches->map(fn (Batch $batch, int $index) => $this->collectionLink(
            $context,
            $batch,
            'COL-LOT-10'.($index + 1),
        ));

        $response = $this->actingAs($context['user'])->post(route('inventory.lots.store'), [
            ...$this->validLotPayload(),
            'batch_ids' => $batches->pluck('id')->all(),
        ]);

        $lot = Lot::query()->firstOrFail();
        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('inventory.index', ['tab' => 'lots']));

        $this->assertSame(2, $lot->lotBatches()->count());
        $this->assertSame(600.0, (float) $lot->lotBatches()->sum('allocation_kg'));
        $this->assertDatabaseHas('batches', ['id' => $batches[0]->id, 'status' => 'assigned_to_lot']);
        $this->assertDatabaseHas('batches', ['id' => $batches[1]->id, 'status' => 'assigned_to_lot']);
        $this->assertSame(2, BatchFarmCollection::query()->whereIn('id', $collectionLinks->pluck('id'))->count());
        $this->assertSame(2, FarmCollection::query()->whereIn('id', $collectionLinks->pluck('farm_collection_id'))->where('status', 'processing')->count());

        $lot->update(['status' => 'listing_ready']);
        $market = Market::query()->create([
            'lot_id' => $lot->id,
            'user_id' => $context['user']->id,
            'title' => 'Inventory lot offer',
            'type' => 'Arabica',
            'process' => 'Washed',
            'quantity' => 600,
            'available_quantity' => 600,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 8,
            'status' => 'live',
            'is_public' => true,
            'metadata' => [],
        ]);
        Offer::query()->create([
            'offer_number' => 'OFR-INV-STATS-001',
            'user_id' => User::factory()->create(['trade_role' => 'buyer'])->id,
            'market_id' => $market->id,
            'crop_type' => 'Arabica',
            'quantity' => 100,
            'unit_price' => 8,
            'total_amount' => 800,
            'currency' => 'USD',
            'status' => 'pending',
        ]);

        $this->actingAs($context['user'])->get(route('inventory.index', ['tab' => 'lots']))
            ->assertInertia(fn ($page) => $page
                ->component('Inventory/Inventory')
                ->where('initialTab', 'lots')
                ->has('lots', 1)
                ->has('inventoryStats', 6)
                ->where('inventoryStats.0.label', 'Collections')
                ->where('inventoryStats.0.value', '2')
                ->where('inventoryStats.0.detail', '600.00 kg')
                ->where('inventoryStats.1.label', 'Batches')
                ->where('inventoryStats.1.value', '2')
                ->where('inventoryStats.1.detail', '600.00 kg net weight')
                ->where('inventoryStats.2.label', 'Lots')
                ->where('inventoryStats.2.value', '1')
                ->where('inventoryStats.2.detail', '600.00 kg net weight')
                ->where('inventoryStats.3.label', 'Published lots')
                ->where('inventoryStats.3.value', '1')
                ->where('inventoryStats.4.label', 'Buyer offers')
                ->where('inventoryStats.4.value', '1')
                ->where('inventoryStats.5.label', 'Awaiting review')
                ->where('inventoryStats.5.value', '1'));
    }

    public function test_invalid_batch_selection_rolls_back_lot_and_all_batch_changes(): void
    {
        $context = $this->context();
        $eligible = $this->batch($context, 'BTH-LOT-201', 300);
        $ineligible = $this->batch($context, 'BTH-LOT-202', 300, 'depleted');

        $this->actingAs($context['user'])->from(route('inventory.index'))->post(route('inventory.lots.store'), [
            ...$this->validLotPayload(),
            'batch_ids' => [$eligible->id, $ineligible->id],
        ])->assertSessionHasErrors('batch_ids');

        $this->assertDatabaseCount('lots', 0);
        $this->assertDatabaseCount('lot_batch', 0);
        $this->assertDatabaseHas('batches', ['id' => $eligible->id, 'status' => 'received']);
        $this->assertDatabaseHas('batches', ['id' => $ineligible->id, 'status' => 'depleted']);
    }

    public function test_batch_can_be_split_across_multiple_lots_up_to_its_remaining_weight(): void
    {
        $context = $this->context();
        $batch = $this->batch($context, 'BTH-SPLIT-LOT-001', 600);

        $this->actingAs($context['user'])->post(route('inventory.lots.store'), [
            ...$this->validLotPayload(),
            'quantity_bags' => 5,
            'batch_ids' => [$batch->id],
        ])->assertSessionHasNoErrors();

        $available = app(\App\Services\BatchService::class)->availableForLot($context['user']->id, $context['inventory']->id);
        $this->assertCount(1, $available);
        $this->assertSame(300.0, (float) $available->first()->weight - (float) $available->first()->lot_batches_sum_allocation_kg);

        $this->actingAs($context['user'])->post(route('inventory.lots.store'), [
            ...$this->validLotPayload(),
            'lot_number' => 'LOT-SPLIT-LOT-002',
            'quantity_bags' => 5,
            'batch_ids' => [$batch->id],
        ])->assertSessionHasNoErrors();

        $this->actingAs($context['user'])->post(route('inventory.lots.store'), [
            ...$this->validLotPayload(),
            'lot_number' => 'LOT-SPLIT-LOT-003',
            'quantity_bags' => 5,
            'batch_ids' => [$batch->id],
        ])->assertSessionHasErrors('batch_ids');

        $this->assertDatabaseCount('lots', 2);
        $this->assertSame(600.0, (float) LotBatch::query()->where('batch_id', $batch->id)->sum('allocation_kg'));
        $this->assertDatabaseHas('batches', ['id' => $batch->id, 'status' => Batch::STATUS_ASSIGNED_TO_LOT]);
    }

    public function test_duplicate_or_already_assigned_batches_cannot_be_selected_again(): void
    {
        $context = $this->context();
        $batch = $this->batch($context, 'BTH-LOT-301', 600);
        $existingLot = Lot::query()->create([
            'user_id' => $context['user']->id,
            'inventory_id' => $context['inventory']->id,
            'lot_number' => 'LOT-EXISTING-301',
            'process' => 'Washed',
            'grade' => 'A1',
            'quantity_bags' => 10,
            'bag_weight_kg' => 60,
            'net_weight_kg' => 600,
            'status' => 'draft',
        ]);
        LotBatch::query()->create([
            'lot_id' => $existingLot->id,
            'batch_id' => $batch->id,
            'batch_number' => $batch->batch_number,
            'allocation_kg' => 600,
            'user_id' => $context['user']->id,
        ]);

        $this->actingAs($context['user'])->from(route('inventory.index'))->post(route('inventory.lots.store'), [
            ...$this->validLotPayload(),
            'batch_ids' => [$batch->id],
        ])->assertSessionHasErrors('batch_ids');

        $this->assertDatabaseCount('lots', 1);
        $this->assertDatabaseCount('lot_batch', 1);
        $this->assertDatabaseHas('batches', ['id' => $batch->id, 'status' => 'received']);
    }

    public function test_duplicate_batch_ids_are_rejected_without_creating_a_lot(): void
    {
        $context = $this->context();
        $batch = $this->batch($context, 'BTH-LOT-401', 600);

        $this->actingAs($context['user'])->from(route('inventory.index'))->post(route('inventory.lots.store'), [
            ...$this->validLotPayload(),
            'batch_ids' => [$batch->id, $batch->id],
        ])->assertSessionHasErrors(['batch_ids.0', 'batch_ids.1']);

        $this->assertDatabaseCount('lots', 0);
        $this->assertDatabaseCount('lot_batch', 0);
        $this->assertDatabaseHas('batches', ['id' => $batch->id, 'status' => 'received']);
    }

    public function test_attach_batch_respects_lot_remaining_weight_and_batch_weight(): void
    {
        $context = $this->context();
        $lot = $this->lot($context, 'LOT-ATTACH-501', 500);
        $first = $this->batch($context, 'BTH-ATTACH-501', 300);
        $second = $this->batch($context, 'BTH-ATTACH-502', 400);

        $this->actingAs($context['user'])->post(route('lot.batches.store', $lot), [
            'batch_number' => $first->batch_number,
            'allocation_kg' => 301,
        ])->assertSessionHasErrors('allocation_kg');

        $this->assertDatabaseCount('lot_batch', 0);
        $this->assertDatabaseHas('batches', ['id' => $first->id, 'status' => 'received']);

        $this->actingAs($context['user'])->post(route('lot.batches.store', $lot), [
            'batch_number' => $first->batch_number,
            'allocation_kg' => 250,
        ])->assertSessionHasNoErrors();

        $this->actingAs($context['user'])->post(route('lot.batches.store', $lot), [
            'batch_number' => $second->batch_number,
            'allocation_kg' => 251,
        ])->assertSessionHasErrors('allocation_kg');

        $this->assertDatabaseCount('lot_batch', 1);
        $this->assertDatabaseHas('lot_batch', [
            'lot_id' => $lot->id,
            'batch_id' => $first->id,
            'allocation_kg' => 250,
            'previous_batch_status' => 'received',
        ]);
        $this->assertDatabaseHas('batches', ['id' => $first->id, 'status' => 'assigned_to_lot']);
        $this->assertDatabaseHas('batches', ['id' => $second->id, 'status' => 'received']);

        $this->actingAs($context['user'])->delete(route('lot.batches.destroy', [$lot, $first]))
            ->assertSessionHasErrors('batch');
        $this->assertDatabaseHas('lot_batch', ['lot_id' => $lot->id, 'batch_id' => $first->id, 'previous_batch_status' => 'received']);
        $this->assertDatabaseHas('batches', ['id' => $first->id, 'status' => 'assigned_to_lot']);
    }

    public function test_linked_lot_and_batch_cannot_be_deleted_or_unlinked(): void
    {
        $context = $this->context();
        $lot = $this->lot($context, 'LOT-KEEP-601', 300);
        $batch = $this->batch($context, 'BTH-KEEP-601', 300);
        LotBatch::query()->create([
            'lot_id' => $lot->id,
            'batch_id' => $batch->id,
            'batch_number' => $batch->batch_number,
            'allocation_kg' => 300,
            'previous_batch_status' => $batch->status,
            'user_id' => $context['user']->id,
        ]);

        $this->actingAs($context['user'])->delete(route('lot.batches.destroy', [$lot, $batch]))
            ->assertSessionHasErrors('batch');
        $this->actingAs($context['user'])->delete(route('lot.destroy', $lot))
            ->assertSessionHasErrors('lot');
        $this->actingAs($context['user'])->delete(route('batch.destroy', $batch))
            ->assertSessionHasErrors('batch');

        $this->assertDatabaseHas('lot_batch', ['lot_id' => $lot->id, 'batch_id' => $batch->id]);
        $this->assertDatabaseHas('lots', ['id' => $lot->id]);
        $this->assertDatabaseHas('batches', ['id' => $batch->id, 'status' => 'received']);
    }

    public function test_lot_allocation_exactly_equal_to_weight_is_allowed(): void
    {
        $context = $this->context();
        $lot = $this->lot($context, 'LOT-WEIGHT-EXACT', 300);
        $batch = $this->batch($context, 'BTH-WEIGHT-EXACT', 300);
        $this->lotLink($context, $lot, $batch, 300);

        $updated = app(LotService::class)->update($lot, ['quantity_bags' => 5, 'bag_weight_kg' => '60.00']);

        $this->assertSame('300.00', $updated->net_weight_kg);
        $this->assertDatabaseHas('lot_batch', ['lot_id' => $lot->id, 'allocation_kg' => '300.00']);
    }

    public function test_lot_edit_rejects_one_cent_allocation_excess_and_preserves_values(): void
    {
        $context = $this->context();
        $lot = $this->lot($context, 'LOT-WEIGHT-CENT', 300);
        $batch = $this->batch($context, 'BTH-WEIGHT-CENT', 300);
        $link = $this->lotLink($context, $lot, $batch, '300.00');

        try {
            app(LotService::class)->update($lot, ['quantity_bags' => 1, 'bag_weight_kg' => '299.99']);
            $this->fail('An allocation greater than the lot by 0.01 kg must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('299.99 kg', $exception->errors()['quantity_bags'][0]);
            $this->assertStringContainsString('300.00 kg', $exception->errors()['quantity_bags'][0]);
        }

        $this->assertDatabaseHas('lots', ['id' => $lot->id, 'net_weight_kg' => '300.00']);
        $this->assertDatabaseHas('lot_batch', ['id' => $link->id, 'allocation_kg' => '300.00']);
    }

    public function test_lot_edit_rejects_larger_allocation_excess_and_decimal_rounding(): void
    {
        $context = $this->context();
        $lot = $this->lot($context, 'LOT-WEIGHT-LARGE', 300);
        $batch = $this->batch($context, 'BTH-WEIGHT-LARGE', 300);
        $this->lotLink($context, $lot, $batch, 300);

        try {
            app(LotService::class)->update($lot, ['quantity_bags' => 1, 'bag_weight_kg' => '299.50']);
            $this->fail('A larger allocation excess must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity_bags', $exception->errors());
        }

        $this->assertDatabaseHas('lots', ['id' => $lot->id, 'net_weight_kg' => '300.00']);
    }

    public function test_pending_received_and_partially_allocated_batches_are_eligible_for_lot_assignment(): void
    {
        $this->assertTrue(Batch::isEligibleForLot('pending'));
        $this->assertTrue(Batch::isEligibleForLot('received'));
        $this->assertTrue(Batch::isEligibleForLot('assigned_to_lot'));
    }

    public function test_reconciliation_decision_is_audited_without_changing_the_allocation(): void
    {
        $this->dropTestUniqueConstraintToRepresentUnreconciledLegacyData();
        $context = $this->context();
        $admin = User::factory()->create(['role' => 'admin']);
        $batch = $this->batch($context, 'BTH-REVIEW-01', 100);
        $firstLot = $this->lot($context, 'LOT-REVIEW-01', 100);
        $secondLot = $this->lot($context, 'LOT-REVIEW-02', 100);
        $link = $this->lotLink($context, $firstLot, $batch, 90);
        $this->lotLink($context, $secondLot, $batch, 90);

        $conflicts = app(LotBatchReconciliationService::class)->paginate([]);
        $this->assertSame(2, $conflicts->total());
        $this->assertTrue($conflicts->items()[0]['duplicate_batch']);
        $this->assertSame('180.00', $conflicts->items()[0]['batch_total_allocation_kg']);
        $this->assertNull($conflicts->items()[0]['previous_batch_status']);

        $review = app(LotBatchReconciliationService::class)->recordDecision($link, $admin->id, 'investigate', 'The historical relationship needs source document review.', true);

        $this->assertSame($link->id, $review->lot_batch_id);
        $this->assertSame('investigate', $review->decision);
        $this->assertSame($link->id, $review->original_values['relationship_id']);
        $this->assertSame('review_recorded_only', $review->action_performed);
        $this->assertSame(2, LotBatch::query()->where('batch_id', $batch->id)->count());
        $this->assertDatabaseHas('lot_batch', ['id' => $link->id, 'allocation_kg' => '90.00']);
        $this->assertDatabaseHas('batches', ['id' => $batch->id, 'status' => 'received']);
    }

    public function test_approved_correction_is_only_a_proposal_and_review_history_cannot_be_changed(): void
    {
        $this->dropTestUniqueConstraintToRepresentUnreconciledLegacyData();
        $context = $this->context();
        $admin = User::factory()->create(['role' => 'admin']);
        $batch = $this->batch($context, 'BTH-REVIEW-CORRECTION', 100);
        $lot = $this->lot($context, 'LOT-REVIEW-CORRECTION', 100);
        $link = $this->lotLink($context, $lot, $batch, 90);
        $otherLot = $this->lot($context, 'LOT-REVIEW-CORRECTION-OTHER', 100);
        $otherLink = $this->lotLink($context, $otherLot, $batch, 20);

        $review = app(LotBatchReconciliationService::class)->recordDecision(
            $link, $admin->id, 'correction_approved', 'Supporting weighbridge evidence confirms the revised amount.', true, '60.00'
        );

        $this->assertSame(['allocation_kg' => '60.00'], $review->approved_values);
        $this->assertSame('90.00', $link->fresh()->allocation_kg);
        $this->assertSame('20.00', $otherLink->fresh()->allocation_kg);
        $this->assertSame('review_recorded_only', $review->action_performed);
        $this->expectException(\LogicException::class);
        $review->update(['reason' => 'Changed after approval']);
    }

    public function test_account_deletion_is_blocked_when_it_would_remove_lot_batch_history(): void
    {
        $context = $this->context();
        $batch = $this->batch($context, 'BTH-DELETE-01', 100);
        $lot = $this->lot($context, 'LOT-DELETE-01', 100);
        $this->lotLink($context, $lot, $batch, 100);

        try {
            app(DeleteUser::class)->delete($context['user']);
            $this->fail('Accounts linked to lot–batch history must be protected from deletion.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('traceability history', strtolower($exception->errors()['password'][0]));
        }

        $this->assertDatabaseHas('users', ['id' => $context['user']->id]);
        $this->assertDatabaseHas('batches', ['id' => $batch->id]);
        $this->assertDatabaseHas('lots', ['id' => $lot->id]);
        $this->assertDatabaseHas('lot_batch', ['batch_id' => $batch->id, 'lot_id' => $lot->id]);
    }

    public function test_batch_weight_cannot_be_reduced_below_existing_allocation(): void
    {
        $context = $this->context();
        $batch = $this->batch($context, 'BTH-WEIGHT-GUARD', 100);
        $lot = $this->lot($context, 'LOT-WEIGHT-GUARD', 100);
        $this->lotLink($context, $lot, $batch, 75);

        try {
            app(\App\Services\BatchService::class)->update($batch, $this->validBatchUpdate($batch, '74.99'));
            $this->fail('Batch weight cannot be reduced below its allocation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('net_weight_kg', $exception->errors());
        }

        $this->assertDatabaseHas('batches', ['id' => $batch->id, 'weight' => '100.00']);
        $this->assertDatabaseHas('lot_batch', ['batch_id' => $batch->id, 'allocation_kg' => '75.00']);
    }

    public function test_administrator_can_open_reconciliation_workspace_but_other_users_cannot(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        UserProfile::query()->create(['user_id' => $admin->id]);
        $other = User::factory()->create(['role' => 'user', 'trade_role' => 'seller']);
        UserProfile::query()->create(['user_id' => $other->id]);

        $this->actingAs($other)->get(route('admin.lot-batch-reconciliation.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.lot-batch-reconciliation.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/LotBatchReconciliation/Index'));
    }

    public function test_non_admin_cannot_record_a_reconciliation_decision(): void
    {
        $context = $this->context();
        $batch = $this->batch($context, 'BTH-REVIEW-DENY', 100);
        $lot = $this->lot($context, 'LOT-REVIEW-DENY', 100);
        $link = $this->lotLink($context, $lot, $batch, 90);

        $this->actingAs($context['user'])->post(route('admin.lot-batch-reconciliation.decisions.store', $link), [
            'decision' => 'investigate',
            'reason' => 'This user should not record an administrator decision.',
            'confirmed' => true,
        ])->assertForbidden();

        $this->assertDatabaseCount('lot_batch_reconciliation_reviews', 0);
        $this->assertDatabaseHas('lot_batch', ['id' => $link->id, 'allocation_kg' => '90.00']);
    }

    public function test_lot_weight_cannot_be_reduced_below_its_existing_batch_allocations(): void
    {
        $context = $this->context();
        $lot = $this->lot($context, 'LOT-WEIGHT-701', 300);
        $batch = $this->batch($context, 'BTH-WEIGHT-701', 300);
        LotBatch::query()->create([
            'lot_id' => $lot->id,
            'batch_id' => $batch->id,
            'batch_number' => $batch->batch_number,
            'allocation_kg' => 300,
            'user_id' => $context['user']->id,
        ]);

        try {
            app(LotService::class)->update($lot, ['quantity_bags' => 4, 'bag_weight_kg' => 60]);
            $this->fail('Expected a lot weight validation error.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity_bags', $exception->errors());
        }

        $this->assertDatabaseHas('lots', ['id' => $lot->id, 'net_weight_kg' => 300]);
        $this->assertDatabaseHas('lot_batch', ['lot_id' => $lot->id, 'allocation_kg' => 300]);
    }

    private function lot(array $context, string $number, float $weight): Lot
    {
        return Lot::query()->create([
            'user_id' => $context['user']->id,
            'inventory_id' => $context['inventory']->id,
            'lot_number' => $number,
            'process' => 'Washed',
            'grade' => 'A1',
            'quantity_bags' => (int) ($weight / 60),
            'bag_weight_kg' => 60,
            'net_weight_kg' => $weight,
            'status' => 'draft',
        ]);
    }

    private function lotLink(array $context, Lot $lot, Batch $batch, int|float|string $allocation): LotBatch
    {
        return LotBatch::query()->create([
            'lot_id' => $lot->id,
            'batch_id' => $batch->id,
            'batch_number' => $batch->batch_number,
            'allocation_kg' => $allocation,
            'user_id' => $context['user']->id,
        ]);
    }

    private function validBatchUpdate(Batch $batch, string $weight): array
    {
        return [
            'batch_number' => $batch->batch_number,
            'variety' => $batch->variety ?? 'Arabica',
            'warehouse_location' => $batch->warehouse_location,
            'quantity_bags' => 2,
            'net_weight_kg' => $weight,
            'price' => 0,
            'currency' => 'USD',
            'moisture_content' => null,
            'processing_date' => now()->toDateString(),
            'processing_method' => 'Washed',
            'drying_method' => 'Sun dried',
            'drying_duration' => null,
            'milling_status' => null,
            'screen_size' => null,
            'defect_count' => null,
            'cup_score' => null,
            'notes' => null,
        ];
    }

    private function dropTestUniqueConstraintToRepresentUnreconciledLegacyData(): void
    {
        $hasConstraint = collect(Schema::getIndexes('lot_batch'))
            ->contains(fn (array $index): bool => ($index['name'] ?? null) === 'lot_batch_batch_id_unique');

        if ($hasConstraint) {
            Schema::table('lot_batch', fn ($table) => $table->dropUnique('lot_batch_batch_id_unique'));
        }
    }

    /** @return array{user: User, inventory: Inventory, farm: Farm} */
    private function context(): array
    {
        $user = User::factory()->create(['trade_role' => 'seller']);
        UserProfile::query()->create(['user_id' => $user->id]);
        $inventory = Inventory::query()->create([
            'user_id' => $user->id,
            'status' => Inventory::STATUS_ACTIVE,
            'activated_at' => now(),
        ]);

        $farmer = Farmer::query()->create([
            'first_name' => 'Lot',
            'last_name' => 'Test',
            'farmer_number' => 'FMR-LOT-'.uniqid(),
            'tel' => '+256700000099',
            'district' => 'Mbale',
        ]);
        $farm = Farm::query()->create([
            'farmer_id' => $farmer->id,
            'name' => 'Lot Test Farm',
            'location' => 'Mbale',
        ]);

        ProcessingMetadata::query()->create(['slug' => 'washed-lot', 'name' => 'Washed', 'is_active' => true]);
        CoffeeGrade::query()->create(['slug' => 'a1-lot', 'name' => 'A1', 'is_active' => true]);
        CropVarietyMetadata::query()->create(['slug' => 'arabica-lot', 'name' => 'Arabica', 'is_active' => true]);
        Country::query()->create(['name' => 'Uganda', 'iso2' => 'UG', 'iso3' => 'UGA', 'is_coffee_producer' => true]);

        return compact('user', 'inventory', 'farm');
    }

    private function batch(array $context, string $number, float $weight, string $status = 'received'): Batch
    {
        return Batch::query()->create([
            'user_id' => $context['user']->id,
            'inventory_id' => $context['inventory']->id,
            'batch_number' => $number,
            'warehouse_location' => 'Kampala',
            'quantity' => (int) ($weight / 60),
            'weight' => $weight,
            'status' => $status,
        ]);
    }

    private function collectionLink(array $context, Batch $batch, string $code): BatchFarmCollection
    {
        $collection = FarmCollection::query()->create([
            'user_id' => $context['user']->id,
            'inventory_id' => $context['inventory']->id,
            'farm_id' => $context['farm']->id,
            'collection_code' => $code,
            'status' => 'processing',
            'collection_date' => '2026-12-01',
            'coffee_type' => 'Arabica',
            'quantity' => 300,
            'unit' => 'kg',
        ]);

        return BatchFarmCollection::query()->create([
            'batch_id' => $batch->id,
            'farm_collection_id' => $collection->id,
            'user_id' => $context['user']->id,
            'status' => 'processing',
        ]);
    }

    /** @return array<string, mixed> */
    private function validLotPayload(): array
    {
        return [
            'lot_name' => 'Inventory Lot',
            'process' => 'Washed',
            'grade' => 'A1',
            'variety' => 'Arabica',
            'origin' => 'Uganda',
            'region' => 'Mbale',
            'year_of_harvest' => 2026,
            'moisture' => 11.5,
            'screen' => '16/18',
            'quantity_bags' => 10,
            'bag_weight_kg' => 60,
        ];
    }
}
