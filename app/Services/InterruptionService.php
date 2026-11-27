<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InterruptionSource;
use App\Models\Interruption;
use App\Models\Screen;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Interruptions: content that cuts into a screen's playlist until it expires.
 */
final class InterruptionService
{
    /**
     * Send a message to a screen now.
     *
     * @param  array{title: string, message: string|null, color: string, duration_s: int, repeat_every_s: int, expires_in_minutes: int}  $attributes
     */
    public function sendMessage(Screen $screen, array $attributes): Interruption
    {
        return $screen->interruptions()->create([
            'source' => InterruptionSource::Manual,
            'title' => $attributes['title'],
            'message' => $attributes['message'],
            'color' => strtoupper($attributes['color']),
            'duration_s' => $attributes['duration_s'],
            'repeat_every_s' => $attributes['repeat_every_s'],
            'starts_at' => now(),
            'expires_at' => now()->addMinutes($attributes['expires_in_minutes']),
        ]);
    }

    /**
     * Stop showing an interruption now. It's expired rather than deleted, so a source
     * that syncs (weather, calendar) doesn't bring it back.
     */
    public function clear(Interruption $interruption): void
    {
        $interruption->update(['expires_at' => now()]);
    }

    /**
     * The screen's interruptions showing at `$now`, soonest to expire first.
     *
     * @return Collection<int, Interruption>
     */
    public function active(Screen $screen, CarbonInterface $now): Collection
    {
        return $screen->interruptions()->activeAt($now)->orderBy('expires_at')->orderBy('id')->get();
    }
}
