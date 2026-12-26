<?php

namespace Tests\Feature;

use App\Models\Cooperative;
use App\Models\CooperativeMember;
use App\Models\Farm;
use App\Models\FarmCollection;
use App\Models\Farmer;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CooperativeMemberManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_farmer_membership_automatically_links_matching_platform_farmer_without_lookup_or_duplicate(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'Rwenzori Cooperative']);
        $farmer = Farmer::query()->create([
            'farmer_number' => 'FMR-2026-EXIST01', 'first_name' => 'Amina', 'middle_name' => 'Naki',
            'last_name' => 'Kato', 'tel' => '+256700000000', 'district' => 'Kasese',
            'national_id' => 'CM123456789ABE', 'gender' => 'female',
        ]);

        $this->actingAs($administrator)
            ->post(route('cooperative.members.store', $cooperative), $this->memberData())
            ->assertRedirect(route('cooperative.show', $cooperative));

        $this->assertDatabaseCount('farmers', 1);
        $this->assertDatabaseHas('cooperative_members', [
            'cooperative_id' => $cooperative->id,
            'farmer_id' => $farmer->id,
            'member_type' => 'farmer',
            'first_name' => 'Amina',
            'middle_name' => 'Naki',
            'last_name' => 'Kato',
            'membership_category' => 'Full member',
            'membership_status' => 'active',
            'notes' => 'Member registration note',
            'created_by_user_id' => $administrator->id,
        ]);
        $this->assertNull($farmer->fresh()->cooperative_id);
    }

    public function test_farmer_without_platform_match_can_be_registered_as_cooperative_only_member(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'Rwenzori Cooperative']);
        $data = $this->memberData();
        unset($data['middle_name']);
        $data['national_id'] = 'CM123456789ABF';

        $this->actingAs($administrator)
            ->post(route('cooperative.members.store', $cooperative), $data)
            ->assertRedirect(route('cooperative.show', $cooperative));

        $this->assertDatabaseCount('farmers', 0);
        $this->assertDatabaseHas('cooperative_members', [
            'cooperative_id' => $cooperative->id,
            'member_type' => 'farmer',
            'farmer_id' => null,
            'middle_name' => null,
        ]);
    }

    public function test_farmer_registered_directly_under_a_cooperative_is_included_in_general_membership(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'Rwenzori Cooperative']);

        $this->actingAs($administrator)->post(route('farmer.store'), [
            'cooperative_id' => $cooperative->id,
            'first_name' => 'Peter',
            'last_name' => 'Kato',
            'tel' => '+256700000031',
            'district' => 'Kasese',
            'national_id' => 'CM123456789ABK',
        ])->assertRedirect();

        $farmer = Farmer::query()->firstOrFail();
        $this->assertDatabaseHas('cooperative_members', [
            'cooperative_id' => $cooperative->id,
            'farmer_id' => $farmer->id,
            'member_type' => 'farmer',
            'first_name' => 'Peter',
            'last_name' => 'Kato',
        ]);
    }

    public function test_trader_can_be_registered_without_creating_a_farmer(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'Rwenzori Cooperative']);
        $data = $this->memberData([
            'member_type' => 'trader',
            'national_id' => null,
            'business_name' => 'Kasese Coffee Traders',
            'business_registration_number' => 'BRN-00125',
        ]);

        $this->actingAs($administrator)->post(route('cooperative.members.store', $cooperative), $data)
            ->assertRedirect(route('cooperative.show', $cooperative));

        $this->assertDatabaseCount('farmers', 0);
        $this->assertDatabaseHas('cooperative_members', [
            'cooperative_id' => $cooperative->id,
            'member_type' => 'trader',
            'business_name' => 'Kasese Coffee Traders',
            'business_registration_number' => 'BRN-00125',
            'farmer_id' => null,
        ]);
    }

    public function test_trader_can_be_registered_without_a_platform_farmer_or_identity_number(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'Rwenzori Cooperative']);
        $data = $this->memberData(['member_type' => 'trader', 'national_id' => null]);

        $this->actingAs($administrator)->post(route('cooperative.members.store', $cooperative), $data)
            ->assertRedirect(route('cooperative.show', $cooperative));

        $this->assertDatabaseHas('cooperative_members', [
            'cooperative_id' => $cooperative->id,
            'member_type' => 'trader',
            'national_id' => null,
            'business_registration_number' => null,
            'farmer_id' => null,
        ]);
        $this->assertDatabaseCount('farmers', 0);
    }

    public function test_other_member_is_stored_without_creating_a_farmer(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'Rwenzori Cooperative']);

        $this->actingAs($administrator)->post(route('cooperative.members.store', $cooperative), $this->memberData([
            'member_type' => 'other',
            'national_id' => null,
        ]))->assertRedirect(route('cooperative.show', $cooperative));

        $this->assertDatabaseCount('farmers', 0);
        $this->assertDatabaseHas('cooperative_members', [
            'cooperative_id' => $cooperative->id,
            'member_type' => 'other',
            'national_id' => null,
            'farmer_id' => null,
        ]);
    }

    public function test_normalized_identity_prevents_duplicate_membership_in_same_cooperative(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'Rwenzori Cooperative']);
        $this->actingAs($administrator)
            ->post(route('cooperative.members.store', $cooperative), $this->memberData())
            ->assertRedirect(route('cooperative.show', $cooperative));

        $duplicate = $this->memberData([
            'first_name' => 'AMINA',
            'middle_name' => 'Naki',
            'last_name' => 'Kato',
            'national_id' => 'cm-123456789-abe',
            'tel' => '+256 700 000 000',
        ]);

        $this->actingAs($administrator)
            ->post(route('cooperative.members.store', $cooperative), $duplicate)
            ->assertSessionHasErrors('national_id');

        $this->assertDatabaseCount('cooperative_members', 1);
    }

    public function test_same_identity_can_belong_to_different_cooperatives(): void
    {
        $administrator = $this->administrator();
        $first = Cooperative::query()->create(['name' => 'First Cooperative']);
        $second = Cooperative::query()->create(['name' => 'Second Cooperative']);
        $this->actingAs($administrator)->post(route('cooperative.members.store', $first), $this->memberData())
            ->assertRedirect(route('cooperative.show', $first));
        $this->actingAs($administrator)->post(route('cooperative.members.store', $second), $this->memberData())
            ->assertRedirect(route('cooperative.show', $second));

        $this->assertDatabaseCount('cooperative_members', 2);
    }

    public function test_member_type_is_required_and_limited_to_supported_values(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'Rwenzori Cooperative']);

        foreach ([null, 'exporter'] as $type) {
            $this->actingAs($administrator)
                ->post(route('cooperative.members.store', $cooperative), $this->memberData(['member_type' => $type]))
                ->assertSessionHasErrors('member_type');
        }

        $this->assertDatabaseCount('cooperative_members', 0);
    }

    public function test_national_id_is_required_to_register_a_new_member(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'Rwenzori Cooperative']);
        $data = $this->memberData();
        unset($data['national_id']);

        $this->actingAs($administrator)
            ->post(route('cooperative.members.store', $cooperative), $data)
            ->assertSessionHasErrors('national_id');

        $this->assertDatabaseCount('farmers', 0);
    }

    public function test_gender_is_required_to_register_a_new_member(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'Rwenzori Cooperative']);
        $data = $this->memberData();
        unset($data['gender']);

        $this->actingAs($administrator)
            ->post(route('cooperative.members.store', $cooperative), $data)
            ->assertSessionHasErrors('gender');

        $this->assertDatabaseCount('farmers', 0);
    }

    public function test_national_id_lookup_returns_existing_farmer_name_parts_for_modal_population(): void
    {
        $administrator = $this->administrator();
        $farmer = Farmer::query()->create([
            'farmer_number' => 'FMR-2026-COOP01',
            'first_name' => 'Amina',
            'middle_name' => 'Naki',
            'last_name' => 'Kato',
            'tel' => '+256700000001',
            'district' => 'Kasese',
            'national_id' => 'CM123456789ABC',
        ]);

        $this->actingAs($administrator)
            ->postJson(route('farmer.duplicate-check'), ['national_id' => $farmer->national_id])
            ->assertOk()
            ->assertJsonPath('duplicates.0.first_name', 'Amina')
            ->assertJsonPath('duplicates.0.middle_name', 'Naki')
            ->assertJsonPath('duplicates.0.last_name', 'Kato')
            ->assertJsonMissingPath('duplicates.0.email');
    }

    public function test_existing_unassigned_farmer_can_be_attached_without_changing_their_name(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'Rwenzori Cooperative']);
        $farmer = Farmer::query()->create([
            'farmer_number' => 'FMR-2026-COOP02',
            'first_name' => 'Amina',
            'middle_name' => 'Naki',
            'last_name' => 'Kato',
            'tel' => '+256700000002',
            'district' => 'Kasese',
            'national_id' => 'CM123456789ABD',
        ]);

        $this->actingAs($administrator)
            ->post(route('cooperative.members.attach', [$cooperative, $farmer]), [
                'cooperative_joined_at' => '2026-10-01',
                'membership_category' => 'Full member',
                'membership_status' => 'pending',
            ])
            ->assertRedirect(route('cooperative.show', $cooperative));

        $farmer->refresh();
        $this->assertSame('Amina', $farmer->first_name);
        $this->assertSame('Naki', $farmer->middle_name);
        $this->assertSame('Kato', $farmer->last_name);
        $this->assertNull($farmer->cooperative_id);
        $this->assertDatabaseHas('cooperative_members', [
            'cooperative_id' => $cooperative->id,
            'farmer_id' => $farmer->id,
            'member_type' => 'farmer',
            'membership_status' => 'pending',
        ]);
    }

    public function test_same_platform_farmer_can_be_a_member_of_multiple_cooperatives(): void
    {
        $administrator = $this->administrator();
        $firstCooperative = Cooperative::query()->create(['name' => 'First Cooperative']);
        $otherCooperative = Cooperative::query()->create(['name' => 'Other Cooperative']);
        $farmer = Farmer::query()->create([
            'cooperative_id' => $firstCooperative->id,
            'farmer_number' => 'FMR-2026-COOP03',
            'first_name' => 'Amina',
            'last_name' => 'Kato',
            'tel' => '+256700000003',
            'district' => 'Kasese',
        ]);

        $this->actingAs($administrator)
            ->post(route('cooperative.members.attach', [$otherCooperative, $farmer]), [
                'cooperative_joined_at' => '2026-10-01',
                'membership_category' => 'Full member',
                'membership_status' => 'active',
            ])
            ->assertRedirect(route('cooperative.show', $otherCooperative));

        $this->assertSame($firstCooperative->id, $farmer->fresh()->cooperative_id);
        $this->assertDatabaseHas('cooperative_members', ['cooperative_id' => $otherCooperative->id, 'farmer_id' => $farmer->id]);
    }

    public function test_cooperative_profile_receives_member_name_parts_from_existing_records(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'Rwenzori Cooperative']);
        $farmer = Farmer::query()->create([
            'farmer_number' => 'FMR-2026-COOP04',
            'first_name' => 'Amina',
            'middle_name' => 'Naki',
            'last_name' => 'Kato',
            'tel' => '+256700000004',
            'district' => 'Kasese',
        ]);
        $this->createFarmerMember($cooperative, $farmer);

        $this->actingAs($administrator)
            ->get(route('cooperative.show', $cooperative))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cooperative/CooperativeProfile')
                ->where('members.0.first_name', 'Amina')
                ->where('members.0.middle_name', 'Naki')
                ->where('members.0.last_name', 'Kato'));
    }

    public function test_cooperative_profile_statistics_use_only_linked_database_records(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'Rwenzori Cooperative']);
        $otherCooperative = Cooperative::query()->create(['name' => 'Other Cooperative']);
        $member = Farmer::query()->create([
            'farmer_number' => 'FMR-2026-STATS01',
            'first_name' => 'Amina',
            'last_name' => 'Kato',
            'tel' => '+256700000011',
            'district' => 'Kasese',
            'national_id' => 'CM123456789ABE',
        ]);
        $otherMember = Farmer::query()->create([
            'farmer_number' => 'FMR-2026-STATS02',
            'first_name' => 'John',
            'last_name' => 'Mugisha',
            'tel' => '+256700000012',
            'district' => 'Kasese',
            'national_id' => 'CM123456789ABG',
        ]);
        $this->createFarmerMember($cooperative, $member);
        $this->createFarmerMember($otherCooperative, $otherMember);
        $farm = Farm::query()->create(['farmer_id' => $member->id, 'name' => 'Member Farm']);
        $otherFarm = Farm::query()->create(['farmer_id' => $otherMember->id, 'name' => 'Other Farm']);

        FarmCollection::query()->create([
            'farm_id' => $farm->id,
            'collection_date' => '2026-10-01',
            'coffee_type' => 'Arabica',
            'quantity' => 125,
            'unit' => 'kg',
        ]);
        FarmCollection::query()->create([
            'farm_id' => $farm->id,
            'collection_date' => '2026-10-02',
            'coffee_type' => 'Arabica',
            'quantity' => 25.5,
            'unit' => 'kg',
        ]);
        FarmCollection::query()->create([
            'farm_id' => $otherFarm->id,
            'collection_date' => '2026-10-03',
            'coffee_type' => 'Robusta',
            'quantity' => 900,
            'unit' => 'kg',
        ]);

        $this->actingAs($administrator)
            ->get(route('cooperative.show', $cooperative))
            ->assertInertia(fn (Assert $page) => $page
                ->where('profileStats.members_count', 1)
                ->where('profileStats.farms_count', 1)
                ->where('profileStats.collections_count', 2)
                ->where('profileStats.member_types.farmer', 1)
                ->where('profileStats.member_types.trader', 0)
                ->where('profileStats.collection_volumes.0.unit', 'kg')
                ->where('profileStats.collection_volumes.0.total_quantity', 150.5)
                ->has('members', 1)
                ->where('members.0.farmer_number', 'FMR-2026-STATS01'));
    }

    public function test_cooperative_profile_does_not_invent_members_when_database_relationship_is_empty(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'New Cooperative']);

        $this->actingAs($administrator)
            ->get(route('cooperative.show', $cooperative))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cooperative/CooperativeProfile')
                ->has('members', 0)
                ->where('profileStats.members_count', 0));
    }

    public function test_member_directory_inertia_data_includes_member_types_and_summary_counts(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'Mixed Membership Cooperative']);
        $trader = CooperativeMember::query()->create([
            'cooperative_id' => $cooperative->id,
            'member_number' => 'COOPM-TRADER-001',
            'member_type' => 'trader',
            'business_name' => 'Kasese Traders',
            'first_name' => 'John',
            'last_name' => 'Kato',
            'telephone' => '+256700000020',
            'membership_status' => 'active',
        ]);
        CooperativeMember::query()->create([
            'cooperative_id' => $cooperative->id,
            'member_number' => 'COOPM-OTHER-001',
            'member_type' => 'other',
            'first_name' => 'Grace',
            'last_name' => 'Mugisha',
            'telephone' => '+256700000021',
            'membership_status' => 'pending',
        ]);

        $this->actingAs($administrator)
            ->get(route('cooperative.show', $cooperative))
            ->assertInertia(fn (Assert $page) => $page
                ->has('members', 2)
                ->where('profileStats.members_count', 2)
                ->where('profileStats.member_types.trader', 1)
                ->where('profileStats.member_types.other', 1)
                ->where('members.0.member_type', 'other')
                ->where('members.1.member_type', $trader->member_type)
                ->where('members.1.business_name', 'Kasese Traders'));
    }

    public function test_cooperative_listing_counts_all_member_types_not_only_farmers(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create(['name' => 'Mixed Membership Cooperative']);

        foreach (['farmer', 'trader', 'other'] as $index => $type) {
            CooperativeMember::query()->create([
                'cooperative_id' => $cooperative->id,
                'member_number' => 'COOPM-LIST-'.($index + 1),
                'member_type' => $type,
                'first_name' => 'Member',
                'last_name' => (string) ($index + 1),
                'membership_status' => 'active',
            ]);
        }

        $this->actingAs($administrator)
            ->get(route('cooperative.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('cooperatives.0.members_count', 3)
                ->where('cooperatives.0.farmers_count', 3));
    }

    public function test_administrator_can_update_cooperative_profile_information(): void
    {
        $administrator = $this->administrator();
        $cooperative = Cooperative::query()->create([
            'name' => 'Rwenzori Cooperative',
            'registration_number' => 'REG-OLD-01',
            'contact_person' => 'Amina Kato',
        ]);

        $this->actingAs($administrator)
            ->patch(route('cooperative.update', $cooperative), [
                'name' => 'Rwenzori Coffee Cooperative',
                'registration_number' => 'REG-NEW-01',
                'contact_person' => 'Grace Biira',
                'telephone' => '+256700000100',
                'email' => 'office@example.test',
                'district' => 'Kasese',
                'sub_county' => 'Kyarumba',
                'address' => 'Kyarumba Trading Centre',
                'logo' => '',
                'status' => 'active',
                'notes' => 'Updated cooperative profile',
            ])
            ->assertRedirect(route('cooperative.show', $cooperative));

        $this->assertDatabaseHas('cooperatives', [
            'id' => $cooperative->id,
            'name' => 'Rwenzori Coffee Cooperative',
            'registration_number' => 'REG-NEW-01',
            'contact_person' => 'Grace Biira',
            'telephone' => '+256700000100',
            'notes' => 'Updated cooperative profile',
        ]);
    }

    public function test_non_administrator_cannot_update_cooperative_profile(): void
    {
        $cooperative = Cooperative::query()->create(['name' => 'Rwenzori Cooperative']);
        $user = User::factory()->create();
        UserProfile::query()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->patch(route('cooperative.update', $cooperative), [
                'name' => 'Unauthorized Edit',
                'status' => 'active',
            ])
            ->assertForbidden();

        $this->assertSame('Rwenzori Cooperative', $cooperative->fresh()->name);
    }


    private function administrator(): User
    {
        $user = User::factory()->create(['role' => 'admin']);
        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }

    private function memberData(array $overrides = []): array
    {
        return array_replace([
            'member_type' => 'farmer',
            'business_name' => null,
            'business_registration_number' => null,
            'first_name' => 'Amina',
            'middle_name' => 'Naki',
            'last_name' => 'Kato',
            'national_id' => 'CM123456789ABE',
            'tel' => '+256700000000',
            'email' => 'amina@example.com',
            'gender' => 'female',
            'district' => 'Kasese',
            'subcounty' => 'Kyarumba',
            'parish' => 'Kyarumba',
            'village' => 'Kyarumba Central',
            'cooperative_joined_at' => '2026-10-01',
            'membership_category' => 'Full member',
            'membership_status' => 'active',
            'membership_notes' => 'Member registration note',
        ], $overrides);
    }

    private function createFarmerMember(Cooperative $cooperative, Farmer $farmer): CooperativeMember
    {
        return CooperativeMember::query()->create([
            'cooperative_id' => $cooperative->id,
            'farmer_id' => $farmer->id,
            'member_number' => 'COOPM-'.str_pad((string) $farmer->id, 8, '0', STR_PAD_LEFT),
            'member_type' => 'farmer',
            'first_name' => $farmer->first_name,
            'middle_name' => $farmer->middle_name,
            'last_name' => $farmer->last_name,
            'gender' => $farmer->gender,
            'national_id' => $farmer->national_id,
            'telephone' => $farmer->tel,
            'district' => $farmer->district,
            'membership_status' => 'active',
        ]);
    }
}
