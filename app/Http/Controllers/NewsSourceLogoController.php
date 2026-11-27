<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\LogoSource;
use App\Http\Requests\NewsSourceLogoRequest;
use App\Models\NewsSource;
use App\Services\Feeds\FeedLookupException;
use App\Services\Feeds\FeedLookupService;
use App\Services\Logos\NewsSourceLogos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * A news source's logo in the web UI: a preview of the converted pixels; upload
 * or an image URL (the user's choice, kept); find automatically; remove.
 */
final class NewsSourceLogoController extends Controller
{
    public function __construct(
        private readonly NewsSourceLogos $logos,
    ) {}

    public function show(NewsSource $newsSource): Response
    {
        $this->authorize('update', $newsSource);

        abort_if($newsSource->logo_hash === null || ! Storage::disk('local')->exists($this->logos->previewPath($newsSource->logo_hash)), 404);

        return response(Storage::disk('local')->get($this->logos->previewPath($newsSource->logo_hash)), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ]);
    }

    public function store(NewsSourceLogoRequest $request, NewsSource $newsSource): RedirectResponse
    {
        $this->logos->upload($newsSource, $request->file('logo'));

        return back()->with('success', 'Logo saved. It won\'t be replaced automatically.');
    }

    public function fromUrl(Request $request, NewsSource $newsSource): RedirectResponse
    {
        $this->authorize('update', $newsSource);

        $url = $request->validate(['logo_url' => ['required', 'string', 'max:2048', 'url:http,https']])['logo_url'];
        $this->logos->fromImageUrl($newsSource, $url);

        return back()->with('success', 'Logo saved. It won\'t be replaced automatically.');
    }

    public function automatic(NewsSource $newsSource, FeedLookupService $feeds): RedirectResponse
    {
        $this->authorize('update', $newsSource);

        try {
            $feedImage = $feeds->lookup($newsSource->feed_url)->feed->imageUrl;
        } catch (FeedLookupException) {
            $feedImage = null;
        }

        return match ($this->logos->findAutomatically($newsSource, $feedImage, replaceChosen: true)) {
            LogoSource::Feed => back()->with('success', 'Using the feed\'s image as the logo.'),
            LogoSource::Site => back()->with('success', 'Using the website\'s icon as the logo.'),
            default => back()->withErrors(['logo' => 'Couldn\'t find a logo in the feed or on the website. Upload one instead.']),
        };
    }

    public function blackLevel(Request $request, NewsSource $newsSource): RedirectResponse
    {
        $this->authorize('update', $newsSource);

        $level = (int) $request->validate(['black_level' => ['required', 'integer', 'between:0,128']])['black_level'];
        $this->logos->setBlackLevel($newsSource, $level);

        return back()->with('success', $level === 0 ? 'Logo colors left as they are.' : 'Near-black pixels in the logo are now off.');
    }

    public function destroy(NewsSource $newsSource): RedirectResponse
    {
        $this->authorize('update', $newsSource);

        $this->logos->remove($newsSource);

        return back()->with('success', 'Logo removed.');
    }
}
