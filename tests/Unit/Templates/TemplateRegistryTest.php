<?php

declare(strict_types=1);

namespace Tests\Unit\Templates;

use App\Models\User;
use App\SlideData\SlideDataProvider;
use App\Templates\TemplateRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Tests\TestCase;

final class TemplateRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_three_starting_templates_are_registered(): void
    {
        $this->assertSame(
            ['weather.today', 'weather.forecast', 'news.headlines'],
            array_keys(app(TemplateRegistry::class)->all()),
        );
    }

    public function test_an_unknown_template_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(TemplateRegistry::class)->get('nope.nope');
    }

    public function test_every_template_supports_the_256_by_64_prototype_screen(): void
    {
        foreach (app(TemplateRegistry::class)->all() as $template) {
            $this->assertTrue($template->supportsSize(256, 64), $template->key());
            $this->assertFalse($template->supportsSize(128, 128), $template->key());
        }
    }

    public function test_every_template_describes_itself_and_summarizes_its_defaults(): void
    {
        foreach (app(TemplateRegistry::class)->all() as $template) {
            $this->assertNotSame('', $template->description(), $template->key());
            $this->assertNotSame('', $template->summary($template->presentSettings($template->defaults())), $template->key());
        }
    }

    public function test_every_template_has_a_data_provider(): void
    {
        foreach (app(TemplateRegistry::class)->all() as $template) {
            $this->assertInstanceOf(SlideDataProvider::class, app($template->dataProvider()), $template->key());
        }
    }

    public function test_device_settings_are_all_known_settings(): void
    {
        foreach (app(TemplateRegistry::class)->all() as $template) {
            $missing = array_diff($template->deviceSettings(), array_keys($template->defaults()));

            $this->assertSame([], $missing, $template->key());
        }
    }

    public function test_defaults_satisfy_the_rules_except_for_choices_the_user_must_make(): void
    {
        $owner = User::factory()->create();
        $mustChoose = ['location', 'location.name', 'location.latitude', 'location.longitude', 'news_source_ids'];

        foreach (app(TemplateRegistry::class)->all() as $template) {
            $errors = Validator::make($template->defaults(), $template->rules($owner))->errors()->keys();

            $this->assertSame([], array_values(array_diff($errors, $mustChoose)), $template->key());
        }
    }
}
