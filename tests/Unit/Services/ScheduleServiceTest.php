<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Playlist;
use App\Models\ScheduleBlock;
use App\Models\Screen;
use App\Services\ScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ScheduleServiceTest extends TestCase
{
    use RefreshDatabase;

    private const array WEEKDAYS = [1, 2, 3, 4, 5];

    private ScheduleService $schedule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->schedule = app(ScheduleService::class);
    }

    public function test_outside_every_block_the_screen_shows_its_own_playlist_and_brightness(): void
    {
        $screen = $this->screen();
        $this->block($screen, self::WEEKDAYS, '22:00', '06:30', brightness: 10);

        $now = $this->schedule->now($screen, $this->at('2026-11-30 12:00'));

        $this->assertTrue($now->playlist->is($screen->playlist));
        $this->assertSame(70, $now->brightness);
        $this->assertNull($now->block);
    }

    public function test_a_block_swaps_in_its_playlist_and_keeps_the_screens_brightness(): void
    {
        $screen = $this->screen();
        $morning = Playlist::factory()->for($screen->user)->create();
        $block = $this->block($screen, self::WEEKDAYS, '07:00', '09:00', playlist: $morning);

        $now = $this->schedule->now($screen, $this->at('2026-11-30 08:15'));

        $this->assertTrue($now->playlist->is($morning));
        $this->assertSame(70, $now->brightness);
        $this->assertTrue($now->block->is($block));
    }

    /**
     * 2026-11-30 is a Monday; the block starts weekday evenings at 22:00.
     *
     * @return iterable<string, array{string, int}>
     */
    public static function overnightMoments(): iterable
    {
        yield 'Monday 21:59, before it starts' => ['2026-11-30 21:59', 70];
        yield 'Monday 22:00, as it starts' => ['2026-11-30 22:00', 10];
        yield 'Tuesday 03:00, past midnight' => ['2026-12-01 03:00', 10];
        yield 'Tuesday 06:30, as it ends' => ['2026-12-01 06:30', 70];
        yield 'Saturday 03:00, after Friday night' => ['2026-12-05 03:00', 10];
        yield 'Saturday 23:00, not a start day' => ['2026-12-05 23:00', 70];
        yield 'Monday 03:00, Sunday night is not a start day' => ['2026-11-30 03:00', 70];
    }

    #[DataProvider('overnightMoments')]
    public function test_a_block_that_ends_before_it_starts_runs_past_midnight(string $at, int $brightness): void
    {
        $screen = $this->screen();
        $this->block($screen, self::WEEKDAYS, '22:00', '06:30', brightness: 10);

        $this->assertSame($brightness, $this->schedule->now($screen, $this->at($at))->brightness);
    }

    public function test_a_sunday_night_block_carries_on_into_monday_morning(): void
    {
        $screen = $this->screen();
        $this->block($screen, [7], '23:00', '02:00', brightness: 0);

        $this->assertSame(0, $this->schedule->now($screen, $this->at('2026-11-30 01:00'))->brightness);
        $this->assertSame(70, $this->schedule->now($screen, $this->at('2026-11-30 02:00'))->brightness);
    }

    public function test_times_are_in_the_screens_time_zone(): void
    {
        $screen = $this->screen(['timezone' => 'America/Los_Angeles']);
        $this->block($screen, self::WEEKDAYS, '22:00', '06:30', brightness: 10);

        // 22:30 in New York is 19:30 in Los Angeles.
        $this->assertSame(70, $this->schedule->now($screen, $this->at('2026-11-30 22:30'))->brightness);
        // 01:30 in New York is 22:30 in Los Angeles.
        $this->assertSame(10, $this->schedule->now($screen, $this->at('2026-12-01 01:30'))->brightness);
    }

    public function test_a_block_whose_playlist_was_deleted_falls_back_to_the_screens(): void
    {
        $screen = $this->screen();
        $evening = Playlist::factory()->for($screen->user)->create();
        $this->block($screen, self::WEEKDAYS, '18:00', '22:00', playlist: $evening);

        $evening->delete();

        $this->assertTrue($this->schedule->now($screen, $this->at('2026-11-30 19:00'))->playlist->is($screen->playlist));
    }

    /**
     * @return iterable<string, array{list<int>, string, string}>
     */
    public static function overlappingBlocks(): iterable
    {
        yield 'same times' => [[3], '22:00', '06:30'];
        yield 'starts inside' => [[1], '23:00', '23:30'];
        yield 'covers the end, the next morning' => [[2], '06:00', '07:00'];
        yield 'Saturday early morning, still Friday night' => [[6], '00:00', '01:00'];
    }

    /**
     * @param  list<int>  $days
     */
    #[DataProvider('overlappingBlocks')]
    public function test_overlapping_blocks_are_refused(array $days, string $startsAt, string $endsAt): void
    {
        $screen = $this->screen();
        $this->block($screen, self::WEEKDAYS, '22:00', '06:30', brightness: 10);

        try {
            $this->block($screen, $days, $startsAt, $endsAt, brightness: 0);
            $this->fail('Expected a validation exception.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('overlaps another block (22:00–06:30)', $e->errors()['starts_at'][0]);
        }

        $this->assertSame(1, $screen->scheduleBlocks()->count());
    }

    public function test_a_block_running_past_sunday_midnight_clashes_with_monday_morning(): void
    {
        $screen = $this->screen();
        $this->block($screen, [7], '23:00', '02:00', brightness: 0);

        $this->expectException(ValidationException::class);

        $this->block($screen, [1], '01:00', '03:00', brightness: 50);
    }

    public function test_blocks_that_only_touch_do_not_overlap(): void
    {
        $screen = $this->screen();
        $this->block($screen, self::WEEKDAYS, '22:00', '06:30', brightness: 10);

        $this->block($screen, [2], '06:30', '09:00', brightness: 50);
        $this->block($screen, [6, 7], '22:00', '06:30', brightness: 0);

        $this->assertSame(3, $screen->scheduleBlocks()->count());
    }

    public function test_another_screens_blocks_do_not_count_as_overlaps(): void
    {
        $this->block($this->screen(), self::WEEKDAYS, '22:00', '06:30', brightness: 10);
        $screen = $this->screen();

        $this->block($screen, self::WEEKDAYS, '22:00', '06:30', brightness: 10);

        $this->assertSame(1, $screen->scheduleBlocks()->count());
    }

    public function test_changing_a_block_does_not_clash_with_itself(): void
    {
        $screen = $this->screen();
        $block = $this->block($screen, self::WEEKDAYS, '22:00', '06:30', brightness: 10);

        $this->schedule->save($screen, $block, ['days' => [5, 1, 1], 'starts_at' => '21:00', 'ends_at' => '06:00', 'brightness' => 5], null);

        $block->refresh();
        $this->assertSame([1, 5], $block->days);
        $this->assertSame('21:00', $block->starts_at);
        $this->assertSame(5, $block->brightness);
    }

    public function test_a_block_must_change_the_playlist_or_the_brightness(): void
    {
        $this->expectException(ValidationException::class);

        $this->block($this->screen(), self::WEEKDAYS, '22:00', '06:30');
    }

    public function test_a_block_cannot_use_someone_elses_playlist(): void
    {
        $this->expectException(ValidationException::class);

        $this->block($this->screen(), self::WEEKDAYS, '22:00', '06:30', playlist: Playlist::factory()->create());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function screen(array $attributes = []): Screen
    {
        $screen = Screen::factory()->create(['timezone' => 'America/New_York', 'brightness' => 70, ...$attributes]);
        $screen->playlist()->associate(Playlist::factory()->for($screen->user)->create())->save();

        return $screen;
    }

    /**
     * @param  list<int>  $days
     */
    private function block(Screen $screen, array $days, string $startsAt, string $endsAt, ?Playlist $playlist = null, ?int $brightness = null): ScheduleBlock
    {
        return $this->schedule->save($screen, null, ['days' => $days, 'starts_at' => $startsAt, 'ends_at' => $endsAt, 'brightness' => $brightness], $playlist);
    }

    /**
     * A moment given in New York time.
     */
    private function at(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($time, 'America/New_York');
    }
}
