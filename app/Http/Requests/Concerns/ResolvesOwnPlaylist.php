<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Models\Playlist;
use Illuminate\Validation\Validator;

/**
 * For form requests with an optional `playlist_id` (a public ID): it must be one of the
 * signed-in user's playlists.
 */
trait ResolvesOwnPlaylist
{
    private ?Playlist $resolvedPlaylist = null;

    private bool $playlistResolved = false;

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->filled('playlist_id') && $this->playlist() === null) {
                    $validator->errors()->add('playlist_id', 'Choose one of your playlists.');
                }
            },
        ];
    }

    /**
     * The chosen playlist if it's one of the user's, or null when none was chosen.
     */
    public function playlist(): ?Playlist
    {
        if (! $this->playlistResolved) {
            $this->resolvedPlaylist = $this->filled('playlist_id')
                ? $this->user()->playlists()->findBySqid((string) $this->input('playlist_id'))
                : null;
            $this->playlistResolved = true;
        }

        return $this->resolvedPlaylist;
    }
}
