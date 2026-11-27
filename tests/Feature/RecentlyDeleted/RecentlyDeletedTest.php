<?php

declare(strict_types=1);

namespace Tests\Feature\RecentlyDeleted;

use App\Models\CalendarSource;
use App\Models\Device;
use App\Models\NewsSource;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\Models\Slide;
use App\Models\User;
use App\Models\WeatherAlertSource;
use App\Services\WeatherAlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class RecentlyDeletedTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_lists_deleted_items_by_type_newest_first(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        Playlist::factory()->for($user)->create(['name' => 'Kept']);
        $older = Playlist::factory()->for($user)->create(['name' => 'Older']);
        $older->delete();
        $this->travel(1)->hour();
        $newer = Playlist::factory()->for($user)->create(['name' => 'Newer']);
        $newer->delete();
        $screen = Screen::factory()->for($user)->create(['name' => 'Lobby']);
        $screen->delete();
        Playlist::factory()->create()->delete();

        $this->actingAs($user)->get('/recently-deleted')
            ->assertInertia(fn (Assert $page) => $page
                ->component('RecentlyDeleted/Index')
                ->where('restorableDays', 30)
                ->has('groups', 2)
                ->where('groups.0.type', 'screens')
                ->where('groups.0.items.0.id', $screen->sqid)
                ->where('groups.1.type', 'playlists')
                ->where('groups.1.items.0.name', 'Newer')
                ->where('groups.1.items.1.name', 'Older')
                ->where('groups.1.items.0.purge_at', now()->addDays(30)->toIso8601String()));
    }

    public function test_each_type_can_be_restored(): void
    {
        Http::fake();
        $user = User::factory()->create();
        $models = [
            'screens' => Screen::factory()->for($user)->create(),
            'playlists' => Playlist::factory()->for($user)->create(),
            'slides' => Slide::factory()->for($user)->create(),
            'news-sources' => NewsSource::factory()->for($user)->create(),
        ];

        foreach ($models as $type => $model) {
            $model->delete();

            $this->actingAs($user)
                ->post("/recently-deleted/{$type}/{$model->sqid}/restore")
                ->assertSessionHas('success', "Restored \"{$model->name}\".");

            $this->assertNotSoftDeleted($model);
        }
    }

    public function test_a_restored_slide_is_back_in_its_playlists(): void
    {
        $item = PlaylistItem::factory()->create();
        $slide = $item->slide;
        $slide->delete();

        $this->actingAs($slide->user)->post("/recently-deleted/slides/{$slide->sqid}/restore");

        $this->assertSame([$item->id], $item->playlist->items()->pluck('id')->all());
    }

    public function test_a_restored_weather_source_checks_its_alerts_again(): void
    {
        $this->travelTo('2026-11-30 21:00:00');
        Http::fake(['api.weather.gov/*' => Http::response($this->fixture('weather/nws-alerts.json'))]);
        $source = WeatherAlertSource::factory()->create();
        app(WeatherAlertService::class)->delete($source);

        $this->actingAs($source->user)->post("/recently-deleted/weather-alert-sources/{$source->sqid}/restore")->assertSessionHas('success');

        $this->assertNotSoftDeleted($source);
        $this->assertSame(1, $source->interruptions()->count(), 'Its current tornado warning is back.');
    }

    public function test_a_restored_calendar_is_read_again(): void
    {
        $this->travelTo('2026-12-01 18:00:00');
        Http::fake(['calendar.example.com/*' => Http::response($this->fixture('calendars/team.ics'))]);
        $source = CalendarSource::factory()->create();
        $source->delete();

        $this->actingAs($source->user)->post("/recently-deleted/calendar-sources/{$source->sqid}/restore")->assertSessionHas('success');

        $this->assertSame(2, $source->interruptions()->count());
    }

    public function test_an_item_can_be_deleted_for_good(): void
    {
        $screen = Screen::factory()->create(['name' => 'Lobby']);
        $device = Device::factory()->for($screen)->create();
        $screen->delete();

        $this->actingAs($screen->user)
            ->delete("/recently-deleted/screens/{$screen->sqid}")
            ->assertSessionHas('success', 'Deleted "Lobby" for good.');

        $this->assertModelMissing($screen);
        $this->assertModelMissing($device);
    }

    public function test_only_your_own_deleted_items_can_be_restored_or_deleted(): void
    {
        $playlist = Playlist::factory()->create();
        $playlist->delete();
        $live = Playlist::factory()->create();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->post("/recently-deleted/playlists/{$playlist->sqid}/restore")->assertNotFound();
        $this->actingAs($stranger)->delete("/recently-deleted/playlists/{$playlist->sqid}")->assertNotFound();
        $this->actingAs($live->user)->delete("/recently-deleted/playlists/{$live->sqid}")->assertNotFound('Not deleted, so not here.');
        $this->actingAs($stranger)->post("/recently-deleted/users/{$playlist->sqid}/restore")->assertNotFound();

        $this->assertSoftDeleted($playlist);
        $this->assertNotSoftDeleted($live);
    }

    public function test_items_deleted_over_30_days_ago_are_deleted_for_good(): void
    {
        $old = Playlist::factory()->create();
        $recent = Playlist::factory()->create();
        $live = Playlist::factory()->create();
        $this->travelTo(now()->subDays(31));
        $old->delete();
        $this->travelBack();
        $this->travelTo(now()->subDays(29));
        $recent->delete();
        $this->travelBack();

        $this->artisan('model:prune', ['--model' => [Playlist::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertSoftDeleted($recent);
        $this->assertNotSoftDeleted($live);
    }

    public function test_the_daily_prune_covers_every_restorable_model(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('php artisan model:prune')->assertSuccessful();

        foreach ([Screen::class, Playlist::class, Slide::class, NewsSource::class, WeatherAlertSource::class, CalendarSource::class] as $model) {
            $this->assertTrue(method_exists($model, 'prunable'), "{$model} is pruned.");
        }
    }
}
