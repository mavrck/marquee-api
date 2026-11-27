<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\InterruptionSource;
use App\Models\Device;
use App\Models\Interruption;
use App\Models\Screen;
use App\Services\DeviceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spectator\Spectator;
use Tests\TestCase;

final class ScreenInterruptionsControllerTest extends TestCase
{
    use RefreshDatabase;

    private Screen $screen;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        Spectator::using('openapi.yaml');
        $this->screen = Screen::factory()->create();
        $this->token = app(DeviceService::class)->issueToken(Device::factory()->for($this->screen)->create());
    }

    public function test_active_interruptions_are_listed_soonest_to_expire_first(): void
    {
        $this->freezeSecond();
        $later = Interruption::factory()->for($this->screen->user)->create(['title' => 'Later', 'expires_at' => now()->addHours(2)]);
        $sooner = Interruption::factory()->onScreens($this->screen)->create([
            'title' => 'Sooner',
            'message' => "Caf\u{e9} closes at 3 \u{2014} sorry!",
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->withToken($this->token)->getJson('/api/v1/screen/interruptions')
            ->assertValidRequest()
            ->assertValidResponse(200)
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $sooner->sqid)
            ->assertJsonPath('data.0.type', 'interruptions')
            ->assertJsonPath('data.0.attributes.template', 'alert')
            ->assertJsonPath('data.0.attributes.template_version', 1)
            ->assertJsonPath('data.0.attributes.source', 'manual')
            ->assertJsonPath('data.0.attributes.duration_s', 20)
            ->assertJsonPath('data.0.attributes.repeat_every_s', 300)
            ->assertJsonPath('data.0.attributes.expires_at', now()->addMinutes(10)->getTimestamp())
            ->assertJsonPath('data.0.attributes.content.title', 'Sooner')
            ->assertJsonPath('data.0.attributes.content.message', 'Cafe closes at 3 - sorry!')
            ->assertJsonPath('data.0.attributes.content.level', 'danger')
            ->assertJsonPath('data.0.attributes.content.color', '#FF3B30')
            ->assertJsonPath('data.1.id', $later->sqid);
    }

    public function test_expired_future_and_other_screens_interruptions_are_left_out(): void
    {
        Interruption::factory()->for($this->screen->user)->create(['starts_at' => now()->subHours(2), 'expires_at' => now()->subMinute()]);
        Interruption::factory()->for($this->screen->user)->create(['starts_at' => now()->addMinute(), 'expires_at' => now()->addHour()]);
        Interruption::factory()->create(['title' => 'Someone else\'s']);
        Interruption::factory()->onScreens(Screen::factory()->for($this->screen->user)->create())->create(['title' => 'Another screen']);

        $this->withToken($this->token)->getJson('/api/v1/screen/interruptions')
            ->assertValidResponse(200)
            ->assertExactJson(['data' => [], 'links' => ['self' => '/api/v1/screen/interruptions']]);
    }

    public function test_a_screen_that_does_not_allow_interruptions_gets_none(): void
    {
        Interruption::factory()->for($this->screen->user)->create();
        $this->screen->update(['allow_interruptions' => false]);

        $this->withToken($this->token)->getJson('/api/v1/screen/interruptions')
            ->assertValidResponse(200)
            ->assertJsonCount(0, 'data');
    }

    public function test_a_device_without_the_alert_template_gets_none(): void
    {
        Interruption::factory()->for($this->screen->user)->create();

        $this->withToken($this->token)
            ->withHeader('X-Matrix-Templates', 'weather.today@1')
            ->getJson('/api/v1/screen/interruptions')
            ->assertValidResponse(200)
            ->assertJsonCount(0, 'data');

        $this->withToken($this->token)
            ->withHeader('X-Matrix-Templates', 'weather.today@1, alert@1')
            ->getJson('/api/v1/screen/interruptions')
            ->assertJsonCount(1, 'data');
    }

    public function test_an_unchanged_list_answers_304_and_a_new_interruption_changes_it(): void
    {
        $etag = $this->withToken($this->token)->getJson('/api/v1/screen/interruptions')->assertOk()->headers->get('ETag');

        $this->withToken($this->token)->withHeader('If-None-Match', $etag)->getJson('/api/v1/screen/interruptions')
            ->assertValidResponse(304);

        Interruption::factory()->for($this->screen->user)->create(['source' => InterruptionSource::Manual]);

        $this->withToken($this->token)->withHeader('If-None-Match', $etag)->getJson('/api/v1/screen/interruptions')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_a_token_is_required(): void
    {
        $this->getJson('/api/v1/screen/interruptions')->assertValidResponse(401);
    }
}
