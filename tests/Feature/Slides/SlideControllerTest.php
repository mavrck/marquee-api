<?php

declare(strict_types=1);

namespace Tests\Feature\Slides;

use App\Models\NewsSource;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Slide;
use App\Models\User;
use App\Templates\NewsHeadlinesTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class SlideControllerTest extends TestCase
{
    use RefreshDatabase;

    private const array CINCINNATI = ['name' => 'CINCINNATI', 'latitude' => 39.1015, 'longitude' => -84.5125];

    public function test_guests_are_redirected_to_the_login_screen(): void
    {
        $this->get('/slides')->assertRedirect('/login');
    }

    public function test_the_index_lists_the_users_own_slides_with_summaries_and_playlists(): void
    {
        $user = User::factory()->create();
        $slide = Slide::factory()->for($user)->create(['name' => 'Weather']);
        $playlist = Playlist::factory()->for($user)->create(['name' => 'Everyday']);
        PlaylistItem::factory()->for($playlist)->create(['slide_id' => $slide->id]);
        PlaylistItem::factory()->for($playlist)->create(['slide_id' => $slide->id, 'position' => 2]);
        Slide::factory()->create(['name' => 'Someone else\'s']);

        $this->actingAs($user)
            ->get('/slides')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Slides/Index')
                ->has('slides', 1)
                ->where('slides.0.id', $slide->sqid)
                ->where('slides.0.template_name', 'Weather: today')
                ->where('slides.0.summary', 'CINCINNATI · °F')
                ->where('slides.0.used_in', ['Everyday']));
    }

    public function test_create_without_a_template_shows_the_template_picker(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/slides/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Slides/ChooseTemplate')
                ->has('templates', 3)
                ->where('templates.0.key', 'weather.today')
                ->missing('templates.0.sizes')
                ->has('templates.0.description'));
    }

    public function test_create_with_a_template_shows_its_form_with_defaults(): void
    {
        $user = User::factory()->create();
        $source = NewsSource::factory()->for($user)->create(['name' => 'Ars']);
        NewsSource::factory()->create();

        $this->actingAs($user)
            ->get('/slides/create?template=weather.today')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Slides/Create')
                ->where('template.key', 'weather.today')
                ->where('settings.location.name', '')
                ->where('settings.units', 'imperial'));

        $this->actingAs($user)
            ->get('/slides/create?template=news.headlines')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Slides/Create')
                ->where('settings.news_source_ids', [])
                ->has('newsSources', 1)
                ->where('newsSources.0.id', $source->sqid));
    }

    public function test_a_weather_slide_can_be_created(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/slides', [
                'name' => 'Cincinnati today',
                'template' => 'weather.today',
                'settings' => ['location' => self::CINCINNATI, 'units' => 'metric', 'details' => ['humidity']],
            ])
            ->assertRedirect('/slides')
            ->assertSessionHas('success', 'Added "Cincinnati today".');

        $slide = $user->slides()->sole();
        $this->assertSame('weather.today', $slide->template);
        $this->assertSame('metric', $slide->settings['units']);
        $this->assertSame(['humidity'], $slide->settings['details']);
        $this->assertSame(4, $slide->settings['detail_cycle_s'], 'Unset settings take the defaults.');
    }

    public function test_rotating_details_are_saved_in_the_standard_order_not_the_order_ticked(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/slides', [
                'name' => 'Cincinnati today',
                'template' => 'weather.today',
                'settings' => ['location' => self::CINCINNATI, 'details' => ['wind_gust', 'feels_like', 'uv_index']],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(['feels_like', 'uv_index', 'wind_gust'], $user->slides()->sole()->settings['details']);
    }

    public function test_an_unknown_rotating_detail_is_refused(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/slides', [
                'name' => 'Cincinnati today',
                'template' => 'weather.today',
                'settings' => ['location' => self::CINCINNATI, 'details' => ['dew_point', 'humidity']],
            ])
            ->assertSessionHasErrors('settings.details.1');
    }

    public function test_settings_errors_are_keyed_by_field(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/slides', [
                'name' => 'Broken',
                'template' => 'weather.today',
                'settings' => ['location' => [...self::CINCINNATI, 'latitude' => 120], 'accent_day' => 'orange'],
            ])
            ->assertSessionHasErrors(['settings.location.latitude', 'settings.accent_day']);
    }

    public function test_the_name_and_a_known_template_are_required(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/slides', ['name' => '', 'template' => 'clock.analog', 'settings' => []])
            ->assertSessionHasErrors(['name', 'template']);
    }

    public function test_a_blank_today_label_is_saved_as_no_label(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/slides', [
                'name' => 'Week',
                'template' => 'weather.forecast',
                'settings' => ['location' => self::CINCINNATI, 'today_label' => ''],
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull($user->slides()->sole()->settings['today_label']);
    }

    public function test_news_slides_take_public_ids_and_store_database_ids(): void
    {
        $user = User::factory()->create();
        $ars = NewsSource::factory()->for($user)->create();
        $cbs = NewsSource::factory()->for($user)->create();

        $this->actingAs($user)
            ->post('/slides', [
                'name' => 'Headlines',
                'template' => 'news.headlines',
                'settings' => ['news_source_ids' => [$cbs->sqid, $ars->sqid]],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame([$cbs->id, $ars->id], $user->slides()->sole()->settings['news_source_ids']);
    }

    public function test_news_slides_cannot_use_someone_elses_or_unknown_sources(): void
    {
        $user = User::factory()->create();
        $theirs = NewsSource::factory()->create();

        $this->actingAs($user)
            ->post('/slides', [
                'name' => 'Headlines',
                'template' => 'news.headlines',
                'settings' => ['news_source_ids' => [$theirs->sqid, 'nws_zzzzzz']],
            ])
            ->assertSessionHasErrors(['settings.news_source_ids.0', 'settings.news_source_ids.1']);

        $this->assertSame(0, $user->slides()->count());
    }

    public function test_the_edit_page_presents_news_sources_by_public_id(): void
    {
        $user = User::factory()->create();
        $source = NewsSource::factory()->for($user)->create();
        $slide = $this->newsSlide($user, [$source->id]);

        $this->actingAs($user)
            ->get("/slides/{$slide->sqid}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Slides/Edit')
                ->where('slide.id', $slide->sqid)
                ->where('template.key', 'news.headlines')
                ->where('settings.news_source_ids', [$source->sqid]));
    }

    public function test_a_slide_can_be_renamed_and_reconfigured_but_keeps_its_template(): void
    {
        $slide = Slide::factory()->create(['name' => 'Old']);

        $this->actingAs($slide->user)
            ->put("/slides/{$slide->sqid}", [
                'name' => 'New',
                'template' => 'news.headlines',
                'settings' => ['location' => [...self::CINCINNATI, 'name' => 'DOWNTOWN'], 'units' => 'metric'],
            ])
            ->assertRedirect('/slides');

        $slide->refresh();
        $this->assertSame('New', $slide->name);
        $this->assertSame('weather.today', $slide->template);
        $this->assertSame('DOWNTOWN', $slide->settings['location']['name']);
        $this->assertSame('metric', $slide->settings['units']);
    }

    public function test_deleting_a_slide_hides_it_from_playlists(): void
    {
        $item = PlaylistItem::factory()->create();
        $slide = $item->slide;

        $this->actingAs($slide->user)->delete("/slides/{$slide->sqid}")->assertRedirect('/slides');

        $this->assertSoftDeleted($slide);
        $this->assertSame(0, $item->playlist->items()->count());
    }

    public function test_other_users_slides_cannot_be_edited_or_deleted(): void
    {
        $slide = Slide::factory()->create(['name' => 'Theirs']);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get("/slides/{$slide->sqid}/edit")->assertForbidden();
        $this->actingAs($intruder)
            ->put("/slides/{$slide->sqid}", ['name' => 'Mine now', 'settings' => ['location' => self::CINCINNATI]])
            ->assertForbidden();
        $this->actingAs($intruder)->delete("/slides/{$slide->sqid}")->assertForbidden();

        $this->assertSame('Theirs', $slide->refresh()->name);
    }

    /**
     * @param  list<int>  $sourceIds
     */
    private function newsSlide(User $owner, array $sourceIds): Slide
    {
        $template = new NewsHeadlinesTemplate;

        return Slide::factory()->for($owner)->create([
            'name' => 'Headlines',
            'template' => $template->key(),
            'template_version' => $template->version(),
            'settings' => [...$template->defaults(), 'news_source_ids' => $sourceIds],
        ]);
    }
}
