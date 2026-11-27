<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RestorableForThirtyDays;
use Database\Factories\ScreenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * What a display shows: its size, time zone and playlist.
 *
 * A screen is the logical configuration. The physical displays that show it are its
 * devices, each with its own API token. Every device on a screen shows the same thing.
 */
#[Fillable(['name', 'slug', 'width_px', 'height_px', 'timezone', 'brightness', 'clock_24h', 'allow_interruptions'])]
final class Screen extends Model
{
    /** @use HasFactory<ScreenFactory> */
    use HasFactory, HasPublicId, RestorableForThirtyDays;

    /**
     * Public ID prefix, as in "scr_k3j9mq".
     */
    protected string $sqidPrefix = 'scr';

    /**
     * Its devices' tokens have no database foreign key, so they go when the screen is
     * deleted for good. (While it's only soft deleted, its devices can't sign in.)
     */
    protected static function booted(): void
    {
        self::forceDeleting(function (Screen $screen): void {
            foreach ($screen->devices as $device) {
                $device->tokens()->delete();
            }
        });
    }

    /**
     * Defaults matching the database's, so a new model has them before it's reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'allow_interruptions' => true,
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Playlist, $this>
     */
    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }

    /**
     * @return HasMany<Device, $this>
     */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    /**
     * @return HasMany<ScheduleBlock, $this>
     */
    public function scheduleBlocks(): HasMany
    {
        return $this->hasMany(ScheduleBlock::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'width_px' => 'integer',
            'height_px' => 'integer',
            'brightness' => 'integer',
            'clock_24h' => 'boolean',
            'allow_interruptions' => 'boolean',
        ];
    }
}
