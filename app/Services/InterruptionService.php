<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InterruptionLevel;
use App\Enums\InterruptionSource;
use App\Models\Interruption;
use App\Models\Screen;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Interruptions: content that cuts into screens' playlists until it expires.
 */
final class InterruptionService
{
    /**
     * Send a message: shown from `starts_at` (now if null) until `expires_at`.
     *
     * @param  array{title: string, message: string|null, level: InterruptionLevel, duration_s: int, repeat_every_s: int, starts_at: CarbonInterface|null, expires_at: CarbonInterface, all_screens: bool}  $attributes
     * @param  Collection<int, Screen>  $screens  Used when not on all screens.
     *
     * @throws ValidationException when a screen is someone else's, or none is chosen.
     */
    public function create(User $owner, array $attributes, Collection $screens): Interruption
    {
        return DB::transaction(function () use ($owner, $attributes, $screens): Interruption {
            $interruption = $owner->interruptions()->make(['source' => InterruptionSource::Manual]);

            return $this->save($interruption, $attributes, $screens);
        });
    }

    /**
     * Change a message. Interruptions from weather or calendar sources update themselves.
     *
     * @param  array{title: string, message: string|null, level: InterruptionLevel, duration_s: int, repeat_every_s: int, starts_at: CarbonInterface|null, expires_at: CarbonInterface, all_screens: bool}  $attributes
     * @param  Collection<int, Screen>  $screens
     *
     * @throws ValidationException
     */
    public function update(Interruption $interruption, array $attributes, Collection $screens): Interruption
    {
        if ($interruption->source !== InterruptionSource::Manual) {
            throw ValidationException::withMessages(['title' => 'This interruption comes from a weather or calendar source and updates itself.']);
        }

        return DB::transaction(fn (): Interruption => $this->save($interruption, $attributes, $screens));
    }

    /**
     * Stop showing an interruption now. It's expired rather than deleted, so a source
     * that syncs (weather, calendar) doesn't bring it back.
     */
    public function clear(Interruption $interruption): void
    {
        if ($interruption->expires_at->isFuture()) {
            $interruption->update(['expires_at' => now()]);
        }
    }

    public function delete(Interruption $interruption): void
    {
        $interruption->delete();
    }

    /**
     * The interruptions a screen shows at `$now`, soonest to expire first. None when the
     * screen doesn't allow interruptions.
     *
     * @return Collection<int, Interruption>
     */
    public function activeForScreen(Screen $screen, CarbonInterface $now): Collection
    {
        if (! $screen->allow_interruptions) {
            return new Collection;
        }

        return Interruption::query()->forScreen($screen)->activeAt($now)->orderBy('expires_at')->orderBy('id')->get();
    }

    /**
     * @param  array{title: string, message: string|null, level: InterruptionLevel, duration_s: int, repeat_every_s: int, starts_at: CarbonInterface|null, expires_at: CarbonInterface, all_screens: bool}  $attributes
     * @param  Collection<int, Screen>  $screens
     *
     * @throws ValidationException
     */
    private function save(Interruption $interruption, array $attributes, Collection $screens): Interruption
    {
        if ($screens->contains(fn (Screen $screen): bool => $screen->user_id !== $interruption->user_id)) {
            throw ValidationException::withMessages(['screen_ids' => 'Choose from your own screens.']);
        }

        if (! $attributes['all_screens'] && $screens->isEmpty()) {
            throw ValidationException::withMessages(['screen_ids' => 'Choose at least one screen, or show it on all screens.']);
        }

        $startsAt = $attributes['starts_at'] ?? now();

        if ($attributes['expires_at']->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages(['expires_at' => 'It has to stop after it starts.']);
        }

        $interruption->fill([...$attributes, 'starts_at' => $startsAt])->save();
        $interruption->screens()->sync($attributes['all_screens'] ? [] : $screens->modelKeys());

        return $interruption;
    }
}
