<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Database\Factories\PlaylistItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A slide's place in a playlist: its position and how long it stays on screen.
 *
 * Items whose slide is soft deleted are hidden everywhere (and come back if the slide is
 * restored); they're only removed when the slide is deleted for good.
 */
#[Fillable(['slide_id', 'position', 'duration_s'])]
final class PlaylistItem extends Model
{
    /** @use HasFactory<PlaylistItemFactory> */
    use HasFactory, HasPublicId;

    /**
     * Public ID prefix, as in "itm_k3j9mq".
     */
    protected string $sqidPrefix = 'itm';

    protected static function booted(): void
    {
        self::addGlobalScope('slide_not_deleted', fn (Builder $items) => $items->whereHas('slide'));
    }

    /**
     * @return BelongsTo<Playlist, $this>
     */
    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }

    /**
     * @return BelongsTo<Slide, $this>
     */
    public function slide(): BelongsTo
    {
        return $this->belongsTo(Slide::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'duration_s' => 'integer',
        ];
    }
}
