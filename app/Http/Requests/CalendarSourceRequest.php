<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\InterruptionLevel;
use App\Http\Requests\Concerns\ResolvesOwnScreens;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared by store and update. Whether the link is a readable calendar is checked by
 * CalendarService, which fetches it.
 */
final class CalendarSourceRequest extends FormRequest
{
    use ResolvesOwnScreens;

    public function authorize(): bool
    {
        $source = $this->route('calendar_source');

        return $source === null || $this->user()->can('update', $source);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'ics_url' => ['required', 'string', 'max:2048', 'regex:#^(https?|webcals?)://#i'],
            'timezone' => ['required', 'timezone:all'],
            'lead_minutes' => ['required', 'integer', 'between:1,60'],
            'level' => ['required', Rule::enum(InterruptionLevel::class)],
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
            'ics_url' => 'calendar link',
            'timezone' => 'time zone',
            'lead_minutes' => 'notice',
            'screen_ids' => 'screens',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['ics_url.regex' => 'Use a link starting with https://, http:// or webcal://.'];
    }

    /**
     * @return array{name: string, ics_url: string, timezone: string, lead_minutes: int, level: InterruptionLevel, all_screens: bool}
     */
    public function sourceAttributes(): array
    {
        return [
            'name' => trim((string) $this->validated('name')),
            'ics_url' => trim((string) $this->validated('ics_url')),
            'timezone' => (string) $this->validated('timezone'),
            'lead_minutes' => (int) $this->validated('lead_minutes'),
            'level' => InterruptionLevel::from((string) $this->validated('level')),
            'all_screens' => (bool) $this->validated('all_screens'),
        ];
    }
}
