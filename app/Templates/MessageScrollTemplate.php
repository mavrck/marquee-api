<?php

declare(strict_types=1);

namespace App\Templates;

use App\Models\User;
use App\SlideData\Message\MessageScrollData;
use App\Support\DisplayFormat;

/**
 * Text you type, scrolling across the display, with an optional title.
 * See docs/templates/message.scroll.md.
 */
final class MessageScrollTemplate extends Template
{
    public const string KEY = 'message.scroll';

    public const int TITLE_LENGTH = 24;

    public const int TEXT_LENGTH = 500;

    private const string COLOR = 'regex:/^#[0-9A-Fa-f]{6}$/';

    public function key(): string
    {
        return self::KEY;
    }

    public function name(): string
    {
        return 'Scrolling message';
    }

    public function description(): string
    {
        return 'Your own text scrolling across the display, with an optional title above it.';
    }

    public function summary(array $settings): string
    {
        $text = DisplayFormat::ascii((string) ($settings['text'] ?? ''));

        return match (true) {
            $text === '' => 'No message yet',
            mb_strlen($text) > 40 => mb_substr($text, 0, 39).'…',
            default => $text,
        };
    }

    public function attributes(): array
    {
        return [
            'title' => 'title',
            'text' => 'message',
            'text_color' => 'message color',
            'title_color' => 'title color',
            'speed_px_s' => 'scroll speed',
        ];
    }

    public function presentSettings(array $settings): array
    {
        // Blank in the form; saved as null (no title).
        $settings['title'] ??= '';

        return $settings;
    }

    public function normalizeInput(array $input): array
    {
        if (array_key_exists('title', $input) && trim((string) $input['title']) === '') {
            $input['title'] = null;
        }

        return $input;
    }

    public function dataProvider(): string
    {
        return MessageScrollData::class;
    }

    public function version(): int
    {
        return 1;
    }

    public function defaults(): array
    {
        return [
            'title' => null,
            'text' => '',
            'text_color' => '#FFFFFF',
            'title_color' => '#FFAA28',
            'speed_px_s' => 40,
        ];
    }

    public function rules(User $owner): array
    {
        return [
            'title' => ['nullable', 'string', 'max:'.self::TITLE_LENGTH],
            'text' => ['required', 'string', 'max:'.self::TEXT_LENGTH],
            'text_color' => ['required', self::COLOR],
            'title_color' => ['required', self::COLOR],
            'speed_px_s' => ['required', 'integer', 'between:10,120'],
        ];
    }

    public function deviceSettings(): array
    {
        return ['text_color', 'title_color', 'speed_px_s'];
    }
}
