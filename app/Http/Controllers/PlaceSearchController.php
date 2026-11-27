<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\PlaceSearchRequest;
use App\SlideData\Weather\OpenMeteoGeocoder;
use App\SlideData\Weather\PlaceSearchUnavailable;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Finds places for a weather slide's location. Called with Inertia's useHttp, so it
 * answers with JSON rather than a page.
 */
final class PlaceSearchController extends Controller
{
    public function __invoke(PlaceSearchRequest $request, OpenMeteoGeocoder $geocoder): JsonResponse
    {
        try {
            $places = $geocoder->search($request->validated('name'));
        } catch (PlaceSearchUnavailable $e) {
            throw ValidationException::withMessages(['name' => $e->getMessage()]);
        }

        return new JsonResponse(['places' => $places]);
    }
}
