<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\HasApiTokens;

/**
 * One physical display (a Matrix Portal and its panels).
 *
 * Each device has its own API bearer token. Several devices can belong to the same
 * screen; they all show that screen's content.
 */
#[Fillable(['name'])]
final class Device extends Model
{
    /** @use HasFactory<DeviceFactory> */
    use HasApiTokens, HasFactory, HasPublicId;

    /**
     * Public ID prefix, as in "dev_k3j9mq".
     */
    protected string $sqidPrefix = 'dev';

    /**
     * @return BelongsTo<Screen, $this>
     */
    public function screen(): BelongsTo
    {
        return $this->belongsTo(Screen::class);
    }
}
