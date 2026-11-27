<?php

declare(strict_types=1);

namespace App\Models;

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

/**
 * Content that skips the playlist queue: a device shows it as soon as it sees it, then
 * again every `repeat_every_s` seconds, until it expires. Devices poll
 * /api/v1/screen/interruptions for them. See docs/api.md#interruptions.
 *
 * Every interruption is drawn with the firmware's "alert" template.
 */
#[Fillable(['source', 'external_id', 'title', 'message', 'color', 'duration_s', 'repeat_every_s', 'starts_at', 'expires_at'])]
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
     * @return BelongsTo<Screen, $this>
     */
    public function screen(): BelongsTo
    {
        return $this->belongsTo(Screen::class);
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => InterruptionSource::class,
            'duration_s' => 'integer',
            'repeat_every_s' => 'integer',
            'starts_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
        ];
    }
}
