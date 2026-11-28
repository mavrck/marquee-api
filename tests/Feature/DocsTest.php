<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\DocsController;
use cebe\openapi\Reader;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class DocsTest extends TestCase
{
    public function test_the_api_reference_is_public(): void
    {
        $this->get('/docs')
            ->assertOk()
            ->assertSee('id="api-reference"', false)
            ->assertSee(route('docs.openapi'), false);
    }

    public function test_the_spec_is_served_as_yaml(): void
    {
        $this->get('/docs/openapi.yaml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/yaml; charset=utf-8');
    }

    public function test_the_postman_collection_downloads_when_built(): void
    {
        if (! is_file(base_path(DocsController::POSTMAN))) {
            $this->get('/docs/postman.json')->assertNotFound();
            $this->markTestSkipped('Run npm run docs:postman to build the collection.');
        }

        $response = $this->get('https://marquee.example/docs/postman.json')
            ->assertOk()
            ->assertDownload('marquee-api.postman_collection.json');

        $variables = collect(json_decode((string) $response->getContent(), true)['variable']);
        $this->assertSame('https://marquee.example/api', $variables->firstWhere('key', 'baseUrl')['value'], 'baseUrl points at the server it was downloaded from.');
    }

    public function test_scalars_telemetry_and_promotions_stay_off(): void
    {
        $config = (string) file_get_contents(resource_path('js/docs.ts'));

        foreach ([
            'telemetry: false',
            'withDefaultFonts: false',
            'mcp: { disabled: true }',
            'agent: { disabled: true }',
            "showDeveloperTools: 'never'",
            'hideClientButton: true',
            'forceDarkModeState: theme()',
            "matchMedia('(prefers-color-scheme: dark)')",
            'hideDarkModeToggle: true',
            'a[href*="scalar.com"] { display: none; }',
        ] as $setting) {
            $this->assertStringContainsString($setting, $config, "The docs page should keep {$setting}.");
        }
    }

    public function test_the_spec_is_valid_openapi_3_1(): void
    {
        $spec = Reader::readFromYamlFile(base_path(DocsController::SPEC));

        $this->assertSame('3.1.0', $spec->openapi);
        $this->assertTrue($spec->validate(), implode("\n", $spec->getErrors()));
    }

    public function test_every_device_api_route_is_in_the_spec(): void
    {
        $spec = Reader::readFromYamlFile(base_path(DocsController::SPEC));
        $documented = array_keys($spec->paths->getPaths());

        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route): bool => str_starts_with($route->uri(), 'api/'))
            ->map(fn (RoutingRoute $route): string => '/'.substr($route->uri(), strlen('api/')));

        $this->assertNotEmpty($routes);

        foreach ($routes as $path) {
            $this->assertContains($path, $documented, "{$path} isn't documented in openapi/openapi.yaml.");
        }
    }
}
