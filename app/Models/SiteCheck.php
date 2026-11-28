<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SiteStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The latest check of one URL, shared by every website monitor slide that lists it.
 */
#[Fillable(['url_hash', 'url', 'up', 'http_status', 'response_ms', 'error', 'checked_at'])]
final class SiteCheck extends Model
{
    public static function hashFor(string $url): string
    {
        return sha1($url);
    }

    public function status(): SiteStatus
    {
        return $this->up ? SiteStatus::Up : SiteStatus::Down;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'up' => 'boolean',
            'http_status' => 'integer',
            'response_ms' => 'integer',
            'checked_at' => 'immutable_datetime',
        ];
    }
}
