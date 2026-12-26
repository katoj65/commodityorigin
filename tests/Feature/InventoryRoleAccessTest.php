<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Farm;
use App\Models\FarmCollection;
use App\Models\Lot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class InventoryRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_and_combined_trading_role_can_crud_owned_inventory_records(): void
    {
        foreach (['seller', 'buyer_seller'] as $role) {
            $user = User::factory()->create(['trade_role' => $role]);
            $farm = new Farm(['archived_at' => null]);
            $collection = new FarmCollection(['user_id' => $user->id]);
            $collection->setRelation('farm', $farm);
            $batch = new Batch(['user_id' => $user->id]);
            $lot = new Lot(['user_id' => $user->id]);

            $this->assertTrue(Gate::forUser($user)->allows('viewAny', FarmCollection::class));
            $this->assertTrue(Gate::forUser($user)->allows('create', [FarmCollection::class, $farm]));
            $this->assertTrue(Gate::forUser($user)->allows('view', $collection));
            $this->assertTrue(Gate::forUser($user)->allows('update', $collection));
            $this->assertTrue(Gate::forUser($user)->allows('delete', $collection));

            foreach ([
                [Batch::class, $batch],
                [Lot::class, $lot],
            ] as [$model, $record]) {
                $this->assertTrue(Gate::forUser($user)->allows('viewAny', $model));
                $this->assertTrue(Gate::forUser($user)->allows('create', $model));
                $this->assertTrue(Gate::forUser($user)->allows('view', $record));
                $this->assertTrue(Gate::forUser($user)->allows('update', $record));
                $this->assertTrue(Gate::forUser($user)->allows('delete', $record));
            }
        }
    }

    public function test_buyer_is_not_granted_seller_inventory_crud_and_admin_can_manage_other_users_records(): void
    {
        $buyer = User::factory()->create(['trade_role' => 'buyer']);
        $seller = User::factory()->create(['trade_role' => 'seller']);
        $admin = User::factory()->create(['role' => 'admin']);
        $farm = new Farm(['archived_at' => null]);
        $collection = new FarmCollection(['user_id' => $seller->id]);
        $collection->setRelation('farm', $farm);
        $batch = new Batch(['user_id' => $seller->id]);
        $lot = new Lot(['user_id' => $seller->id]);

        foreach ([
            [FarmCollection::class, $collection],
            [Batch::class, $batch],
            [Lot::class, $lot],
        ] as [$model, $record]) {
            $this->assertFalse(Gate::forUser($buyer)->allows('viewAny', $model));
            $this->assertFalse(Gate::forUser($buyer)->allows(
                'create',
                $model === FarmCollection::class ? [FarmCollection::class, $farm] : $model,
            ));
            $this->assertFalse(Gate::forUser($buyer)->allows('view', $record));
            $this->assertFalse(Gate::forUser($buyer)->allows('update', $record));
            $this->assertFalse(Gate::forUser($buyer)->allows('delete', $record));

            $this->assertTrue(Gate::forUser($admin)->allows('view', $record));
            $this->assertTrue(Gate::forUser($admin)->allows('update', $record));
            $this->assertTrue(Gate::forUser($admin)->allows('delete', $record));
            $this->assertTrue(Gate::forUser($admin)->allows(
                'create',
                $model === FarmCollection::class ? [FarmCollection::class, $farm] : $model,
            ));
        }
    }
}
