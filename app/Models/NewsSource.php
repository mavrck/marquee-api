<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LogoSource;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RestorableForThirtyDays;
use App\Services\Logos\NewsSourceLogos;
use Database\Factories\NewsSourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An RSS, Atom or JSON Feed subscription, with the logo and accent color it's shown
 * with. News slides choose from these. Feeds are only saved after they've been fetched
 * and parsed successfully (FeedLookupService).
 */
#[Fillable(['name', 'feed_url', 'site_url', 'description', 'accent_color'])]
final class NewsSource extends Model
{
    /** @use HasFactory<NewsSourceFactory> */
    use HasFactory, HasPublicId, RestorableForThirtyDays;

    /**
     * Public ID prefix, as in "nws_k3j9mq".
     */
    protected string $sqidPrefix = 'nws';

    /**
     * Logo files stay while the source can be restored, and go when it's deleted for good.
     */
    protected static function booted(): void
    {
        self::forceDeleting(function (NewsSource $source): void {
            app(NewsSourceLogos::class)->deleteFiles($source);
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Collected headlines, newest first.
     *
     * @return HasMany<NewsItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(NewsItem::class)
            ->orderByRaw('COALESCE(published_at, first_seen_at) DESC')
            ->orderByDesc('id');
    }

    /**
     * Fetch status columns are written by NewsCollector only, never mass-assigned.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_fetched_at' => 'immutable_datetime',
            'last_succeeded_at' => 'immutable_datetime',
            'failure_count' => 'integer',
            'logo_black_level' => 'integer',
            'logo_checked_at' => 'immutable_datetime',
            'logo_source' => LogoSource::class,
        ];
    }
}
