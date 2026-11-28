<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Playlist;
use App\Models\Slide;
use App\Models\User;
use App\Templates\TemplateRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class SlideService
{
    public function __construct(
        private readonly TemplateRegistry $templates,
    ) {}

    /**
     * Create a slide from a template. Settings not given take the template's defaults;
     * unknown settings are dropped. Settings use database IDs (see
     * Template::normalizeInput() for converting input from the web UI).
     *
     * @param  array<string, mixed>  $settings
     *
     * @throws ValidationException with settings errors keyed "settings.<field>".
     */
    public function create(User $owner, string $name, string $templateKey, array $settings = []): Slide
    {
        if (! $this->templates->has($templateKey)) {
            throw ValidationException::withMessages(['template' => "Unknown template [{$templateKey}]."]);
        }

        $template = $this->templates->get($templateKey);

        $slide = $owner->slides()->create([
            'name' => $name,
            'template' => $template->key(),
            'template_version' => $template->version(),
            'settings' => $this->validateSettings($owner, $templateKey, $settings),
        ]);
        $template->afterSave($slide);

        return $slide;
    }

    /**
     * Rename a slide and replace its settings. The template can't change; the slide moves
     * to the template's current version.
     *
     * @param  array<string, mixed>  $settings
     *
     * @throws ValidationException with settings errors keyed "settings.<field>".
     */
    public function update(Slide $slide, string $name, array $settings): Slide
    {
        $template = $slide->templateDefinition();

        $slide->update([
            'name' => $name,
            'template_version' => $template->version(),
            'settings' => $this->validateSettings($slide->user, $slide->template, $settings),
        ]);
        $template->afterSave($slide);

        return $slide;
    }

    /**
     * Delete a slide. It's removed from every playlist it's in.
     */
    public function delete(Slide $slide): void
    {
        $slide->delete();
    }

    /**
     * The playlists that include the slide, by name.
     *
     * @return Collection<int, Playlist>
     */
    public function playlistsUsing(Slide $slide): Collection
    {
        return Playlist::query()
            ->whereHas('items', fn (Builder $items) => $items->where('slide_id', $slide->id))
            ->orderBy('name')
            ->get();
    }

    /**
     * Merge settings over the template's defaults and validate them.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     *
     * @throws ValidationException with errors keyed "settings.<field>".
     */
    public function validateSettings(User $owner, string $templateKey, array $settings): array
    {
        $template = $this->templates->get($templateKey);

        $validator = Validator::make(
            $this->mergeSettings($template->defaults(), $settings),
            $template->rules($owner),
            attributes: $template->attributes(),
        );

        if ($validator->fails()) {
            $errors = [];

            foreach ($validator->errors()->messages() as $key => $messages) {
                $errors["settings.{$key}"] = $messages;
            }

            throw ValidationException::withMessages($errors);
        }

        return $validator->validated();
    }

    /**
     * Recursively merge settings over defaults. Nested objects merge key by key; lists
     * (such as `details` or `news_source_ids`) replace the default list entirely.
     *
     * @param  array<array-key, mixed>  $defaults
     * @param  array<array-key, mixed>  $settings
     * @return array<array-key, mixed>
     */
    private function mergeSettings(array $defaults, array $settings): array
    {
        foreach ($settings as $key => $value) {
            $default = $defaults[$key] ?? null;

            $defaults[$key] = is_array($value) && is_array($default) && ! array_is_list($value) && ! array_is_list($default)
                ? $this->mergeSettings($default, $value)
                : $value;
        }

        return $defaults;
    }
}
