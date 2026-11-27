<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\InterruptionLevel;
use App\Http\Requests\Concerns\ResolvesOwnScreens;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared by store and update. Times arrive as ISO 8601 with the browser's offset.
 */
final class InterruptionRequest extends FormRequest
{
    use ResolvesOwnScreens;

    public function authorize(): bool
    {
        $interruption = $this->route('interruption');

        return $interruption === null || $this->user()->can('update', $interruption);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:32'],
            'message' => ['nullable', 'string', 'max:200'],
            'level' => ['required', Rule::enum(InterruptionLevel::class)],
            'duration_s' => ['required', 'integer', 'between:5,120'],
            'repeat_every_s' => ['required', 'integer', 'between:60,3600'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['required', 'date', 'after:now'],
            'all_screens' => ['required', 'boolean'],
            'screen_ids' => ['array'],
            'screen_ids.*' => ['string'],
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
            'starts_at' => 'start',
            'expires_at' => 'stop',
            'screen_ids' => 'screens',
        ];
    }

    /**
     * @return array{title: string, message: string|null, level: InterruptionLevel, duration_s: int, repeat_every_s: int, starts_at: CarbonImmutable|null, expires_at: CarbonImmutable, all_screens: bool}
     */
    public function interruptionAttributes(): array
    {
        $message = trim((string) $this->validated('message'));
        $startsAt = $this->validated('starts_at');

        return [
            'title' => trim((string) $this->validated('title')),
            'message' => $message === '' ? null : $message,
            'level' => InterruptionLevel::from((string) $this->validated('level')),
            'duration_s' => (int) $this->validated('duration_s'),
            'repeat_every_s' => (int) $this->validated('repeat_every_s'),
            'starts_at' => $startsAt === null ? null : CarbonImmutable::parse($startsAt)->utc(),
            'expires_at' => CarbonImmutable::parse($this->validated('expires_at'))->utc(),
            'all_screens' => (bool) $this->validated('all_screens'),
        ];
    }
}
