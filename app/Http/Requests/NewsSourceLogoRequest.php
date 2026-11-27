<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class NewsSourceLogoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('news_source'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Raster images only: the logo is converted to config('marquee.logos') pixels.
            'logo' => ['required', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:2048', 'dimensions:min_width=16,min_height=16'],
        ];
    }
}
