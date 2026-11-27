<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\JsonApiExceptionRenderer;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SupportedTemplates;
use App\Models\Device;
use App\Models\Interruption;
use App\Services\InterruptionService;
use App\Support\DisplayFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The screen's interruptions right now (none if it doesn't allow them). Devices poll this about every 30 seconds with
 * If-None-Match; it only changes when an interruption starts, changes or ends.
 * See docs/api.md#interruptions.
 */
final class ScreenInterruptionsController extends Controller
{
    public function __invoke(Request $request, InterruptionService $interruptions): JsonResponse
    {
        /** @var Device $device */
        $device = $request->user();
        $supported = SupportedTemplates::fromRequest($request);
        $self = route('api.v1.screen.interruptions', absolute: false);

        $data = $supported->supports(Interruption::TEMPLATE, Interruption::TEMPLATE_VERSION)
            ? $interruptions->activeForScreen($device->screen, now())->map(fn (Interruption $interruption): array => $this->resource($interruption))->all()
            : [];

        return new JsonResponse(
            ['data' => $data, 'links' => ['self' => $self]],
            200,
            ['Content-Type' => JsonApiExceptionRenderer::CONTENT_TYPE],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function resource(Interruption $interruption): array
    {
        return [
            'type' => 'interruptions',
            'id' => $interruption->sqid,
            'attributes' => [
                'template' => Interruption::TEMPLATE,
                'template_version' => Interruption::TEMPLATE_VERSION,
                'source' => $interruption->source->value,
                'duration_s' => $interruption->duration_s,
                'repeat_every_s' => $interruption->repeat_every_s,
                'starts_at' => $interruption->starts_at->getTimestamp(),
                'expires_at' => $interruption->expires_at->getTimestamp(),
                'content' => [
                    'title' => DisplayFormat::ascii($interruption->title, 32),
                    'message' => $interruption->message === null ? null : DisplayFormat::ascii($interruption->message, 200),
                    'level' => $interruption->level->value,
                    'color' => $interruption->level->color(),
                ],
            ],
        ];
    }
}
