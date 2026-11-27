<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\NewsSource;
use App\Models\User;
use App\Services\SlideService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class SlideServiceTest extends TestCase
{
    use RefreshDatabase;

    private const array CINCINNATI = ['name' => 'CINCINNATI', 'latitude' => 39.1015, 'longitude' => -84.5125];

    private SlideService $slides;

    protected function setUp(): void
    {
        parent::setUp();
        $this->slides = app(SlideService::class);
    }

    public function test_settings_not_given_take_the_template_defaults(): void
    {
        $slide = $this->slides->create(User::factory()->create(), 'Weather', 'weather.today', [
            'location' => self::CINCINNATI,
        ]);

        $this->assertSame('weather.today', $slide->template);
        $this->assertSame(1, $slide->template_version);
        $this->assertSame('imperial', $slide->settings['units']);
        $this->assertSame(4, $slide->settings['detail_cycle_s']);
        $this->assertSame('CINCINNATI', $slide->refresh()->settings['location']['name']);
    }

    public function test_a_list_setting_replaces_the_default_list_instead_of_merging(): void
    {
        $slide = $this->slides->create(User::factory()->create(), 'Weather', 'weather.today', [
            'location' => self::CINCINNATI,
            'details' => ['uv_index'],
        ]);

        $this->assertSame(['uv_index'], $slide->settings['details']);
    }

    public function test_nested_settings_merge_with_their_defaults(): void
    {
        $owner = User::factory()->create();
        $source = NewsSource::factory()->for($owner)->create();

        $slide = $this->slides->create($owner, 'News', 'news.headlines', [
            'news_source_ids' => [$source->id],
            'timing' => ['mode' => 'fixed'],
        ]);

        $this->assertSame('fixed', $slide->settings['timing']['mode']);
        $this->assertSame(15, $slide->settings['timing']['seconds']);
    }

    public function test_unknown_settings_are_dropped(): void
    {
        $slide = $this->slides->create(User::factory()->create(), 'Weather', 'weather.today', [
            'location' => self::CINCINNATI,
            'not_a_setting' => true,
        ]);

        $this->assertArrayNotHasKey('not_a_setting', $slide->settings);
    }

    public function test_invalid_settings_are_rejected(): void
    {
        try {
            $this->slides->create(User::factory()->create(), 'Weather', 'weather.today', [
                'location' => [...self::CINCINNATI, 'latitude' => 120],
                'accent_day' => 'orange',
            ]);
            $this->fail('Expected a validation exception.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('settings.location.latitude', $e->errors());
            $this->assertSame('The latitude field must be between -90 and 90.', $e->errors()['settings.location.latitude'][0]);
            $this->assertArrayHasKey('settings.accent_day', $e->errors());
        }
    }

    public function test_an_unknown_template_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->slides->create(User::factory()->create(), 'Nope', 'nope.nope');
    }

    public function test_news_slides_can_only_use_the_owners_news_sources(): void
    {
        $owner = User::factory()->create();
        $someoneElses = NewsSource::factory()->create();

        $this->expectException(ValidationException::class);

        $this->slides->create($owner, 'News', 'news.headlines', [
            'news_source_ids' => [$someoneElses->id],
        ]);
    }
}
