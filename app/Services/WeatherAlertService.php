<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InterruptionLevel;
use App\Enums\InterruptionSource;
use App\Enums\WeatherAlertLevel;
use App\Models\Interruption;
use App\Models\Screen;
use App\Models\User;
use App\Models\WeatherAlertSource;
use App\SlideData\Weather\LocationNotCovered;
use App\SlideData\Weather\NwsAlert;
use App\SlideData\Weather\NwsAlertsClient;
use App\SlideData\Weather\WeatherAlertsUnavailable;
use App\Support\DisplayFormat;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Weather alert sources, and keeping their interruptions in step with the National
 * Weather Service's active alerts. `weather:alerts` syncs every five minutes.
 */
final class WeatherAlertService
{
    /**
     * Seconds between showings, by NWS severity: the worse it is, the more often.
     */
    private const array REPEAT_EVERY_S = ['Extreme' => 120, 'Severe' => 300];

    private const int DEFAULT_REPEAT_EVERY_S = 900;

    private const int DURATION_S = 20;

    public function __construct(
        private readonly NwsAlertsClient $nws,
    ) {}

    /**
     * Add a source and check its alerts straight away.
     *
     * @param  array{name: string, location_name: string, latitude: float, longitude: float, alert_level: WeatherAlertLevel, all_screens: bool}  $attributes
     * @param  Collection<int, Screen>  $screens  Used when not on all screens.
     *
     * @throws ValidationException when the place is outside the US, or the screens are wrong.
     */
    public function create(User $owner, array $attributes, Collection $screens): WeatherAlertSource
    {
        return $this->save($owner->weatherAlertSources()->make(), $attributes, $screens);
    }

    /**
     * @param  array{name: string, location_name: string, latitude: float, longitude: float, alert_level: WeatherAlertLevel, all_screens: bool}  $attributes
     * @param  Collection<int, Screen>  $screens
     *
     * @throws ValidationException
     */
    public function update(WeatherAlertSource $source, array $attributes, Collection $screens): WeatherAlertSource
    {
        return $this->save($source, $attributes, $screens);
    }

    /**
     * Delete the source (it can be restored for 30 days) and the interruptions it made,
     * so its alerts stop at once.
     */
    public function delete(WeatherAlertSource $source): void
    {
        DB::transaction(function () use ($source): void {
            $source->interruptions()->delete();
            $source->delete();
        });
    }

    /**
     * Bring a deleted source back and check its alerts again. A failed check is recorded
     * on the source; the five-minute sync tries again.
     */
    public function restore(WeatherAlertSource $source): void
    {
        $source->restore();

        try {
            $this->sync($source);
        } catch (WeatherAlertsUnavailable) {
            // Recorded on the source by sync().
        }
    }

    /**
     * Check every source, one request per place.
     *
     * @return array{sources: int, failed: int}
     */
    public function syncAll(): array
    {
        $sources = WeatherAlertSource::query()->with('screens')->get();
        $failed = 0;

        foreach ($sources->groupBy(fn (WeatherAlertSource $source): string => "{$source->latitude},{$source->longitude}") as $group) {
            try {
                $alerts = $this->nws->active($group->first()->latitude, $group->first()->longitude);
            } catch (WeatherAlertsUnavailable $e) {
                // Keep what's showing; each alert still ends on its own.
                foreach ($group as $source) {
                    $source->forceFill(['last_checked_at' => now(), 'last_error' => mb_substr($e->getMessage(), 0, 500)])->save();
                }

                $failed += $group->count();

                continue;
            }

            foreach ($group as $source) {
                $this->apply($source, $alerts);
            }
        }

        return ['sources' => $sources->count(), 'failed' => $failed];
    }

    /**
     * Fetch and apply one source's alerts now.
     *
     * @throws WeatherAlertsUnavailable
     */
    public function sync(WeatherAlertSource $source): void
    {
        try {
            $this->apply($source, $this->nws->active($source->latitude, $source->longitude));
        } catch (WeatherAlertsUnavailable $e) {
            $source->forceFill(['last_checked_at' => now(), 'last_error' => mb_substr($e->getMessage(), 0, 500)])->save();

            throw $e;
        }
    }

