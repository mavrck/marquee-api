<?php

declare(strict_types=1);

use RedExplosion\Sqids\Prefixes\ConsonantPrefix;
use Sqids\Sqids;

/*
| Public IDs for models, such as "scr_k3j9mq" for a screen. They're encoded from the
| integer primary key with Sqids (https://sqids.org), so nothing extra is stored.
| See App\Models\Concerns\HasPublicId. Sqids hide counts casually; they aren't secret.
*/

return [

    // Shuffles each model's alphabet so the IDs are unique to this app. Must stay the
    // same once IDs are in use (URLs, scripts, device configs); changing it changes
    // every public ID. Deliberately separate from APP_KEY so rotating that is safe.
    'shuffle_key' => env('SQIDS_SHUFFLE_KEY', 'marquee'),

    // Lowercase letters and digits: easy to read, type and say aloud.
    'alphabet' => 'abcdefghijklmnopqrstuvwxyz0123456789',

    // Minimum length of the part after the prefix. Larger IDs can grow past this.
    'min_length' => 6,

    // Sqids' default list of words to avoid. (The package default is an empty list,
    // which would switch the filter off.)
    'blacklist' => Sqids::DEFAULT_BLOCKLIST,

    'separator' => '_',

    // Fallback only: every model sets an explicit $sqidPrefix.
    'prefix_class' => ConsonantPrefix::class,

];
