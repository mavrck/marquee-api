<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Device;
use App\Models\Screen;
use App\Models\User;
use App\Services\DeviceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spectator\Spectator;
use Tests\TestCase;

final class ScreenControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Every request and response here must match the API contract (openapi/openapi.yaml).
        Spectator::using('openapi.yaml');
    }

    public function test_it_returns_the_screen_of_the_device_that_owns_the_token_as_a_json_api_document(): void
    {
        $screen = Screen::factory()->create([
            'name' => 'Office',
            'slug' => 'office',
            'timezone' => 'America/New_York',
        ]);
        $token = $this->tokenFor(Device::factory()->for($screen)->create());

        $this->withToken($token)->getJson('/api/v1/screen')
            ->assertValidRequest()
            ->assertValidResponse(200)
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonPath('data.type', 'screens')
            ->assertJsonPath('data.id', $screen->sqid)
            ->assertJsonPath('data.attributes.name', 'Office')
            ->assertJsonPath('data.attributes.slug', 'office')
            ->assertJsonPath('data.attributes.width_px', 256)
            ->assertJsonPath('data.attributes.height_px', 64)
            ->assertJsonPath('data.attributes.timezone', 'America/New_York')
            ->assertJsonPath('data.attributes.brightness', 70)
            ->assertJsonPath('data.attributes.clock_24h', false)
            ->assertJsonPath('data.links.self', url('/api/v1/screen'));
    }

    public function test_it_records_when_the_token_was_last_used(): void
    {
        $device = Device::factory()->create();
        $token = $this->tokenFor($device);

        $this->withToken($token)->getJson('/api/v1/screen')->assertOk();

        $this->assertNotNull($device->tokens()->first()?->last_used_at);
    }

    public function test_a_request_without_a_token_gets_a_json_api_401(): void
    {
        $this->getJson('/api/v1/screen')
            ->assertValidResponse(401)
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertExactJson([
                'errors' => [[
                    'status' => '401',
                    'title' => 'Unauthorized',
                    'detail' => 'Unauthenticated.',
                ]],
            ]);
    }

    public function test_a_request_without_an_accept_header_still_gets_json_not_a_redirect(): void
    {
        $this->get('/api/v1/screen')
            ->assertUnauthorized()
            ->assertJsonPath('errors.0.status', '401');
    }

    public function test_a_revoked_token_is_rejected(): void
    {
        $device = Device::factory()->create();
        $oldToken = $this->tokenFor($device);
        $this->tokenFor($device);

        $this->withToken($oldToken)->getJson('/api/v1/screen')->assertUnauthorized();
    }

    public function test_every_device_on_a_screen_gets_the_same_screen(): void
    {
        $screen = Screen::factory()->create();
        [$first, $second] = Device::factory()->for($screen)->count(2)->create()->all();

        foreach ([$first, $second] as $device) {
            $this->withToken($this->tokenFor($device))
                ->getJson('/api/v1/screen')
                ->assertOk()
                ->assertJsonPath('data.id', $screen->sqid);

            $this->app['auth']->forgetGuards();
        }
    }

    public function test_a_web_session_is_not_accepted_by_the_api(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/api/v1/screen')
            ->assertUnauthorized();
    }

    public function test_unknown_api_routes_get_a_json_api_404(): void
    {
        $this->getJson('/api/v1/nope')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonPath('errors.0.status', '404')
            ->assertJsonPath('errors.0.title', 'Not Found');
    }

    private function tokenFor(Device $device): string
    {
        return app(DeviceService::class)->issueToken($device);
    }
}
