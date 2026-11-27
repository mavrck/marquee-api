<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InterruptionLevel;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RestorableForThirtyDays;
use Database\Factories\CalendarSourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A calendar (an ICS link) whose events interrupt screens `lead_minutes` before they
 * start, until they start. `calendars:sync` reads it every five minutes.
 */
#[Fillable(['name', 'ics_url', 'timezone', 'lead_minutes', 'level', 'all_screens'])]
final class CalendarSource extends Model
{
    /** @use HasFactory<CalendarSourceFactory> */
    use HasFactory, HasPublicId, RestorableForThirtyDays;

    /**
     * Public ID prefix, as in "cal_k3j9mq".
     */
    protected string $sqidPrefix = 'cal';

    /**
     * Defaults matching the database's, so a new model has them before it's reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'lead_minutes' => 5,
        'level' => 'info',
        'all_screens' => true,
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The screens its events show on. Ignored when `all_screens` is on.
     *
     * @return BelongsToMany<Screen, $this>
     */
    public function screens(): BelongsToMany
    {
        return $this->belongsToMany(Screen::class);
    }

    /**
     * @return HasMany<Interruption, $this>
     */
    public function interruptions(): HasMany
    {
        return $this->hasMany(Interruption::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lead_minutes' => 'integer',
            'level' => InterruptionLevel::class,
            'all_screens' => 'boolean',
            'last_checked_at' => 'immutable_datetime',
        ];
    }
}
