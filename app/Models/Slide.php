<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RestorableForThirtyDays;
use App\Templates\Template;
use App\Templates\TemplateRegistry;
use Database\Factories\SlideFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A template filled in with settings, saved for reuse: for example "Weather today for
 * Cincinnati". The same slide can appear in many playlists.
 *
 * @property array<string, mixed> $settings
 */
#[Fillable(['name', 'template', 'template_version', 'settings'])]
final class Slide extends Model
{
    /** @use HasFactory<SlideFactory> */
    use HasFactory, HasPublicId, RestorableForThirtyDays;

    /**
     * Public ID prefix, as in "sld_k3j9mq".
     */
    protected string $sqidPrefix = 'sld';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<PlaylistItem, $this>
     */
    public function playlistItems(): HasMany
    {
        return $this->hasMany(PlaylistItem::class);
    }

    /**
     * The template definition this slide is built from.
     */
    public function templateDefinition(): Template
    {
        return app(TemplateRegistry::class)->get($this->template);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'template_version' => 'integer',
            'settings' => 'array',
        ];
    }
}
