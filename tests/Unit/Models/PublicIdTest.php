<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Device;
use App\Models\NewsSource;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\Models\Slide;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class PublicIdTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string<Model>, string}>
     */
    public static function models(): array
    {
        return [
            'screen' => [Screen::class, 'scr'],
            'device' => [Device::class, 'dev'],
            'playlist' => [Playlist::class, 'pls'],
            'playlist item' => [PlaylistItem::class, 'itm'],
            'slide' => [Slide::class, 'sld'],
            'news source' => [NewsSource::class, 'nws'],
        ];
    }

    /**
     * @param  class-string<Model>  $class
     */
    #[DataProvider('models')]
    public function test_each_model_has_a_prefixed_lowercase_public_id_that_round_trips(string $class, string $prefix): void
    {
        $model = $class::factory()->create();

        $this->assertMatchesRegularExpression("/^{$prefix}_[a-z0-9]{6,}$/", $model->sqid);
        $this->assertSame($model->sqid, $model->getRouteKey());
        $this->assertTrue($class::query()->findBySqid($model->sqid)?->is($model));
    }

    public function test_the_same_integer_id_gives_different_public_ids_per_model(): void
    {
        $screen = (new Screen)->forceFill(['id' => 1]);
        $device = (new Device)->forceFill(['id' => 1]);

        $this->assertNotSame(substr($screen->sqid, 4), substr($device->sqid, 4));
    }

    public function test_a_public_id_with_another_models_prefix_matches_nothing(): void
    {
        $screen = Screen::factory()->create();
        $device = Device::factory()->for($screen)->create();

        $this->assertNull(Screen::query()->findBySqid($device->sqid));
        $this->assertNull(Screen::query()->findBySqid('dev_'.substr($screen->sqid, 4)));
    }

    public function test_malformed_public_ids_match_nothing(): void
    {
        Screen::factory()->create();

        foreach (['', '1', 'scr_', 'scr_abc', 'scr_zzzzzz', 'k3j9mq'] as $value) {
            $this->assertNull(Screen::query()->findBySqid($value), $value);
        }
    }

    public function test_ids_stay_short_as_the_table_grows(): void
    {
        $screen = (new Screen)->forceFill(['id' => 1_000_000]);

        $this->assertSame(10, strlen($screen->sqid));
    }
}
