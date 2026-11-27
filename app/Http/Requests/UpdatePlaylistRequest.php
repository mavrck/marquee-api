<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\PlaylistService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The playlist editor saves the name and the whole ordered list of items at once.
 * Ownership, sizes and item IDs are checked by PlaylistService::update().
 */
final class UpdatePlaylistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('playlist'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'items' => ['present', 'array', 'max:200'],
            'items.*.id' => ['nullable', 'string', 'max:64'],
            'items.*.slide_id' => ['required', 'string', 'max:64'],
            'items.*.duration_s' => [
                'required',
                'integer',
                'between:'.PlaylistService::MIN_DURATION_S.','.PlaylistService::MAX_DURATION_S,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'items.*.slide_id' => 'slide',
            'items.*.duration_s' => 'duration',
        ];
    }
}
