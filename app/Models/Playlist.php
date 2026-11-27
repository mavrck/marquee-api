<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RestorableForThirtyDays;
use Database\Factories\PlaylistFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An ordered rotation of slides, each shown for a set time. Can run on many screens.
 */
#[Fillable(['name'])]
final class Playlist extends Model
{
    /** @use HasFactory<PlaylistFactory> */
    use HasFactory, HasPublicId, RestorableForThirtyDays;

    /**
     * Public ID prefix, as in "pls_k3j9mq".
     */
    protected string $sqidPrefix = 'pls';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The playlist's items in display order.
     *
     * @return HasMany<PlaylistItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PlaylistItem::class)->orderBy('position');
    }

    /**
     * @return HasMany<Screen, $this>
     */
    public function screens(): HasMany
    {
        return $this->hasMany(Screen::class);
    }

    /**
     * Total time for one pass through the playlist.
     */
    public function totalDurationS(): int
    {
        return (int) $this->items()->sum('duration_s');
    }
}