    /**
     * Make the source's interruptions match the alerts at its level: add new ones,
     * update changed ones, and end the ones no longer active. One that already ended
     * or was cleared isn't brought back.
     *
     * @param  list<NwsAlert>  $alerts
     */
    public function apply(WeatherAlertSource $source, array $alerts): void
    {
        $alerts = array_values(array_filter(
            $alerts,
            fn (NwsAlert $alert): bool => in_array($alert->severity, $source->alert_level->nwsSeverities(), true),
        ));
        $now = now();

        DB::transaction(function () use ($source, $alerts, $now): void {
            /** @var Collection<string, Interruption> $existing */
            $existing = $source->interruptions()->get()->keyBy('external_id');
            $screenIds = $source->all_screens ? [] : $source->screens()->pluck('screens.id')->all();

            foreach ($alerts as $alert) {
                $interruption = $existing->get($this->externalId($source, $alert));

                if ($interruption !== null && $interruption->expires_at->lessThanOrEqualTo($now)) {
                    continue;
                }

                $interruption ??= $source->interruptions()->make([
                    'source' => InterruptionSource::Weather,
                    'external_id' => $this->externalId($source, $alert),
                ]);
                $interruption->user_id = $source->user_id;
                $interruption->fill([
                    'level' => $this->level($alert),
                    'all_screens' => $source->all_screens,
                    'title' => DisplayFormat::ascii($alert->event, 32),
                    'message' => $alert->headline === null ? null : DisplayFormat::ascii($alert->headline, 200),
                    'duration_s' => self::DURATION_S,
                    'repeat_every_s' => self::REPEAT_EVERY_S[$alert->severity] ?? self::DEFAULT_REPEAT_EVERY_S,
                    'starts_at' => $alert->startsAt,
                    'expires_at' => $alert->endsAt,
                ])->save();
                $interruption->screens()->sync($screenIds);
            }

            $source->interruptions()
                ->whereNotIn('external_id', array_map(fn (NwsAlert $alert): string => $this->externalId($source, $alert), $alerts))
                ->where('expires_at', '>', $now)
                ->update(['expires_at' => $now]);

            $source->forceFill(['last_checked_at' => $now, 'last_error' => null])->save();
        });
    }

    /**
     * Prefixed with the source, so two of a person's sources covering the same alert
     * each keep their own interruption.
     */
    private function externalId(WeatherAlertSource $source, NwsAlert $alert): string
    {
        return "{$source->sqid}:{$alert->id}";
    }

    private function level(NwsAlert $alert): InterruptionLevel
    {
        return match ($alert->severity) {
            'Extreme', 'Severe' => InterruptionLevel::Danger,
            'Moderate' => InterruptionLevel::Warning,
            default => InterruptionLevel::Info,
        };
    }

    /**
     * @param  array{name: string, location_name: string, latitude: float, longitude: float, alert_level: WeatherAlertLevel, all_screens: bool}  $attributes
     * @param  Collection<int, Screen>  $screens
     *
     * @throws ValidationException
     */
    private function save(WeatherAlertSource $source, array $attributes, Collection $screens): WeatherAlertSource
    {
        if ($screens->contains(fn (Screen $screen): bool => $screen->user_id !== $source->user_id)) {
            throw ValidationException::withMessages(['screen_ids' => 'Choose from your own screens.']);
        }

        if (! $attributes['all_screens'] && $screens->isEmpty()) {
            throw ValidationException::withMessages(['screen_ids' => 'Choose at least one screen, or show alerts on all screens.']);
        }

        // Check the place is covered before saving anything.
        try {
            $alerts = $this->nws->active($attributes['latitude'], $attributes['longitude']);
        } catch (LocationNotCovered $e) {
            throw ValidationException::withMessages(['latitude' => $e->getMessage()]);
        } catch (WeatherAlertsUnavailable $e) {
            $alerts = null;
            $error = $e->getMessage();
        }

        DB::transaction(function () use ($source, $attributes, $screens): void {
            $source->fill($attributes)->save();
            $source->screens()->sync($attributes['all_screens'] ? [] : $screens->modelKeys());
        });

        if ($alerts === null) {
            $source->forceFill(['last_checked_at' => now(), 'last_error' => mb_substr($error ?? '', 0, 500)])->save();
        } else {
            $this->apply($source->load('screens'), $alerts);
        }

        return $source;
    }
}
