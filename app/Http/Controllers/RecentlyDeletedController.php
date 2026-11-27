<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Screen;
use App\Services\RecentlyDeletedService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Recently deleted": restore deleted screens, playlists, slides and sources, or delete
 * them for good. Only ever the signed-in user's own.
 */
final class RecentlyDeletedController extends Controller
{
    public function __construct(
        private readonly RecentlyDeletedService $deleted,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('RecentlyDeleted/Index', [
            'groups' => $this->deleted->list($request->user()),
            'restorableDays' => Screen::RESTORABLE_DAYS,
        ]);
    }

    public function restore(Request $request, string $type, string $id): RedirectResponse
    {
        $model = $this->deleted->find($request->user(), $type, $id);
        $this->deleted->restore($model);

        return back()->with('success', "Restored \"{$model->name}\".");
    }

    public function destroy(Request $request, string $type, string $id): RedirectResponse
    {
        $model = $this->deleted->find($request->user(), $type, $id);
        $this->deleted->deleteForGood($model);

        return back()->with('success', "Deleted \"{$model->name}\" for good.");
    }
}
