<?php

namespace Tests\Feature;

use App\Models\Farm;
use App\Models\FarmCollection;
use App\Models\FarmCertification;
use App\Models\FarmDocument;
use App\Models\FarmSustainabilityPractice;
use App\Models\Farmer;
use App\Models\CertificationMetadata;
use App\Models\User;
use App\Models\UserFarmOwnership;
use App\Models\UserProfile;
use App\Services\FarmActivityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FarmActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_includes_real_collection_document_and_practice_events_in_date_order(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->makeFarm();

        $collection = FarmCollection::query()->create([
            'farm_id' => $farm->id,
            'collection_code' => 'COL-2026-ABC123',
            'collection_date' => '2026-12-04',
            'coffee_type' => 'Arabica',
            'quantity' => 125.5,
            'unit' => 'kg',
            'reference' => 'REF-001',
        ]);
        $collection->forceFill(['created_at' => '2026-12-04 11:00:00'])->save();

        $document = FarmDocument::query()->create([
            'farm_id' => $farm->id,
            'user_id' => $admin->id,
            'title' => 'Farm registration record',
            'document_type' => 'Registration',
            'file_path' => 'private/farm-record.pdf',
            'original_name' => 'farm-record.pdf',
        ]);
        $document->forceFill(['created_at' => '2026-12-05 09:30:00'])->save();

        $practice = FarmSustainabilityPractice::query()->create([
            'farm_id' => $farm->id,
            'user_id' => $admin->id,
            'practice' => 'agroforestry',
            'description' => 'Native shade trees maintained around the plot.',
        ]);
        $practice->forceFill(['created_at' => '2026-12-06 08:00:00'])->save();
        UserFarmOwnership::query()->create([
            'farm_id' => $farm->id,
            'user_id' => $admin->id,
            'ownership_percentage' => 100,
            'is_primary' => true,
        ])->forceFill(['created_at' => '2026-12-03 08:00:00'])->save();

        $response = $this->actingAs($admin)->getJson(route('farm.activity.index', $farm));

        $response->assertOk()
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('data.0.type', 'practice')
            ->assertJsonPath('data.0.title', 'Agroforestry')
            ->assertJsonPath('data.1.type', 'document')
            ->assertJsonPath('data.1.date_label', 'Uploaded')
            ->assertJsonPath('data.2.type', 'collection')
            ->assertJsonPath('data.2.reference', $collection->collection_code)
            ->assertJsonPath('data.2.date_label', 'Collection date')
            ->assertJsonPath('data.2.recorded_at', Carbon::parse('2026-12-04 11:00:00', config('app.timezone'))->toIso8601String())
            ->assertJsonPath('data.3.type', 'ownership');

        $this->assertSame(
            route('farm.collections.activity-show', [$farm->id, $collection->id]),
            $response->json('data.2.source_route'),
        );

        $this->assertStringNotContainsString('private/farm-record.pdf', $response->getContent());
        $this->assertNull($response->json('data.1.source_route'));
        $this->assertSame(4, $response->json('meta.total'));
    }

    public function test_activity_includes_ownership_relationship_records_and_excludes_all_other_farm_sources(): void
    {
        $admin = $this->userWithProfile('admin');
        $farmer = Farmer::query()->create([
            'farmer_number' => 'FARMER-UNLINKED-TEST',
            'first_name' => 'Shared',
            'last_name' => 'Farmer',
            'tel' => '0700000000',
            'district' => 'Mbale',
        ]);
        $farm = $this->makeFarm($farmer->id);
        $otherFarm = $this->makeFarm($farmer->id);

        FarmCollection::query()->create([
            'farm_id' => $otherFarm->id,
            'collection_date' => '2026-12-05',
            'coffee_type' => 'Robusta',
            'quantity' => 30,
            'unit' => 'kg',
            'reference' => 'OTHER-FARM-REF',
        ]);
        FarmDocument::query()->create([
            'farm_id' => $otherFarm->id,
            'user_id' => $admin->id,
            'title' => 'Other farm document',
            'document_type' => 'Registration',
            'file_path' => 'private/other-farm.pdf',
            'original_name' => 'other-farm.pdf',
        ]);
        FarmSustainabilityPractice::query()->create([
            'farm_id' => $otherFarm->id,
            'user_id' => $admin->id,
            'practice' => 'intercropping',
            'description' => 'Practice belongs to another farm.',
        ]);
        UserFarmOwnership::query()->create([
            'farm_id' => $otherFarm->id,
            'user_id' => $admin->id,
            'ownership_percentage' => 60,
            'is_primary' => true,
        ]);

        // The current schema requires every source row to have a real farm FK.
        // Confirm that constraint and verify a different farm_id does not
        // become an event merely because all rows share the same user_id.
        foreach (['farm_collections', 'farm_documents', 'farm_sustainability_practices', 'user_farm_ownership'] as $table) {
            $farmIdColumn = collect(Schema::getColumns($table))->firstWhere('name', 'farm_id');
            $this->assertNotNull($farmIdColumn);
            $this->assertFalse($farmIdColumn['nullable'], "{$table}.farm_id must remain required.");
        }

        $response = $this->actingAs($admin)->getJson(route('farm.activity.index', $farm));

        $response->assertOk()
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('data', []);
        $this->assertStringNotContainsString('OTHER-FARM-REF', $response->getContent());
        $this->assertStringNotContainsString('Other farm document', $response->getContent());
        $this->assertStringNotContainsString('intercropping', $response->getContent());
        $this->assertStringNotContainsString('ownership', strtolower($response->getContent()));
    }

    public function test_activity_uses_actual_collection_date_and_marks_missing_timestamps(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->makeFarm();

        FarmCollection::query()->create([
            'farm_id' => $farm->id,
            'collection_date' => '2026-12-01',
            'coffee_type' => 'Arabica',
            'quantity' => 10,
            'unit' => 'kg',
        ]);
        \Illuminate\Support\Facades\DB::table('farm_documents')->insert([
            'farm_id' => $farm->id,
            'user_id' => $admin->id,
            'title' => 'Undated record',
            'document_type' => 'Other',
            'file_path' => 'private/undated.pdf',
            'original_name' => 'undated.pdf',
            'mime_type' => null,
            'file_size' => null,
            'created_at' => null,
            'updated_at' => null,
        ]);

        $response = $this->actingAs($admin)->getJson(route('farm.activity.index', $farm));

        $response->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.type', 'collection')
            ->assertJsonPath('data.0.date_label', 'Collection date')
            ->assertJsonPath('data.1.event_date', null)
            ->assertJsonPath('data.1.date_label', 'Upload date not recorded')
            ->assertJsonPath('data.1.group_label', 'Date not recorded');
    }

    public function test_missing_collection_business_date_is_labelled_as_recording_time(): void
    {
        $farm = $this->makeFarm();
        $service = new FarmActivityService();
        $row = (object) [
            'type' => 'collection',
            'source_id' => 84,
            'event_date' => '2026-12-09 10:15:00',
            'recorded_at' => '2026-12-09 10:15:00',
            'title_value' => 'COL-TEST-84',
            'category_value' => 'Coffee collection',
            'description_value' => 'Arabica',
            'reference_value' => 'COL-TEST-84',
            'status_value' => 'pending',
            'amount_value' => '10.00',
            'unit_value' => 'kg',
            'primary_value' => null,
            'owner_first_name' => null,
            'owner_last_name' => null,
            'owner_email' => null,
            'date_precision' => 'datetime',
        ];

        $method = new \ReflectionMethod(FarmActivityService::class, 'normaliseEvent');
        $event = $method->invoke($service, $row, $farm);

        $this->assertSame('Recorded on (collection date unavailable)', $event['date_label']);
        $this->assertSame($event['recorded_at'], $event['event_date']);
    }

    public function test_activity_is_paginated_and_reports_the_dynamic_total(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->makeFarm();

        foreach (range(1, 23) as $day) {
            FarmCollection::query()->create([
                'farm_id' => $farm->id,
                'collection_date' => Carbon::create(2026, 1, 1)->addDays($day - 1)->toDateString(),
                'coffee_type' => 'Arabica',
                'quantity' => $day,
                'unit' => 'kg',
                'reference' => 'COLLECTION-'.$day,
            ]);
        }

        FarmDocument::query()->create([
            'farm_id' => $farm->id,
            'user_id' => $admin->id,
            'title' => 'One timeline document',
            'document_type' => 'Record',
            'file_path' => 'private/pagination-document.pdf',
            'original_name' => 'pagination-document.pdf',
        ]);
        FarmSustainabilityPractice::query()->create([
            'farm_id' => $farm->id,
            'user_id' => $admin->id,
            'practice' => 'agroforestry',
            'description' => 'One timeline practice',
        ]);
        UserFarmOwnership::query()->create([
            'farm_id' => $farm->id,
            'user_id' => $admin->id,
            'ownership_percentage' => 100,
            'is_primary' => true,
        ]);

        $firstPage = $this->actingAs($admin)->getJson(route('farm.activity.index', $farm));
        $firstPage->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.total', 26)
            ->assertJsonPath('meta.has_more', true)
            ->assertJsonStructure(['meta' => ['next_cursor']]);

        $secondPage = $this->getJson(route('farm.activity.index', [
            'farm' => $farm->id,
            'page' => 2,
            'cursor' => $firstPage->json('meta.next_cursor'),
        ]));
        $secondPage->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('meta.total', 26)
            ->assertJsonPath('meta.has_more', false);

        $allIds = collect($firstPage->json('data'))
            ->pluck('id')
            ->concat(collect($secondPage->json('data'))->pluck('id'));
        $this->assertCount(26, $allIds->unique());

        $customPage = $this->getJson(route('farm.activity.index', ['farm' => $farm->id, 'per_page' => 10]));
        $customPage->assertOk()->assertJsonCount(10, 'data')->assertJsonPath('meta.per_page', 10);
        $customPage2 = $this->getJson(route('farm.activity.index', [
            'farm' => $farm->id,
            'page' => 2,
            'per_page' => 10,
            'cursor' => $customPage->json('meta.next_cursor'),
        ]));
        $customPage3 = $this->getJson(route('farm.activity.index', [
            'farm' => $farm->id,
            'page' => 3,
            'per_page' => 10,
            'cursor' => $customPage2->json('meta.next_cursor'),
        ]));
        $customPage2->assertOk()->assertJsonCount(10, 'data')->assertJsonPath('meta.has_more', true);
        $customPage3->assertOk()->assertJsonCount(6, 'data')->assertJsonPath('meta.has_more', false);
        $cursorPageIds = collect($customPage->json('data'))->pluck('id')
            ->concat(collect($customPage2->json('data'))->pluck('id'))
            ->concat(collect($customPage3->json('data'))->pluck('id'));
        $this->assertCount(26, $cursorPageIds->unique());

        $this->getJson(route('farm.activity.index', ['farm' => $farm->id, 'per_page' => 51]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
        $this->getJson(route('farm.activity.index', ['farm' => $farm->id, 'page' => 10001]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('page');
        $this->getJson(route('farm.activity.index', ['farm' => $farm->id, 'page' => 2]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cursor');
        $this->getJson(route('farm.activity.index', ['farm' => $farm->id, 'cursor' => 'invalid']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cursor');
    }

    public function test_same_description_and_timestamp_are_kept_as_distinct_records_without_duplicate_ids(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->makeFarm();

        foreach (['intercropping', 'agroforestry'] as $practice) {
            FarmSustainabilityPractice::query()->create([
                'farm_id' => $farm->id,
                'user_id' => $admin->id,
                'practice' => $practice,
                'description' => 'Similar recorded practice.',
                'created_at' => '2026-12-08 10:00:00',
                'updated_at' => '2026-12-08 10:00:00',
            ]);
        }

        $response = $this->actingAs($admin)->getJson(route('farm.activity.index', $farm));
        $ids = collect($response->json('data'))->pluck('id');

        $response->assertOk()->assertJsonPath('meta.total', 2);
        $this->assertCount(2, $ids->unique());
        $this->assertSame(2, $ids->count());
    }

    public function test_a_certification_document_is_emitted_once_even_with_its_certification_relationship(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->makeFarm();
        $metadata = CertificationMetadata::query()->create([
            'slug' => 'activity-test-standard',
            'name' => 'Activity Test Standard',
        ]);
        $certification = FarmCertification::query()->create([
            'farm_id' => $farm->id,
            'certification_metadata_id' => $metadata->id,
            'certification_name' => $metadata->name,
            'status' => 'active',
        ]);
        $document = FarmDocument::query()->create([
            'farm_id' => $farm->id,
            'user_id' => $admin->id,
            'farm_certification_id' => $certification->id,
            'title' => 'Certificate file',
            'document_type' => 'Certification',
            'file_path' => 'private/activity-certificate.pdf',
            'original_name' => 'activity-certificate.pdf',
        ]);

        $response = $this->actingAs($admin)->getJson(route('farm.activity.index', $farm));

        $response->assertOk()->assertJsonPath('meta.total', 1)->assertJsonCount(1, 'data');
        $this->assertSame('document:'.$document->id, $response->json('data.0.id'));
    }

    public function test_timeline_groups_today_yesterday_this_week_this_month_and_previous_years(): void
    {
        config(['app.timezone' => 'Africa/Kampala']);
        Carbon::setTestNow(Carbon::parse('2026-12-09 12:00:00', 'Africa/Kampala'));

        try {
            $admin = $this->userWithProfile('admin');
            $farm = $this->makeFarm();
            $events = [
                'Today' => '2026-12-09 09:00:00',
                'Yesterday' => '2026-12-08 16:00:00',
                'Earlier this week' => '2026-12-07 09:00:00',
                'Earlier this month' => '2026-12-02 09:00:00',
                'November 2026' => '2026-11-30 09:00:00',
                'December 2025' => '2025-12-31 09:00:00',
            ];

            foreach ($events as $label => $createdAt) {
                $practice = FarmSustainabilityPractice::query()->create([
                    'farm_id' => $farm->id,
                    'user_id' => $admin->id,
                    'practice' => 'intercropping',
                    'description' => $label,
                ]);
                $practice->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
            }

            $response = $this->actingAs($admin)->getJson(route('farm.activity.index', $farm));
            $groupsByDescription = collect($response->json('data'))
                ->keyBy('description')
                ->map(fn (array $event): string => $event['group_label']);

            $response->assertOk();
            foreach ($events as $expectedGroup => $_) {
                $this->assertSame($expectedGroup, $groupsByDescription->get($expectedGroup));
            }
        } finally {
            Carbon::setTestNow();
            config(['app.timezone' => 'UTC']);
        }
    }

    public function test_events_around_local_midnight_are_grouped_in_the_application_timezone(): void
    {
        config(['app.timezone' => 'Africa/Kampala']);
        Carbon::setTestNow(Carbon::parse('2026-12-09 00:30:00', 'Africa/Kampala'));

        try {
            $admin = $this->userWithProfile('admin');
            $farm = $this->makeFarm();

            foreach ([
                ['title' => 'At local midnight boundary', 'created_at' => '2026-12-08T21:30:00+00:00'],
                ['title' => 'Before local midnight boundary', 'created_at' => '2026-12-08T20:59:59+00:00'],
            ] as $row) {
                DB::table('farm_documents')->insert([
                    'farm_id' => $farm->id,
                    'user_id' => $admin->id,
                    'title' => $row['title'],
                    'document_type' => 'Record',
                    'file_path' => 'private/'.str()->slug($row['title']).'.pdf',
                    'original_name' => 'boundary.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => 100,
                    'created_at' => $row['created_at'],
                    'updated_at' => $row['created_at'],
                ]);
            }

            $response = $this->actingAs($admin)->getJson(route('farm.activity.index', $farm));
            $eventsByTitle = collect($response->json('data'))->keyBy('description');

            $response->assertOk();
            $this->assertSame('Today', $eventsByTitle->get('At local midnight boundary')['group_label']);
            $this->assertSame('Yesterday', $eventsByTitle->get('Before local midnight boundary')['group_label']);
        } finally {
            Carbon::setTestNow();
            config(['app.timezone' => 'UTC']);
        }
    }

    public function test_ownership_event_is_described_as_a_relationship_record(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->makeFarm();
        UserFarmOwnership::query()->create([
            'farm_id' => $farm->id,
            'user_id' => $admin->id,
            'ownership_percentage' => 60,
            'is_primary' => true,
        ]);

        $response = $this->actingAs($admin)->getJson(route('farm.activity.index', $farm));

        $response->assertOk()
            ->assertJsonPath('data.0.title', 'Ownership relationship recorded')
            ->assertJsonPath('data.0.date_label', 'Relationship recorded');
        $this->assertStringNotContainsString('grant date', strtolower($response->getContent()));
    }

    public function test_only_administrators_can_access_farm_activity(): void
    {
        $admin = $this->userWithProfile('admin');
        $buyer = $this->userWithProfile('buyer');
        $farm = $this->makeFarm();

        $this->actingAs($buyer)->getJson(route('farm.activity.index', $farm))->assertForbidden();
        $this->actingAs($admin)->getJson(route('farm.activity.index', $farm))->assertOk();
    }

    public function test_timeline_collection_link_is_farm_scoped_and_authorized(): void
    {
        $admin = $this->userWithProfile('admin');
        $buyer = $this->userWithProfile('buyer');
        $farm = $this->makeFarm();
        $otherFarm = $this->makeFarm();
        $collection = FarmCollection::query()->create([
            'farm_id' => $farm->id,
            'collection_date' => '2026-12-08',
            'coffee_type' => 'Arabica',
            'quantity' => 12,
            'unit' => 'kg',
        ]);

        $timeline = $this->actingAs($admin)->getJson(route('farm.activity.index', $farm));
        $timeline->assertOk();
        $this->get($timeline->json('data.0.source_route'))->assertOk();

        $this->get(route('farm.collections.activity-show', [$otherFarm->id, $collection->id]))
            ->assertNotFound();
        $this->actingAs($buyer)
            ->get(route('farm.collections.activity-show', [$farm->id, $collection->id]))
            ->assertForbidden();
    }

    public function test_a_farm_without_activity_returns_a_genuine_empty_timeline(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->makeFarm();

        $this->actingAs($admin)->getJson(route('farm.activity.index', $farm))
            ->assertOk()
            ->assertExactJson([
                'data' => [],
                'meta' => [
                    'page' => 1,
                    'per_page' => 20,
                    'total' => 0,
                    'has_more' => false,
                    'next_cursor' => null,
                    'timezone' => config('app.timezone'),
                ],
            ]);
    }

    private function makeFarm(?int $farmerId = null): Farm
    {
        return Farm::query()->create(['name' => 'Activity Test Farm', 'farmer_id' => $farmerId]);
    }

    private function userWithProfile(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }
}
