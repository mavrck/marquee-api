<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use RedExplosion\Sqids\Concerns\HasSqids;
use RedExplosion\Sqids\Sqids;
use RedExplosion\Sqids\Support\Config;

/**
 * Gives a model a short, prefixed public ID such as "scr_k3j9mq", encoded from its
 * integer key with Sqids. It's available as `$model->sqid`, is the route key, and is
 * what the API and artisan commands use instead of the integer ID.
 *
 * Models set `protected string $sqidPrefix`. Unlike the package's default lookup, a
 * public ID with another model's prefix (a "dev_…" ID passed where a screen is
 * expected) matches nothing.
 */
trait HasPublicId
{
    use HasSqids;

    public static function keyFromSqid(string $sqid): ?int
    {
        $expected = (new static)->getSqidPrefix().Config::separator();

        if (! str_starts_with($sqid, $expected)) {
            return null;
        }

        $encoded = substr($sqid, strlen($expected));

        if (strlen($encoded) < Config::minLength()) {
            return null;
        }

        return Sqids::decodeId(static::class, $encoded)[0] ?? null;
    }
}
