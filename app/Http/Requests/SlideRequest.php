<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Templates\TemplateRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared by store and update. Template-specific settings are validated by
 * SlideService against the template's own rules.
 */
final class SlideRequest extends FormRequest
{
    public function authorize(): bool
    {
        $slide = $this->route('slide');

        return $slide === null || $this->user()->can('update', $slide);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // Only on create: a slide's template can't change.
            'template' => [
                Rule::requiredIf($this->route('slide') === null),
                'string',
                Rule::in(array_keys(app(TemplateRegistry::class)->all())),
            ],
            'settings' => ['present', 'array'],
        ];
    }
}
