<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Playlist;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Shared by store and update. The playlist's fit with the screen's size is checked by
 * ScreenService once these basics pass.
 */
final class ScreenRequest extends FormRequest
{
    public function authorize(): bool
    {
        $screen = $this->route('screen');

        return $screen === null || $this->user()->can('update', $screen);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'width_px' => ['required', 'integer', 'between:8,4096'],
            'height_px' => ['required', 'integer', 'between:8,4096'],
            'timezone' => ['required', 'timezone:all'],
            'brightness' => ['required', 'integer', 'between:0,255'],
            'clock_24h' => ['required', 'boolean'],
            'playlist_id' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'width_px' => 'width',
            'height_px' => 'height',
            'timezone' => 'time zone',
            'clock_24h' => 'clock format',
            'playlist_id' => 'playlist',
        ];
    }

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
     * The chosen playlist, if it's one of the user's.
     */
    public function playlist(): ?Playlist
    {
        if (! $this->filled('playlist_id')) {
            return null;
        }

        return $this->user()->playlists()->findBySqid((string) $this->input('playlist_id'));
    }

    /**
     * @return array{name: string, width_px: int, height_px: int, timezone: string, brightness: int, clock_24h: bool}
     */
    public function screenAttributes(): array
    {
        return [
            'name' => $this->validated('name'),
            'width_px' => (int) $this->validated('width_px'),
            'height_px' => (int) $this->validated('height_px'),
            'timezone' => $this->validated('timezone'),
            'brightness' => (int) $this->validated('brightness'),
            'clock_24h' => (bool) $this->validated('clock_24h'),
        ];
    }
}
