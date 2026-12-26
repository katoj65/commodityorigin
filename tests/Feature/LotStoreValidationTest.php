<?php

namespace Tests\Feature;

use App\Models\AcidityMetadata;
use App\Models\AftertasteMetadata;
use App\Models\AromaMetadata;
use App\Models\BodyMetadata;
use App\Models\CoffeeGrade;
use App\Models\Country;
use App\Models\CropVarietyMetadata;
use App\Models\FlavorMetadata;
use App\Models\ProcessingMetadata;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LotStoreValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_new_lot_forms_provenance_fields_are_required(): void
    {
        $user = $this->userWithProfile();

        $response = $this->actingAs($user)->post(route('lot.store'), [
            'process' => $this->processingMethod(),
            'grade' => $this->coffeeGrade(),
            'quantity_bags' => 10,
            'bag_weight_kg' => 60,
        ]);

        $response->assertSessionHasErrors([
            'variety', 'origin', 'region', 'year_of_harvest', 'moisture', 'screen',
        ]);
        $this->assertDatabaseCount('lots', 0);
    }

    public function test_variety_must_be_an_active_crop_variety(): void
    {
        $user = $this->userWithProfile();

        $response = $this->actingAs($user)->post(route('lot.store'), $this->validPayload([
            'variety' => 'Not A Real Variety',
        ]));

        $response->assertSessionHasErrors(['variety']);
        $this->assertDatabaseCount('lots', 0);
    }

    public function test_origin_must_be_a_coffee_producing_country(): void
    {
        $user = $this->userWithProfile();

        Country::query()->create([
            'name' => 'Iceland',
            'iso2' => 'IS',
            'iso3' => 'ISL',
            'is_coffee_producer' => false,
        ]);

        $response = $this->actingAs($user)->post(route('lot.store'), $this->validPayload([
            'origin' => 'Iceland',
        ]));

        $response->assertSessionHasErrors(['origin']);
        $this->assertDatabaseCount('lots', 0);
    }

    public function test_a_lot_is_created_when_every_provenance_field_is_valid(): void
    {
        $user = $this->userWithProfile();

        $this->actingAs($user)->post(route('lot.store'), $this->validPayload(['altitude' => 1900]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lots', [
            'variety' => 'Arabica',
            'origin' => 'Ethiopia',
            'region' => 'Sidama',
            'altitude' => 1900,
            'year_of_harvest' => 2026,
            'screen' => '16/18',
        ]);
    }

    public function test_altitude_is_optional_and_persists_when_given(): void
    {
        $user = $this->userWithProfile();

        $this->actingAs($user)->post(route('lot.store'), $this->validPayload())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lots', ['altitude' => null]);
    }

    public function test_cupping_attributes_are_optional_and_persist_when_given(): void
    {
        $user = $this->userWithProfile();

        $this->actingAs($user)->post(route('lot.store'), $this->validPayload([
            'balance' => 8.0,
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lots', [
            'balance' => 8.0,
        ]);
    }

    public function test_cupping_attributes_must_be_within_the_zero_to_ten_scale(): void
    {
        $user = $this->userWithProfile();

        $response = $this->actingAs($user)->post(route('lot.store'), $this->validPayload(['balance' => 10.5]));

        $response->assertSessionHasErrors(['balance']);
        $this->assertDatabaseCount('lots', 0);
    }

    public function test_flavor_is_optional_and_persists_as_a_flavor_metadata_slug(): void
    {
        $user = $this->userWithProfile();
        $slug = $this->flavorSlug();

        $response = $this->actingAs($user)->post(route('lot.store'), $this->validPayload(['flavor' => $slug]));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lots', ['flavor' => $slug]);
    }

    public function test_flavor_must_reference_real_flavor_metadata(): void
    {
        $user = $this->userWithProfile();

        $response = $this->actingAs($user)->post(route('lot.store'), $this->validPayload(['flavor' => 'not-a-real-flavor']));

        $response->assertSessionHasErrors(['flavor']);
        $this->assertDatabaseCount('lots', 0);
    }

    public function test_body_acidity_aftertaste_and_aroma_are_optional_and_persist_as_metadata_slugs(): void
    {
        $user = $this->userWithProfile();
        $body = $this->bodySlug();
        $acidity = $this->aciditySlug();
        $aftertaste = $this->aftertasteSlug();
        $aroma = $this->aromaSlug();

        $response = $this->actingAs($user)->post(route('lot.store'), $this->validPayload([
            'body' => $body,
            'acidity' => $acidity,
            'aftertaste' => $aftertaste,
            'aroma' => $aroma,
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lots', ['body' => $body, 'acidity' => $acidity, 'aftertaste' => $aftertaste, 'aroma' => $aroma]);
    }

    public function test_body_acidity_aftertaste_and_aroma_must_reference_real_metadata(): void
    {
        $user = $this->userWithProfile();
        $payload = $this->validPayload();

        $this->actingAs($user)->post(route('lot.store'), [...$payload, 'body' => 'not-a-real-body'])
            ->assertSessionHasErrors(['body']);
        $this->actingAs($user)->post(route('lot.store'), [...$payload, 'acidity' => 'not-a-real-acidity'])
            ->assertSessionHasErrors(['acidity']);
        $this->actingAs($user)->post(route('lot.store'), [...$payload, 'aftertaste' => 'not-a-real-aftertaste'])
            ->assertSessionHasErrors(['aftertaste']);
        $this->actingAs($user)->post(route('lot.store'), [...$payload, 'aroma' => 'not-a-real-aroma'])
            ->assertSessionHasErrors(['aroma']);
        $this->assertDatabaseCount('lots', 0);
    }

    public function test_flavor_notes_are_optional_and_persist_when_given(): void
    {
        $user = $this->userWithProfile();
        $chocolate = FlavorMetadata::query()->create(['slug' => 'chocolate', 'name' => 'Chocolate', 'sort_order' => 1, 'is_active' => true]);
        $citrus = FlavorMetadata::query()->create(['slug' => 'citrus', 'name' => 'Citrus', 'sort_order' => 2, 'is_active' => true]);

        $response = $this->actingAs($user)->post(route('lot.store'), $this->validPayload([
            'flavor_ids' => [$chocolate->id, $citrus->id],
        ]));

        $response->assertSessionHasNoErrors();

        $lot = \App\Models\Lot::query()->firstOrFail();
        $this->assertSame([$chocolate->id, $citrus->id], $lot->flavors()->pluck('flavor_metadata.id')->sort()->values()->all());
    }

    public function test_flavor_ids_must_reference_real_flavor_metadata(): void
    {
        $user = $this->userWithProfile();

        $response = $this->actingAs($user)->post(route('lot.store'), $this->validPayload([
            'flavor_ids' => [999999],
        ]));

        $response->assertSessionHasErrors(['flavor_ids.0']);
        $this->assertDatabaseCount('lots', 0);
    }

    public function test_currency_defaults_to_the_column_default_when_omitted(): void
    {
        $user = $this->userWithProfile();

        $this->actingAs($user)->post(route('lot.store'), $this->validPayload())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lots', ['currency' => 'USD']);
    }

    public function test_currency_persists_when_given(): void
    {
        $user = $this->userWithProfile();

        $this->actingAs($user)->post(route('lot.store'), $this->validPayload(['currency' => 'KES']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lots', ['currency' => 'KES']);
    }

    public function test_currency_must_be_a_3_letter_code(): void
    {
        $user = $this->userWithProfile();

        $this->actingAs($user)->post(route('lot.store'), $this->validPayload(['currency' => 'US']))
            ->assertSessionHasErrors(['currency']);
    }

    /**
     * A full, valid lot.store payload, seeding whatever metadata it needs.
     * Individual fields can be overridden to trigger a specific failure.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'process' => $this->processingMethod(),
            'grade' => $this->coffeeGrade(),
            'variety' => $this->variety(),
            'origin' => $this->originCountry(),
            'region' => 'Sidama',
            'year_of_harvest' => 2026,
            'moisture' => 11.5,
            'screen' => '16/18',
            'quantity_bags' => 10,
            'bag_weight_kg' => 60,
            ...$overrides,
        ];
    }

    private function userWithProfile(): User
    {
        $user = User::factory()->create();
        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }

    /**
     * Seed an active processing method and return its name.
     */
    private function processingMethod(): string
    {
        ProcessingMetadata::query()->create([
            'slug' => 'washed',
            'name' => 'Washed',
            'is_active' => true,
        ]);

        return 'Washed';
    }

    /**
     * Seed an active coffee grade and return its name.
     */
    private function coffeeGrade(): string
    {
        CoffeeGrade::query()->create([
            'slug' => 'a1',
            'name' => 'A1',
            'is_active' => true,
        ]);

        return 'A1';
    }

    /**
     * Seed an active crop variety and return its name.
     */
    private function variety(): string
    {
        CropVarietyMetadata::query()->create([
            'slug' => 'arabica',
            'name' => 'Arabica',
            'is_active' => true,
        ]);

        return 'Arabica';
    }

    /**
     * Seed an active flavor and return its slug.
     */
    private function flavorSlug(): string
    {
        FlavorMetadata::query()->create(['slug' => 'chocolate', 'name' => 'Chocolate', 'sort_order' => 1, 'is_active' => true]);

        return 'chocolate';
    }

    /**
     * Seed an active body option and return its slug.
     */
    private function bodySlug(): string
    {
        BodyMetadata::query()->create(['slug' => 'medium', 'name' => 'Medium', 'sort_order' => 1, 'is_active' => true]);

        return 'medium';
    }

    /**
     * Seed an active acidity option and return its slug.
     */
    private function aciditySlug(): string
    {
        AcidityMetadata::query()->create(['slug' => 'citrus', 'name' => 'Citrus', 'sort_order' => 1, 'is_active' => true]);

        return 'citrus';
    }

    /**
     * Seed an active aftertaste option and return its slug.
     */
    private function aftertasteSlug(): string
    {
        AftertasteMetadata::query()->create(['slug' => 'clean', 'name' => 'Clean', 'sort_order' => 1, 'is_active' => true]);

        return 'clean';
    }

    /**
     * Seed an active aroma option and return its slug.
     */
    private function aromaSlug(): string
    {
        AromaMetadata::query()->create(['slug' => 'floral', 'name' => 'Floral', 'sort_order' => 1, 'is_active' => true]);

        return 'floral';
    }

    /**
     * Seed a coffee-producing country and return its name.
     */
    private function originCountry(): string
    {
        Country::query()->create([
            'name' => 'Ethiopia',
            'iso2' => 'ET',
            'iso3' => 'ETH',
            'is_coffee_producer' => true,
        ]);

        return 'Ethiopia';
    }
}
