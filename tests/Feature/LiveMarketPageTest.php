<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveMarketPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $response = $this->get(route('market.live'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_are_redirected_to_the_coffee_market(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['country' => 'Uganda']);

        $response = $this->actingAs($user)->get(route('market.live'));

        $response->assertRedirect(route('market.index'));
    }

    public function test_old_active_market_url_redirects_to_the_coffee_market(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['country' => 'Uganda']);

        $this->actingAs($user)->get(route('market.active'))
            ->assertRedirect(route('market.index'));
    }
}
