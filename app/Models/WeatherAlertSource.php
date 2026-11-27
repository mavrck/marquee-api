<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\WeatherAlertLevel;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RestorableForThirtyDays;
use Database\Factories\WeatherAlertSourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A place whose US National Weather Service alerts become interruptions, on all its
 * owner's screens or only some. `weather:alerts` checks every five minutes.
 */
#[Fillable(['name', 'location_name', 'latitude', 'longitude', 'alert_level', 'all_screens'])]
final class WeatherAlertSource extends Model
{
    /** @use HasFactory<WeatherAlertSourceFactory> */
    use HasFactory, HasPublicId, RestorableForThirtyDays;

    /**
     * Public ID prefix, as in "wxa_k3j9mq".
     */
    protected string $sqidPrefix = 'wxa';

    /**
     * Defaults matching the database's, so a new model has them before it's reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'alert_level' => 'severe',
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
     * The screens its alerts show on. Ignored when `all_screens` is on.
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
            'latitude' => 'float',
            'longitude' => 'float',
            'alert_level' => WeatherAlertLevel::class,
            'all_screens' => 'boolean',
            'last_checked_at' => 'immutable_datetime',
        ];
    }
}
