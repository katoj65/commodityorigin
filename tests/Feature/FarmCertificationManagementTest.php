<?php

namespace Tests\Feature;

use App\Models\CertificationMetadata;
use App\Models\Farm;
use App\Models\FarmCertification;
use App\Models\FarmDocument;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FarmCertificationManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_administrator_can_create_and_view_certification_with_private_file(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->farm();
        $this->certificationMetadata('Organic Certified');
        $file = UploadedFile::fake()->create('organic-certificate.pdf', 100, 'application/pdf');

        $this->actingAs($admin)->post(route('farm.certifications.store', $farm), [
            'certification_name' => 'Organic Certified',
            'certification_type' => 'Organic',
            'certificate_number' => 'ORG-124',
            'issuing_body' => 'Uganda Organic Certification Ltd',
            'issue_date' => '2026-01-01',
            'expiry_date' => now()->addMonths(8)->toDateString(),
            'status' => 'active',
            'scope' => 'Coffee production and handling',
            'notes' => 'Annual renewal required',
            'document' => $file,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $record = FarmCertification::query()->where('farm_id', $farm->id)->firstOrFail();
        $document = FarmDocument::query()->where('farm_certification_id', $record->id)->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);
        $this->assertSame($admin->id, $record->created_by_user_id);
        $this->assertSame('local', $document->storage_disk);
        $this->assertDatabaseHas('farm_certifications', [
            'id' => $record->id,
            'certification_metadata_id' => $this->metadataId('Organic Certified'),
            'certification_name' => 'Organic Certified',
            'status' => 'active',
            'certificate_number' => 'ORG-124',
        ]);

        $this->actingAs($admin)->get(route('farm.show', $farm))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Farm/FarmProfile')
                ->has('certificationRecords', 1)
                ->where('certificationRecords.0.certification_name', 'Organic Certified')
                ->where('certificationRecords.0.status', 'active')
                ->where('certificationRecords.0.has_document', true)
                ->where('certificationRecords.0.document_name', 'organic-certificate.pdf')
                ->where('certificationRecords.0.document_download_url', route('farm.certifications.document', [$farm->id, $record->id]))
                ->missing('certificationRecords.0.document_path')
            );

        $this->actingAs($admin)->get(route('farm.certifications.document', [$farm, $record]))
            ->assertOk()->assertHeader('content-disposition', 'attachment; filename=organic-certificate.pdf');
    }

    public function test_administrator_can_edit_and_replace_document_and_delete_without_orphaned_files(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->farm();
        $firstFile = UploadedFile::fake()->create('old.pdf', 50, 'application/pdf');
        $this->actingAs($admin)->post(route('farm.certifications.store', $farm), [
            'certification_name' => 'Fairtrade', 'status' => 'pending', 'document' => $firstFile,
        ])->assertSessionHasNoErrors();
        $record = FarmCertification::query()->where('farm_id', $farm->id)->firstOrFail();
        $oldPath = $record->document->file_path;

        $this->actingAs($admin)->post(route('farm.certifications.update', [$farm, $record]), [
            '_method' => 'patch',
            'certification_name' => 'Fairtrade',
            'certificate_number' => 'FT-22',
            'issue_date' => '2026-02-01',
            'expiry_date' => '2027-02-01',
            'status' => 'active',
            'document' => UploadedFile::fake()->create('replacement.pdf', 70, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $record->refresh()->load('document');
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($record->document->file_path);
        $this->assertSame('FT-22', $record->certificate_number);
        $this->assertSame($admin->id, $record->created_by_user_id);

        $replacementPath = $record->document->file_path;
        $this->actingAs($admin)->delete(route('farm.certifications.destroy', [$farm, $record]))
            ->assertSessionHasNoErrors()->assertRedirect();
        Storage::disk('local')->assertMissing($replacementPath);
        $this->assertDatabaseMissing('farm_certifications', ['id' => $record->id]);
        $this->assertDatabaseMissing('farm_documents', ['farm_certification_id' => $record->id]);
    }

    public function test_status_and_expiry_are_derived_without_reactivating_suspended_or_revoked_records(): void
    {
        Carbon::setTestNow('2026-12-08 10:00:00');
        $farm = $this->farm();
        $records = [
            $this->record($farm, ['status' => 'active', 'expiry_date' => '2026-12-07']),
            $this->record($farm, ['status' => 'active', 'expiry_date' => '2026-12-20']),
            $this->record($farm, ['status' => 'active', 'expiry_date' => null]),
            $this->record($farm, ['status' => 'pending', 'expiry_date' => '2026-12-10']),
            $this->record($farm, ['status' => 'suspended', 'expiry_date' => '2026-12-07']),
            $this->record($farm, ['status' => 'revoked', 'expiry_date' => '2026-12-20']),
        ];

        $this->assertSame('expired', $records[0]->effectiveStatus());
        $this->assertSame('active', $records[1]->effectiveStatus());
        $this->assertTrue($records[1]->isApproachingExpiry());
        $this->assertSame(12, $records[1]->daysUntilExpiry());
        $this->assertSame('active', $records[2]->effectiveStatus());
        $this->assertNull($records[2]->daysUntilExpiry());
        $this->assertFalse($records[2]->isApproachingExpiry());
        $this->assertSame('pending', $records[3]->effectiveStatus());
        $this->assertSame('suspended', $records[4]->effectiveStatus());
        $this->assertSame('revoked', $records[5]->effectiveStatus());

        Carbon::setTestNow();
    }

    public function test_expiry_order_file_and_status_validation_are_enforced(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->farm();

        $this->actingAs($admin)->post(route('farm.certifications.store', $farm), [
            'certification_name' => 'Invalid Dates',
            'issue_date' => '2026-10-01',
            'expiry_date' => '2026-09-01',
            'status' => 'active',
        ])->assertSessionHasErrors('expiry_date');

        $this->actingAs($admin)->post(route('farm.certifications.store', $farm), [
            'certification_name' => 'Invalid Status',
            'status' => 'verified',
        ])->assertSessionHasErrors('status');

        $this->actingAs($admin)->post(route('farm.certifications.store', $farm), [
            'certification_name' => 'Invalid File',
            'status' => 'pending',
            'document' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors('document');

        $this->assertDatabaseCount('farm_certifications', 0);
    }

    public function test_only_administrators_can_manage_or_download_and_cross_farm_records_are_hidden(): void
    {
        $admin = $this->userWithProfile('admin');
        $buyer = $this->userWithProfile('buyer');
        $farm = $this->farm();
        $otherFarm = $this->farm();
        $record = $this->record($otherFarm, ['status' => 'active']);

        $this->actingAs($buyer)->post(route('farm.certifications.store', $farm), [
            'certification_name' => 'Unauthorized', 'status' => 'active',
        ])->assertForbidden();
        $this->actingAs($buyer)->get(route('farm.show', $otherFarm))->assertForbidden();
        $this->actingAs($buyer)->patch(route('farm.certifications.update', [$otherFarm, $record]), [
            'certification_name' => 'Unauthorized update', 'status' => 'active',
        ])->assertForbidden();
        $this->actingAs($buyer)->delete(route('farm.certifications.destroy', [$otherFarm, $record]))->assertForbidden();
        $this->actingAs($buyer)->get(route('farm.certifications.document', [$otherFarm, $record]))->assertForbidden();
        $this->actingAs($admin)->patch(route('farm.certifications.update', [$farm, $record]), [
            'certification_name' => 'Cross farm', 'status' => 'active',
        ])->assertNotFound();
        $this->actingAs($admin)->delete(route('farm.certifications.destroy', [$farm, $record]))->assertNotFound();
        $this->actingAs($admin)->get(route('farm.certifications.document', [$farm, $record]))->assertNotFound();

        $this->assertDatabaseHas('farm_certifications', ['id' => $record->id, 'farm_id' => $otherFarm->id]);
    }

    public function test_existing_certification_links_are_preserved_as_pending_without_fabricating_status(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->farm();
        $metadata = $this->certificationMetadata('Rainforest Alliance');
        $farm->certifications()->attach($metadata->id);
        $legacyRecord = FarmCertification::query()->where('farm_id', $farm->id)->firstOrFail();

        $this->actingAs($admin)->get(route('farm.show', $farm))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('certificationRecords', 1)
                ->where('certificationRecords.0.certification_name', 'Rainforest Alliance')
                ->where('certificationRecords.0.status', 'pending')
                ->where('certificationRecords.0.has_document', false)
                ->where('farm.certifications.0.name', 'Rainforest Alliance')
            );

        $this->assertDatabaseHas('farm_certifications', [
            'id' => $legacyRecord->id,
            'farm_id' => $farm->id,
            'certification_metadata_id' => $metadata->id,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->patch(route('farm.update', $farm), ['name' => 'Farm after edit'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('farm_certifications', ['id' => $legacyRecord->id, 'farm_id' => $farm->id]);
    }

    public function test_expiry_warnings_and_active_status_are_recalculated_in_profile_resource(): void
    {
        Carbon::setTestNow('2026-12-08 10:00:00');
        $admin = $this->userWithProfile('admin');
        $farm = $this->farm();
        $expired = $this->record($farm, ['certification_name' => 'Past expiry', 'status' => 'active', 'expiry_date' => '2026-12-07']);
        $warning = $this->record($farm, ['certification_name' => 'Expiring soon', 'status' => 'active', 'expiry_date' => '2026-12-20']);

        $this->actingAs($admin)->get(route('farm.show', $farm))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('certificationRecords.0.id', $warning->id)
                ->where('certificationRecords.0.status', 'active')
                ->where('certificationRecords.0.is_approaching_expiry', true)
                ->where('certificationRecords.0.days_until_expiry', 12)
                ->where('certificationRecords.1.id', $expired->id)
                ->where('certificationRecords.1.status', 'expired')
                ->where('certificationRecords.1.is_approaching_expiry', false)
            );

        Carbon::setTestNow();
    }

    public function test_admin_deletion_preserves_certification_and_document_attribution_records(): void
    {
        $admin = $this->userWithProfile('admin');
        $farm = $this->farm();
        $record = $this->record($farm, ['created_by_user_id' => $admin->id]);
        $document = FarmDocument::query()->create([
            'farm_id' => $farm->id,
            'farm_certification_id' => $record->id,
            'user_id' => $admin->id,
            'title' => 'Certificate file',
            'document_type' => 'Certification Certificate',
            'file_path' => 'farm-certifications/file.pdf',
            'storage_disk' => 'local',
            'original_name' => 'file.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
        ]);

        $admin->delete();

        $this->assertDatabaseHas('farm_certifications', ['id' => $record->id, 'created_by_user_id' => null]);
        $this->assertDatabaseHas('farm_documents', ['id' => $document->id, 'user_id' => null, 'farm_certification_id' => $record->id]);
    }

    private function record(Farm $farm, array $overrides = []): FarmCertification
    {
        return FarmCertification::query()->create(array_merge([
            'farm_id' => $farm->id,
            'certification_name' => 'Test Certification',
            'status' => 'active',
        ], $overrides));
    }

    private function farm(): Farm
    {
        return Farm::query()->create(['name' => 'Certification Test Farm']);
    }

    private function certificationMetadata(string $name): CertificationMetadata
    {
        return CertificationMetadata::query()->firstOrCreate(
            ['slug' => str($name)->slug()->toString()],
            ['name' => $name, 'sort_order' => 1, 'is_active' => true],
        );
    }

    private function metadataId(string $name): int
    {
        return (int) $this->certificationMetadata($name)->id;
    }

    private function userWithProfile(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }
}
