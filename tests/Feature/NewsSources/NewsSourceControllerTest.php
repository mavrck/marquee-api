<?php

declare(strict_types=1);

namespace Tests\Feature\NewsSources;

use App\Models\NewsSource;
use App\Models\Slide;
use App\Models\User;
use App\Services\Logos\NewsSourceLogos;
use App\Templates\NewsHeadlinesTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class NewsSourceControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_screen(): void
    {
        $this->get('/news-sources')->assertRedirect('/login');
    }

    public function test_the_index_lists_only_the_users_own_sources_with_the_slides_using_them(): void
    {
        $user = User::factory()->create();
        $ars = NewsSource::factory()->for($user)->create(['name' => 'Ars Technica']);
        NewsSource::factory()->for($user)->create(['name' => 'CBS News']);
        NewsSource::factory()->create(['name' => 'Someone else\'s']);
        $this->newsSlide($user, 'Morning headlines', [$ars->id]);

        $this->actingAs($user)
            ->get('/news-sources')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('NewsSources/Index')
                ->has('sources', 2)
                ->where('sources.0.id', $ars->sqid)
                ->where('sources.0.used_by', ['Morning headlines'])
                ->where('sources.1.name', 'CBS News')
                ->where('sources.1.used_by', []));
    }

    public function test_the_create_page_renders(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/news-sources/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('NewsSources/Create')->has('defaultAccentColor'));
    }

    public function test_a_working_feed_is_saved_with_details_from_the_feed(): void
    {
        Http::fake([
            'https://news.example.com/feed' => Http::response($this->fixture('feeds/rss.xml')),
            // The logo lookup (feed image, site icons; covered in NewsSourceLogoTest).
            'https://news.example.com/*' => Http::response('', 404),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/news-sources', ['feed_url' => 'https://news.example.com/feed', 'name' => '', 'accent_color' => '#ff5a23'])
            ->assertRedirect('/news-sources')
            ->assertSessionHas('success', 'Added "Example News".');

        $source = $user->newsSources()->sole();
        $this->assertSame('Example News', $source->name);
        $this->assertSame('https://news.example.com/', $source->site_url);
        $this->assertSame('Latest & greatest stories', $source->description);
        $this->assertSame('#FF5A23', $source->accent_color);
        $this->assertSame(2, $source->items()->count(), 'The headlines read to check the feed are kept.');
        $this->assertNotNull($source->last_succeeded_at);
    }

    public function test_refresh_now_fetches_the_feed(): void
    {
        Http::fake(['https://news.example.com/feed' => Http::response($this->fixture('feeds/rss.xml'))]);
        $source = NewsSource::factory()->create(['feed_url' => 'https://news.example.com/feed']);

        $this->actingAs($source->user)
            ->from("/news-sources/{$source->sqid}/edit")
            ->post("/news-sources/{$source->sqid}/refresh")
            ->assertRedirect("/news-sources/{$source->sqid}/edit")
            ->assertSessionHas('success', 'Found 2 new headlines.');

        $this->actingAs(User::factory()->create())->post("/news-sources/{$source->sqid}/refresh")->assertForbidden();
    }

    public function test_a_url_that_is_not_a_feed_is_not_saved(): void
    {
        Http::fake(['*' => Http::response($this->fixture('feeds/plain.html'), 200, ['Content-Type' => 'text/html'])]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/news-sources', ['feed_url' => 'https://plain.example.com/', 'name' => 'Plain', 'accent_color' => '#000000'])
            ->assertSessionHasErrors('feed_url');

        $this->assertSame(0, $user->newsSources()->count());
    }

    public function test_store_validates_the_basics_before_fetching(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->post('/news-sources', ['feed_url' => 'javascript:alert(1)', 'accent_color' => 'orange'])
            ->assertSessionHasErrors(['feed_url', 'accent_color']);

        Http::assertNothingSent();
    }

    public function test_the_edit_page_shows_which_slides_use_the_source(): void
    {
        $user = User::factory()->create();
        $source = NewsSource::factory()->for($user)->create();
        $this->newsSlide($user, 'Headlines', [$source->id]);

        $this->actingAs($user)
            ->get("/news-sources/{$source->sqid}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('NewsSources/Edit')
                ->where('source.id', $source->sqid)
                ->where('source.used_by', ['Headlines']));
    }

    public function test_changing_the_name_and_color_does_not_refetch_the_feed(): void
    {
        Http::fake();
        $source = NewsSource::factory()->create(['feed_url' => 'https://news.example.com/feed']);

        $this->actingAs($source->user)
            ->put("/news-sources/{$source->sqid}", ['name' => 'Renamed', 'feed_url' => 'https://news.example.com/feed', 'accent_color' => '#123456'])
            ->assertRedirect('/news-sources');

        Http::assertNothingSent();
        $this->assertSame('Renamed', $source->refresh()->name);
        $this->assertSame('#123456', $source->accent_color);
    }

    public function test_changing_the_feed_url_checks_the_new_feed(): void
    {
        Http::fake(['https://blog.example.com/atom' => Http::response($this->fixture('feeds/atom.xml'))]);
        $source = NewsSource::factory()->create(['feed_url' => 'https://news.example.com/feed']);

        $this->actingAs($source->user)
            ->put("/news-sources/{$source->sqid}", ['name' => 'Blog', 'feed_url' => 'https://blog.example.com/atom', 'accent_color' => '#123456'])
            ->assertSessionHasNoErrors();

        $this->assertSame('https://blog.example.com/atom', $source->refresh()->feed_url);
        $this->assertSame('https://blog.example.com/', $source->site_url);
    }

    public function test_an_unused_source_can_be_deleted(): void
    {
        $source = NewsSource::factory()->create();

        $this->actingAs($source->user)
            ->delete("/news-sources/{$source->sqid}")
            ->assertRedirect('/news-sources');

        $this->assertSoftDeleted($source);
    }

    public function test_deleting_a_source_for_good_removes_its_logo_files(): void
    {
        Storage::fake('local');
        $source = NewsSource::factory()->create();
        $logos = app(NewsSourceLogos::class);
        $logos->upload($source, UploadedFile::fake()->createWithContent('logo.png', $this->pngImage()));
        $source->refresh();
        $files = [$source->logo_path, $logos->bitmapPath($source->logo_hash), $logos->previewPath($source->logo_hash)];

        $this->actingAs($source->user)->delete("/news-sources/{$source->sqid}")->assertRedirect('/news-sources');

        // Kept while it can be restored.
        foreach ($files as $file) {
            Storage::disk('local')->assertExists($file);
        }

        $source->forceDelete();

        foreach ($files as $file) {
            Storage::disk('local')->assertMissing($file);
        }
    }

    public function test_a_source_used_by_slides_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $source = NewsSource::factory()->for($user)->create();
        $this->newsSlide($user, 'Morning headlines', [$source->id]);
        $this->newsSlide($user, 'Evening headlines', [$source->id]);

        $this->actingAs($user)
            ->delete("/news-sources/{$source->sqid}")
            ->assertSessionHasErrors(['news_source' => 'Remove this source from these slides first: Evening headlines and Morning headlines.']);

        $this->assertModelExists($source);
    }

    public function test_other_users_sources_cannot_be_edited_or_deleted(): void
    {
        Http::fake();
        $source = NewsSource::factory()->create();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get("/news-sources/{$source->sqid}/edit")->assertForbidden();
        $this->actingAs($intruder)
            ->put("/news-sources/{$source->sqid}", ['name' => 'Mine now', 'feed_url' => $source->feed_url, 'accent_color' => '#000000'])
            ->assertForbidden();
        $this->actingAs($intruder)->delete("/news-sources/{$source->sqid}")->assertForbidden();

        $this->assertModelExists($source);
        $this->assertNotSame('Mine now', $source->refresh()->name);
    }

    public function test_an_unknown_or_wrong_type_public_id_is_not_found(): void
    {
        $user = User::factory()->create();
        $slide = Slide::factory()->for($user)->create();

        $this->actingAs($user)->get('/news-sources/nws_zzzzzz/edit')->assertNotFound();
        $this->actingAs($user)->get("/news-sources/{$slide->sqid}/edit")->assertNotFound();
    }

    /**
     * @param  list<int>  $sourceIds
     */
    private function newsSlide(User $owner, string $name, array $sourceIds): Slide
    {
        $template = new NewsHeadlinesTemplate;

        return Slide::factory()->for($owner)->create([
            'name' => $name,
            'template' => $template->key(),
            'template_version' => $template->version(),
            'settings' => [...$template->defaults(), 'news_source_ids' => $sourceIds],
        ]);
    }
}
