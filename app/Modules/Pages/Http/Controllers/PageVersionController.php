<?php

namespace App\Modules\Pages\Http\Controllers;

use App\Modules\Pages\Models\Page;
use App\Modules\Pages\Models\PageVersion;
use App\Modules\Pages\Services\MarkdownRenderer;
use App\Modules\Pages\Services\PageService;
use App\Modules\Pages\Services\VersionDiff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PageVersionController
{
    public function index(Page $page, VersionDiff $diff): View
    {
        Gate::authorize('view', $page);

        $versions = $page->versions()->with('user')->paginate(30);

        // Newest first: each version is compared with the next row, the last row with the first one of the next page.
        $rows = collect($versions->items());
        $older = $rows->isEmpty() ? null : $page->versions()->where('version', '<', $rows->last()->version)->first();
        $changes = [];
        foreach ($rows as $i => $version) {
            $previous = $rows->get($i + 1) ?? $older;
            $changes[$version->version] = $previous ? $diff->counts($previous, $version) : null;
        }

        return view('pages.versions', [
            'page' => $page,
            'space' => $page->space,
            'versions' => $versions,
            'changes' => $changes,
        ]);
    }

    public function show(Page $page, int $version, VersionDiff $diff, MarkdownRenderer $markdown): View
    {
        Gate::authorize('view', $page);

        $current = $this->find($page, $version);
        $previous = $page->versions()->where('version', '<', $version)->first();

        return view('pages.version', [
            'page' => $page,
            'space' => $page->space,
            'version' => $current,
            'previous' => $previous,
            'diff' => $diff->between($previous, $current),
            'html' => $markdown->toHtml($current->content),
        ]);
    }

    public function restore(Request $request, Page $page, int $version, PageService $pages): RedirectResponse
    {
        Gate::authorize('update', $page);

        $pages->restoreVersion($page, $this->find($page, $version), $request->user());

        return redirect()->to($page->url())->with('status', __('Version :version restored.', ['version' => $version]));
    }

    private function find(Page $page, int $version): PageVersion
    {
        /** @var PageVersion */
        return $page->versions()->where('version', $version)->firstOrFail();
    }
}
