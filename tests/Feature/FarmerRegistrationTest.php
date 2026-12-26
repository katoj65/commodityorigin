<?php

namespace Tests\Feature;

use App\Models\Farmer;
use App\Models\FarmerRegistration;
use App\Models\User;
use App\Models\UserProfile;
use App\Helpers\FarmerImportHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia as Assert;
use App\Services\FarmerService;
use Tests\TestCase;

class FarmerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_register_farmer_with_reference_and_creator_audit(): void
    {
        $administrator = $this->userWithProfile('admin');

        $response = $this->actingAs($administrator)->post(route('farmer.store'), $this->validFarmerData());

        $farmer = Farmer::query()->firstOrFail();

        $response->assertRedirect(route('farmer.show', $farmer));
        $response->assertSessionHas('success', 'Farmer registered successfully.');
        $this->assertMatchesRegularExpression('/^FMR-\d{4}-[A-Z0-9]{6}$/', $farmer->farmer_number);
        $this->assertSame($administrator->id, $farmer->registration->admin_user_id);
        $this->assertDatabaseHas('farmer_registrations', [
            'farmer_id' => $farmer->id,
            'admin_user_id' => $administrator->id,
        ]);
        $this->assertFalse(Schema::hasColumn('farmers', 'created_by_user_id'));
        $this->assertNull($farmer->user_id);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_farmer_registration_requires_administrator_access(): void
    {
        $nonAdministrator = $this->userWithProfile('buyer');

        $this->actingAs($nonAdministrator)
            ->post(route('farmer.store'), $this->validFarmerData())
            ->assertForbidden();

        $this->assertDatabaseCount('farmers', 0);
    }

    public function test_duplicate_check_returns_minimal_match_details_for_administrator(): void
    {
        $administrator = $this->userWithProfile('admin');
        $existing = Farmer::query()->create([
            'farmer_number' => 'FMR-2026-EXIST1',
            'first_name' => 'Grace',
            'last_name' => 'Auma',
            'tel' => '+256 777 123 456',
            'email' => 'grace@example.com',
            'district' => 'Masaka',
            'national_id' => 'CM123456789ABC',
        ]);

        $response = $this->actingAs($administrator)
            ->postJson(route('farmer.duplicate-check'), [
                'first_name' => 'Grace',
                'last_name' => 'Auma',
                'district' => 'Masaka',
                'tel' => '+256-777-123-456',
                'email' => 'GRACE@example.com',
            ]);

        $response->assertOk()
            ->assertJsonPath('duplicates.0.id', $existing->id)
            ->assertJsonPath('duplicates.0.farmer_number', 'FMR-2026-EXIST1')
            ->assertJsonPath('duplicates.0.match_reasons', ['Email', 'Phone number', 'Name and district'])
            ->assertJsonMissingPath('duplicates.0.email')
            ->assertJsonMissingPath('duplicates.0.national_id');
    }

    public function test_duplicate_check_normalizes_national_id_email_and_phone_formatting(): void
    {
        $administrator = $this->userWithProfile('admin');
        $existing = Farmer::query()->create([
            'farmer_number' => 'FMR-2026-NORM01',
            'first_name' => 'Miriam',
            'last_name' => 'Nabirye',
            'tel' => '(+256) 700.123.456',
            'email' => 'MIRIAM@example.com ',
            'district' => 'Masaka',
            'national_id' => 'CM-123 456-ABC',
        ]);

        $this->actingAs($administrator)
            ->postJson(route('farmer.duplicate-check'), [
                'national_id' => 'cm123456abc',
                'email' => 'miriam@EXAMPLE.com',
                'tel' => '+256-700-123-456',
            ])
            ->assertOk()
            ->assertJsonPath('duplicates.0.id', $existing->id)
            ->assertJsonPath('duplicates.0.match_reasons', ['National ID', 'Email', 'Phone number']);
    }

    public function test_duplicate_check_matches_case_insensitive_name_and_district_and_ignores_incomplete_values(): void
    {
        $administrator = $this->userWithProfile('admin');
        $existing = Farmer::query()->create([
            'farmer_number' => 'FMR-2026-NAME01',
            'first_name' => '  Peter ',
            'last_name' => 'Kato',
            'tel' => '+256700000000',
            'email' => null,
            'district' => 'MASAKA',
            'national_id' => null,
        ]);

        $this->actingAs($administrator)
            ->postJson(route('farmer.duplicate-check'), [
                'first_name' => 'peter',
                'last_name' => 'KATO ',
                'district' => 'masaka',
                'email' => ' ',
                'tel' => '12-3',
                'national_id' => ' - ',
            ])
            ->assertOk()
            ->assertJsonPath('duplicates.0.id', $existing->id)
            ->assertJsonPath('duplicates.0.match_reasons', ['Name and district']);

        $this->actingAs($administrator)
            ->postJson(route('farmer.duplicate-check'), [
                'email' => ' ',
                'tel' => '12-3',
                'national_id' => ' - ',
            ])
            ->assertOk()
            ->assertExactJson(['duplicates' => []]);
    }

    public function test_possible_duplicate_warning_does_not_block_a_legitimate_new_farmer(): void
    {
        $administrator = $this->userWithProfile('admin');
        Farmer::query()->create([
            'farmer_number' => 'FMR-2026-PHONE1',
            'first_name' => 'Existing',
            'last_name' => 'Farmer',
            'tel' => '+256700123456',
            'email' => 'existing@example.com',
            'district' => 'Masaka',
            'national_id' => 'CM111111111AAA',
        ]);

        $this->actingAs($administrator)->postJson(route('farmer.duplicate-check'), [
            'tel' => '0700 123 456',
        ])->assertJsonCount(1, 'duplicates');

        $response = $this->actingAs($administrator)->post(route('farmer.store'), [
            ...$this->validFarmerData(),
            'first_name' => 'Different',
            'last_name' => 'Person',
            'tel' => '0700 123 456',
            'email' => 'different@example.com',
            'national_id' => 'CM222222222BBB',
        ]);

        $newFarmer = Farmer::query()->where('email', 'different@example.com')->firstOrFail();
        $response->assertRedirect(route('farmer.show', $newFarmer));
        $this->assertDatabaseCount('farmers', 2);
        $this->assertSame($administrator->id, $newFarmer->registration->admin_user_id);
    }

    public function test_existing_farmer_with_legacy_user_link_remains_accessible_when_creator_is_deleted(): void
    {
        $administrator = $this->userWithProfile('admin');
        $legacyStakeholder = User::factory()->create();
        $formerCreator = User::factory()->create(['role' => 'admin']);
        $farmer = Farmer::query()->create([
            ...$this->validFarmerData(),
            'farmer_number' => 'FMR-2026-LEGACY1',
            'user_id' => $legacyStakeholder->id,
        ]);

        $farmer->registration()->create(['admin_user_id' => $formerCreator->id]);

        $formerCreator->delete();

        $this->actingAs($administrator)->get(route('farmer.show', $farmer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Farmer/FarmerProfile')
                ->where('farmer.id', $farmer->id)
                ->where('farmer.user_id', $legacyStakeholder->id)
                ->where('farmer.registration.admin_user', null)
            );

        $this->assertDatabaseHas('farmers', [
            'id' => $farmer->id,
            'user_id' => $legacyStakeholder->id,
        ]);
        $this->assertDatabaseHas('farmer_registrations', [
            'farmer_id' => $farmer->id,
            'admin_user_id' => null,
        ]);
    }

    public function test_farmer_and_registration_audit_roll_back_together_when_audit_insert_fails(): void
    {
        try {
            (new FarmerService())->create($this->validFarmerData(), PHP_INT_MAX);
            $this->fail('Expected the invalid administrator foreign key to fail.');
        } catch (QueryException) {
            $this->assertDatabaseCount('farmers', 0);
            $this->assertDatabaseCount('farmer_registrations', 0);
        }
    }

    public function test_duplicate_registration_records_are_rejected(): void
    {
        $administrator = $this->userWithProfile('admin');
        $farmer = (new FarmerService())->create($this->validFarmerData(), $administrator->id);

        try {
            FarmerRegistration::query()->create([
                'farmer_id' => $farmer->id,
                'admin_user_id' => $administrator->id,
            ]);
            $this->fail('A second original registration record must violate the unique farmer constraint.');
        } catch (QueryException) {
            $this->assertDatabaseCount('farmer_registrations', 1);
        }
    }

    public function test_deleting_administrator_preserves_farmer_and_registration_record(): void
    {
        $administrator = $this->userWithProfile('admin');
        $farmer = (new FarmerService())->create($this->validFarmerData(), $administrator->id);

        $administrator->delete();

        $this->assertDatabaseHas('farmers', ['id' => $farmer->id]);
        $this->assertDatabaseHas('farmer_registrations', [
            'farmer_id' => $farmer->id,
            'admin_user_id' => null,
        ]);
    }

    public function test_duplicate_check_is_not_available_to_non_administrators(): void
    {
        $nonAdministrator = $this->userWithProfile('buyer');

        $this->actingAs($nonAdministrator)
            ->postJson(route('farmer.duplicate-check'), ['tel' => '+256700123456'])
            ->assertForbidden();
    }

    public function test_import_records_the_administrator_without_assigning_a_farmer_user(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $anotherUser = User::factory()->create(['role' => 'buyer']);

        $result = FarmerImportHelper::importRows([[
            'user_id' => $anotherUser->id,
            'first_name' => 'Miriam',
            'last_name' => 'Nabirye',
            'tel' => '+256700123456',
            'district' => 'Masaka',
        ]], $administrator->id);

        $farmer = Farmer::query()->firstOrFail();

        $this->assertSame(1, $result['imported']);
        $this->assertSame([], $result['errors']);
        $this->assertNull($farmer->user_id);
        $this->assertSame($administrator->id, $farmer->registration->admin_user_id);
    }

    private function validFarmerData(): array
    {
        return [
            'first_name' => 'Peter',
            'last_name' => 'Kato',
            'tel' => '+256700123456',
            'email' => 'peter.kato@example.com',
            'country' => 'Uganda',
            'district' => 'Masaka',
            'national_id' => 'CM123456789ABC',
        ];
    }

    private function userWithProfile(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }
}
