<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Models\Screen;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Validator;

/**
 * For form requests with `all_screens` and `screen_ids` (public IDs): the chosen screens
 * must be the signed-in user's.
 */
trait ResolvesOwnScreens
{
    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (count($this->screens()) !== count((array) $this->input('screen_ids', []))) {
                    $validator->errors()->add('screen_ids', 'Choose from your own screens.');
                }
            },
        ];
    }

    /**
     * The chosen screens that are the user's.
     *
     * @return Collection<int, Screen>
     */
    public function screens(): Collection
    {
        $ids = array_filter(array_map(
            fn (mixed $sqid): ?int => is_string($sqid) ? Screen::keyFromSqid($sqid) : null,
            (array) $this->input('screen_ids', []),
        ));

        return $ids === [] ? new Collection : $this->user()->screens()->whereKey($ids)->get();
    }
}
