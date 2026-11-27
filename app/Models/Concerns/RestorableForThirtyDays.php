<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Deleting only hides the model (soft delete). It can be restored from "Recently
 * deleted" for RESTORABLE_DAYS, then `model:prune` deletes it for good. Database
 * cascades only run on that final delete, so models handle what a soft delete should
 * hide in code.
 */
trait RestorableForThirtyDays
{
    use Prunable, SoftDeletes;

    public const int RESTORABLE_DAYS = 30;

    /**
     * Deleted long enough ago to delete for good.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays(self::RESTORABLE_DAYS));
    }
}
