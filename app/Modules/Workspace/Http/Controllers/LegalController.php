<?php

namespace App\Modules\Workspace\Http\Controllers;

use App\Modules\Workspace\Models\Workspace;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Public pages with the texts the operator enters in the workspace settings. */
class LegalController
{
    public function privacy(): View
    {
        return $this->page(__('Privacy policy'), Workspace::current()->privacy_policy);
    }

    public function terms(): View
    {
        return $this->page(__('Terms of use'), Workspace::current()->terms_of_use);
    }

    private function page(string $title, ?string $markdown): View
    {
        abort_if(blank($markdown), 404);

        return view('legal', [
            'title' => $title,
            'html' => Str::markdown((string) $markdown, ['html_input' => 'escape', 'allow_unsafe_links' => false, 'max_nesting_level' => 50]),
        ]);
    }
}
