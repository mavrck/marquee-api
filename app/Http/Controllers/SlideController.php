<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\SlideRequest;
use App\Models\NewsSource;
use App\Models\PlaylistItem;
use App\Models\Slide;
use App\Models\User;
use App\Services\SlideService;
use App\Support\TimezoneOptions;
use App\Templates\Template;
use App\Templates\TemplateRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SlideController extends Controller
{
    public function __construct(
        private readonly SlideService $slides,
        private readonly TemplateRegistry $templates,
    ) {}

    public function index(Request $request): Response
    {
        $slides = $request->user()->slides()
            ->with('playlistItems.playlist:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Slide $slide): array => [
                'id' => $slide->sqid,
                'name' => $slide->name,
                'template' => $slide->template,
                'template_name' => $slide->templateDefinition()->name(),
                'summary' => $slide->templateDefinition()->summary($slide->settings),
                'used_in' => $slide->playlistItems
                    ->map(fn (PlaylistItem $item): string => $item->playlist->name)
                    ->unique()
                    ->sort()
                    ->values(),
            ]);

        return Inertia::render('Slides/Index', ['slides' => $slides]);
    }

    /**
     * Step 1 without ?template=: pick a template. Step 2 with it: fill in its settings.
     */
    public function create(Request $request): Response
    {
        $key = $request->string('template')->value();

        if (! $this->templates->has($key)) {
            return Inertia::render('Slides/ChooseTemplate', [
                'templates' => array_values(array_map(
                    fn (Template $template): array => $this->presentTemplate($template),
                    $this->templates->all(),
                )),
            ]);
        }

        $template = $this->templates->get($key);

        return Inertia::render('Slides/Create', [
            'template' => $this->presentTemplate($template),
            'settings' => $template->presentSettings($template->defaults()),
            'newsSources' => $this->newsSources($request->user()),
            'timezones' => TimezoneOptions::grouped(),
        ]);
    }

    public function store(SlideRequest $request): RedirectResponse
    {
        $template = $this->templates->get($request->validated('template'));

        $slide = $this->slides->create(
            $request->user(),
            $request->validated('name'),
            $template->key(),
            $template->normalizeInput($request->validated('settings')),
        );

        return to_route('slides.index')->with('success', "Added \"{$slide->name}\".");
    }

    public function edit(Request $request, Slide $slide): Response
    {
        $this->authorize('update', $slide);

        $template = $slide->templateDefinition();

        return Inertia::render('Slides/Edit', [
            'slide' => [
                'id' => $slide->sqid,
                'name' => $slide->name,
                'used_in' => $this->slides->playlistsUsing($slide)->pluck('name'),
            ],
            'template' => $this->presentTemplate($template),
            'settings' => $template->presentSettings($slide->settings),
            'newsSources' => $this->newsSources($request->user()),
            'timezones' => TimezoneOptions::grouped(),
        ]);
    }

    public function update(SlideRequest $request, Slide $slide): RedirectResponse
    {
        $template = $slide->templateDefinition();

        $this->slides->update(
            $slide,
            $request->validated('name'),
            $template->normalizeInput($request->validated('settings')),
        );

        return to_route('slides.index')->with('success', "Saved \"{$slide->name}\".");
    }

    public function destroy(Slide $slide): RedirectResponse
    {
        $this->authorize('delete', $slide);

        $this->slides->delete($slide);

        return to_route('slides.index')->with('success', "Deleted \"{$slide->name}\". You can restore it from Recently deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function presentTemplate(Template $template): array
    {
        return [
            'key' => $template->key(),
            'name' => $template->name(),
            'description' => $template->description(),
            'version' => $template->version(),
        ];
    }

    /**
     * The user's news sources, for the news template's checklist.
     *
     * @return list<array{id: string, name: string, accent_color: string}>
     */
    private function newsSources(User $user): array
    {
        return $user->newsSources()
            ->orderBy('name')
            ->get()
            ->map(fn (NewsSource $source): array => [
                'id' => $source->sqid,
                'name' => $source->name,
                'accent_color' => $source->accent_color,
            ])
            ->all();
    }
}
