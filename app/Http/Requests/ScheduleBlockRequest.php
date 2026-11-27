<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesOwnPlaylist;
use Illuminate\Foundation\Http\FormRequest;

final class ScheduleBlockRequest extends FormRequest
{
    use ResolvesOwnPlaylist;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('screen'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['integer', 'distinct', 'between:1,7'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'different:starts_at'],
            'playlist_id' => ['nullable', 'string'],
            'brightness' => ['nullable', 'integer', 'between:0,255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'starts_at' => 'start time',
            'ends_at' => 'end time',
            'playlist_id' => 'playlist',
        ];
    }

    /**
     * @return array{days: list<int>, starts_at: string, ends_at: string, brightness: int|null}
     */
    public function blockAttributes(): array
    {
        $brightness = $this->validated('brightness');

        return [
            'days' => array_map(intval(...), $this->validated('days')),
            'starts_at' => (string) $this->validated('starts_at'),
            'ends_at' => (string) $this->validated('ends_at'),
            'brightness' => $brightness === null ? null : (int) $brightness,
        ];
    }
}
