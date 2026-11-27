<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class InterruptionRequest extends FormRequest
{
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
            'title' => ['required', 'string', 'max:32'],
            'message' => ['nullable', 'string', 'max:200'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'duration_s' => ['required', 'integer', 'between:5,120'],
            'repeat_every_s' => ['required', 'integer', 'between:60,3600'],
            'expires_in_minutes' => ['required', 'integer', 'between:1,10080'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'duration_s' => 'time on screen',
            'repeat_every_s' => 'repeat interval',
            'expires_in_minutes' => 'expiry',
        ];
    }

    /**
     * @return array{title: string, message: string|null, color: string, duration_s: int, repeat_every_s: int, expires_in_minutes: int}
     */
    public function messageAttributes(): array
    {
        $message = trim((string) $this->validated('message'));

        return [
            'title' => trim((string) $this->validated('title')),
            'message' => $message === '' ? null : $message,
            'color' => (string) $this->validated('color'),
            'duration_s' => (int) $this->validated('duration_s'),
            'repeat_every_s' => (int) $this->validated('repeat_every_s'),
            'expires_in_minutes' => (int) $this->validated('expires_in_minutes'),
        ];
    }
}
