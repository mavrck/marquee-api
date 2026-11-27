<?php

declare(strict_types=1);

namespace Tests\Feature\Slides;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class PlaceSearchControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_search_for_places(): void
    {
        $this->postJson('/weather/places', ['name' => 'Springfield'])->assertUnauthorized();
    }

    public function test_matching_places_come_back_with_their_coordinates(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response($this->fixture('weather/open-meteo-geocoding.json'))]);

        $this->actingAs(User::factory()->create())
            ->postJson('/weather/places', ['name' => 'Springfield'])
            ->assertOk()
            ->assertJsonCount(2, 'places')
            ->assertJsonPath('places.0', [
                'name' => 'Springfield',
                'region' => 'Missouri',
                'country' => 'United States',
                'latitude' => 37.2153,
                'longitude' => -93.2982,
                'timezone' => 'America/Chicago',
            ])
            ->assertJsonPath('places.1.region', 'Illinois');

        Http::assertSent(fn (Request $request): bool => $request['name'] === 'Springfield' && $request['count'] === 8);
    }

    public function test_no_matches_is_an_empty_list(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response(['generationtime_ms' => 0.1])]);

        $this->actingAs(User::factory()->create())
            ->postJson('/weather/places', ['name' => 'Nowhereville'])
            ->assertOk()
            ->assertExactJson(['places' => []]);
    }

    public function test_the_same_search_is_answered_from_the_cache(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response($this->fixture('weather/open-meteo-geocoding.json'))]);
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/weather/places', ['name' => 'Springfield'])->assertOk();
        $this->actingAs($user)->postJson('/weather/places', ['name' => ' springfield '])->assertOk()->assertJsonCount(2, 'places');

        Http::assertSentCount(1);
    }

    public function test_an_outage_is_a_validation_message(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response('Service unavailable', 503)]);

        $this->actingAs(User::factory()->create())
            ->postJson('/weather/places', ['name' => 'Springfield'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'Place search is unavailable right now']);
    }

    public function test_a_place_name_of_two_characters_or_more_is_required(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->postJson('/weather/places', ['name' => 'a'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        Http::assertNothingSent();
    }
}
