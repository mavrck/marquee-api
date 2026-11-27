<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesOwnPlaylist;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared by store and update.
 */
final class ScreenRequest extends FormRequest
{
    use ResolvesOwnPlaylist;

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
            'allow_interruptions' => ['required', 'boolean'],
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
            'allow_interruptions' => 'interruptions',
            'playlist_id' => 'playlist',
        ];
    }

    /**
     * @return array{name: string, width_px: int, height_px: int, timezone: string, brightness: int, clock_24h: bool, allow_interruptions: bool}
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
            'allow_interruptions' => (bool) $this->validated('allow_interruptions'),
        ];
    }
}
