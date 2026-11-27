<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CalendarSource;
use App\Models\NewsSource;
use App\Models\Playlist;
use App\Models\Screen;
use App\Models\Slide;
use App\Models\User;
use App\Models\WeatherAlertSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The user's soft-deleted screens, playlists, slides and sources: listed, restored or
 * deleted for good. See App\Models\Concerns\RestorableForThirtyDays.
 */
final class RecentlyDeletedService
{
    /**
     * URL type => [label, the User relation that holds them].
     */
    public const array TYPES = [
        'screens' => ['Screens', 'screens'],
        'playlists' => ['Playlists', 'playlists'],
        'slides' => ['Slides', 'slides'],
        'news-sources' => ['News Sources', 'newsSources'],
        'weather-alert-sources' => ['Weather alerts', 'weatherAlertSources'],
        'calendar-sources' => ['Calendars', 'calendarSources'],
    ];

    public function __construct(
        private readonly WeatherAlertService $weather,
        private readonly CalendarService $calendars,
    ) {}

    /**
     * Each type that has deleted items, newest deletion first.
     *
     * @return list<array{type: string, label: string, items: list<array{id: string, name: string, deleted_at: string, purge_at: string}>}>
     */
    public function list(User $owner): array
    {
        $groups = [];

        foreach (self::TYPES as $type => [$label]) {
            $items = $this->relation($owner, $type)->onlyTrashed()->latest('deleted_at')->get();

            if ($items->isNotEmpty()) {
                $groups[] = [
                    'type' => $type,
                    'label' => $label,
                    'items' => $items->map(fn (Model $model): array => [
                        'id' => $model->getAttribute('sqid'),
                        'name' => (string) $model->getAttribute('name'),
                        'deleted_at' => $model->getAttribute('deleted_at')->toIso8601String(),
                        'purge_at' => $model->getAttribute('deleted_at')->addDays(Screen::RESTORABLE_DAYS)->toIso8601String(),
                    ])->values()->all(),
                ];
            }
        }

        return $groups;
    }

    /**
     * One of the user's deleted items.
     *
     * @throws ModelNotFoundException when there's no such deleted item of theirs.
     */
    public function find(User $owner, string $type, string $id): Screen|Playlist|Slide|NewsSource|WeatherAlertSource|CalendarSource
    {
        /** @var Screen|Playlist|Slide|NewsSource|WeatherAlertSource|CalendarSource|null $model */
        $model = $this->relation($owner, $type)->onlyTrashed()->findBySqid($id);

        return $model ?? throw (new ModelNotFoundException)->setModel($type, [$id]);
    }

    /**
     * Bring it back. Weather and calendar sources also check their alerts or events again.
     */
    public function restore(Screen|Playlist|Slide|NewsSource|WeatherAlertSource|CalendarSource $model): void
    {
        match (true) {
            $model instanceof WeatherAlertSource => $this->weather->restore($model),
            $model instanceof CalendarSource => $this->calendars->restore($model),
            default => $model->restore(),
        };
    }

    /**
     * Delete it for good now instead of waiting for the 30 days to pass.
     */
    public function deleteForGood(Screen|Playlist|Slide|NewsSource|WeatherAlertSource|CalendarSource $model): void
    {
        $model->forceDelete();
    }

    /**
     * @return HasMany<Model, User>
     */
    private function relation(User $owner, string $type): HasMany
    {
        $relation = self::TYPES[$type][1] ?? throw new ModelNotFoundException("Unknown type [{$type}].");

        return $owner->{$relation}();
    }
}
