<?php

declare(strict_types=1);

namespace App\Templates;

use App\Models\User;
use App\SlideData\SlideDataProvider;

/**
 * A layout the screen firmware knows how to draw, such as "weather.today".
 *
 * Templates are defined in code, not stored in the database, because the firmware
 * has to implement a template before it can be used. A slide picks a template and
 * fills in its settings; the rules here validate those settings.
 */
abstract class Template
{
    /**
     * Unique key shared with the firmware, in "family.variant" form.
     */
    abstract public function key(): string;

    /**
     * Human-readable name for the web UI.
     */
    abstract public function name(): string;

    /**
     * One sentence for the template picker.
     */
    abstract public function description(): string;

    /**
     * Bumped whenever the data contract with the firmware changes.
     */
    abstract public function version(): int;

    /**
     * The class that produces a slide's content for the device API.
     *
     * @return class-string<SlideDataProvider>
     */
    abstract public function dataProvider(): string;

    /**
     * Screen sizes the firmware can draw this template at, as [width, height] pairs.
     *
     * @return list<array{int, int}>
     */
    abstract public function sizes(): array;

    /**
     * Settings a new slide starts with.
     *
     * @return array<string, mixed>
     */
    abstract public function defaults(): array;

    /**
     * Validation rules for a slide's settings.
     *
     * @return array<string, mixed>
     */
    abstract public function rules(User $owner): array;

    /**
     * Top-level settings keys that are sent to the screen in the playlist. Everything
     * else is server config (locations, feeds, timing rules) and stays on the server.
     *
     * @return list<string>
     */
    abstract public function deviceSettings(): array;

    /**
     * A short description of a slide's settings for lists, such as "CINCINNATI · 7 days".
     *
     * @param  array<string, mixed>  $settings
     */
    abstract public function summary(array $settings): string;

    /**
     * Readable names for settings in validation messages, keyed like the rules.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [];
    }

    /**
     * Settings as the web UI sees them. Templates that store database IDs swap them
     * for public IDs here.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public function presentSettings(array $settings): array
    {
        return $settings;
    }

    /**
     * The reverse of presentSettings(): settings from the web UI, ready to validate.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function normalizeInput(array $input): array
    {
        return $input;
    }

    public function supportsSize(int $width, int $height): bool
    {
        return in_array([$width, $height], $this->sizes(), true);
    }

    /**
     * Supported sizes for display, such as ["256 × 64"].
     *
     * @return list<string>
     */
    public function sizeLabels(): array
    {
        return array_map(fn (array $size): string => "{$size[0]} × {$size[1]}", $this->sizes());
    }
}
