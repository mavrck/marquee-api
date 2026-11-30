<?php

declare(strict_types=1);

namespace Tests\Unit\SlideData;

use App\Enums\WeatherCondition;
use App\SlideData\Weather\WeatherConditions;
use App\Support\DisplayFormat;
use PHPUnit\Framework\TestCase;

final class DisplayFormatTest extends TestCase
{
    public function test_text_becomes_printable_ascii(): void
    {
        $this->assertSame('Cafe "quoted" - it\'s ok...', DisplayFormat::ascii("Café \u{201C}quoted\u{201D} \u{2014} it\u{2019}s ok\u{2026}"));
        $this->assertSame('AT&T wins', DisplayFormat::ascii('AT&amp;T   wins'));
        $this->assertSame('Emoji gone', DisplayFormat::ascii("Emoji \u{1F600} gone"));
        $this->assertSame('abcdefg...', DisplayFormat::ascii('abcdefghijklmnop', 10));
    }

    public function test_text_that_fits_its_limit_is_not_cut(): void
    {
        $this->assertSame('CINCINNATI', DisplayFormat::ascii('CINCINNATI', 12));
        $this->assertSame('abcdefghij', DisplayFormat::ascii('abcdefghij', 10), 'Exactly the limit fits.');
        $this->assertSame('abcdefg...', DisplayFormat::ascii('abcdefghijk', 10), 'One over is cut to the limit.');
        $this->assertSame('Zurich', DisplayFormat::ascii('Zürich', 12));
        $this->assertSame('ab...', DisplayFormat::ascii('ab cdef', 5), 'No space before the dots.');
    }

    public function test_clock_times(): void
    {
        $this->assertSame('5:19PM', DisplayFormat::clock('2026-11-27T17:19', false));
        $this->assertSame('17:19', DisplayFormat::clock('2026-11-27T17:19', true));
        $this->assertSame('12:05AM', DisplayFormat::clock('2026-11-27T00:05', false));
    }

    public function test_weather_conditions_and_compass(): void
    {
        $this->assertSame(['condition' => WeatherCondition::Clear, 'label' => 'Sunny'], WeatherConditions::for(0, true));
        $this->assertSame(['condition' => WeatherCondition::Clear, 'label' => 'Clear'], WeatherConditions::for(0, false));
        $this->assertSame(WeatherCondition::Thunderstorm, WeatherConditions::for(99)['condition']);
        $this->assertSame(WeatherCondition::Cloudy, WeatherConditions::for(12345)['condition'], 'Unknown codes fall back to cloudy.');
        $this->assertSame('N', WeatherConditions::compass(359));
        $this->assertSame('W', WeatherConditions::compass(268));
        $this->assertSame('NE', WeatherConditions::compass(45));
    }
}
