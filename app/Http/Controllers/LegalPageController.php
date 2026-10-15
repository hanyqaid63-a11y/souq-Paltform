<?php

namespace App\Http\Controllers;

use App\Support\LegalPages;
use App\Support\LegalPageSanitizer;
use Illuminate\View\View;

class LegalPageController extends Controller
{
    public function show(string $slug, LegalPages $legalPages, LegalPageSanitizer $sanitizer): View
    {
        abort_unless(in_array($slug, ['terms', 'privacy'], true), 404);

        $page = $legalPages->published($slug);
        abort_if($page === null, 404);

        $content = $sanitizer->sanitize($page->content);

        return view('legal.show', [
            'page' => $page,
            'content' => $content,
            'tableOfContents' => $sanitizer->tableOfContents($content),
        ]);
    }
}
