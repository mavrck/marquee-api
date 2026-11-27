<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Screen;
use App\Services\ScheduleService;
use App\Support\TimezonePosix;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/**
 * JSON:API resource object of type "screens".
 *
 * @mixin Screen
 */
final class ScreenResource extends JsonApiResource
{
    /**
     * @var list<string>
     */
    public $attributes = [
        'name',
        'slug',
        'width_px',
        'height_px',
        'timezone',
        'brightness',
        'clock_24h',
        'created_at',
        'updated_at',
    ];

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(Request $request): array
    {
        return [
            ...collect($this->attributes)->mapWithKeys(fn (string $name): array => [$name => $this->resource->{$name}])->all(),
            // What the panels should be set to now, after the screen's schedule.
            'brightness' => app(ScheduleService::class)->now($this->resource, now())->brightness,
            'timezone_posix' => app(TimezonePosix::class)->for($this->resource->timezone),
        ];
    }

    /**
     * The JSON:API id is the screen's public ID, such as "scr_k3j9mq".
     */
    public function toId(Request $request): string
    {
        return $this->resource->sqid;
    }

    /**
     * @return array<string, string>
     */
    public function toLinks(Request $request): array
    {
        return [
            'self' => route('api.v1.screen.show'),
        ];
    }
}
