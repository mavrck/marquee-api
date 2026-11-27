<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared by store and update. The feed URL is checked further by fetching it
 * (NewsSourceService), which can only happen after these basic rules pass.
 */
final class NewsSourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $source = $this->route('news_source');

        return $source === null || $this->user()->can('update', $source);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'feed_url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'name' => ['nullable', 'string', 'max:255'],
            'accent_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'feed_url' => 'feed URL',
            'accent_color' => 'accent color',
        ];
    }
}
