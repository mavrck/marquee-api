<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The public API reference. The spec (openapi/openapi.yaml) is the contract: Spectator
 * checks the API's tests against it, and the Postman collection is generated from it
 * (`npm run docs:postman`, also part of `npm run build`).
 */
final class DocsController extends Controller
{
    public const string SPEC = 'openapi/openapi.yaml';

    public const string POSTMAN = 'openapi/build/marquee-api.postman_collection.json';

    public function show(): View
    {
        return view('docs', ['hasPostman' => is_file(base_path(self::POSTMAN))]);
    }

    public function openapi(): BinaryFileResponse
    {
        return response()->file(base_path(self::SPEC), [
            'Content-Type' => 'application/yaml; charset=utf-8',
            'Content-Disposition' => 'inline; filename="marquee-api.openapi.yaml"',
        ]);
    }

    /**
     * The collection with its {{baseUrl}} pointing at this server's API, so it works
     * as downloaded wherever Marquee runs.
     */
    public function postman(Request $request): Response
    {
        abort_unless(is_file(base_path(self::POSTMAN)), 404, 'The Postman collection hasn\'t been built. Run npm run docs:postman.');

        $collection = json_decode((string) file_get_contents(base_path(self::POSTMAN)), true, flags: JSON_THROW_ON_ERROR);
        $collection['variable'] = [
            ...array_values(array_filter($collection['variable'] ?? [], fn (array $variable): bool => $variable['key'] !== 'baseUrl')),
            ['key' => 'baseUrl', 'value' => $request->getSchemeAndHttpHost().'/api', 'type' => 'string'],
        ];

        return response(json_encode($collection, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="marquee-api.postman_collection.json"',
        ]);
    }
}
