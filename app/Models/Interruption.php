<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InterruptionLevel;
use App\Enums\InterruptionSource;
use App\Models\Concerns\HasPublicId;
use Carbon\CarbonInterface;
use Database\Factories\InterruptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Content that skips the playlist queue: a device shows it as soon as it sees it, then
 * again every `repeat_every_s` seconds, until it expires. Devices poll
 * /api/v1/screen/interruptions for them. See docs/api.md#interruptions.
 *
 * It shows on all its owner's screens, or only the linked ones, and only on screens that
 * allow interruptions. Every interruption is drawn with the firmware's "alert" template.
 */
#[Fillable(['source', 'level', 'external_id', 'weather_alert_source_id', 'calendar_source_id', 'all_screens', 'title', 'message', 'duration_s', 'repeat_every_s', 'starts_at', 'expires_at'])]
final class Interruption extends Model
{
    /** @use HasFactory<InterruptionFactory> */
    use HasFactory, HasPublicId, MassPrunable;

    public const string TEMPLATE = 'alert';

    public const int TEMPLATE_VERSION = 1;

    /**
     * Public ID prefix, as in "int_k3j9mq".
     */
    protected string $sqidPrefix = 'int';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The screens it's limited to. Ignored when `all_screens` is on.
     *
     * @return BelongsToMany<Screen, $this>
     */
    public function screens(): BelongsToMany
    {
        return $this->belongsToMany(Screen::class);
    }

    /**
     * The weather alert source that made it, if any.
     *
     * @return BelongsTo<WeatherAlertSource, $this>
     */
    public function weatherAlertSource(): BelongsTo
    {
        return $this->belongsTo(WeatherAlertSource::class);
    }

    /**
     * The calendar source that made it, if any.
     *
     * @return BelongsTo<CalendarSource, $this>
     */
    public function calendarSource(): BelongsTo
    {
        return $this->belongsTo(CalendarSource::class);
    }

    /**
     * Expired a day ago or more: removed by `model:prune`.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('expires_at', '<', now()->subDay());
    }

    /**
     * Started and not yet expired at `$now`.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function activeAt(Builder $query, CarbonInterface $now): void
    {
        $query->where('starts_at', '<=', $now)->where('expires_at', '>', $now);
    }

    /**
     * Aimed at the screen: on all its owner's screens, or linked to it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forScreen(Builder $query, Screen $screen): void
    {
        $query->where('user_id', $screen->user_id)->where(fn (Builder $target) => $target
            ->where('all_screens', true)
            ->orWhereHas('screens', fn (Builder $screens) => $screens->whereKey($screen->id)));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => InterruptionSource::class,
            'level' => InterruptionLevel::class,
            'all_screens' => 'boolean',
            'duration_s' => 'integer',
            'repeat_every_s' => 'integer',
            'starts_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
        ];
    }
}
