<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Public test documentation. The HTML files in /docs are the single source of truth:
 * edit them in the repo and they ship with the next deploy.
 */
class DocsController extends Controller
{
    /** slug => [file in /docs, title, description]. Only these files can be served. */
    public const DOCS = [
        'phase1-shortlist' => [
            'file' => 'QA_Nexus_Phase1_Shortlist.html',
            'title' => 'Phase 1 Shortlist',
            'description' => '14 test cases to automate by hand: 2–3 per Phase 1 topic, in learning order.',
        ],
        'test-cases' => [
            'file' => 'QA_Nexus_Test_Cases.html',
            'title' => 'Test Case Catalogue',
            'description' => 'All high-priority test cases by module, with learning flags, the manual vs Claude plan and framework notes.',
        ],
    ];

    public function index(): View
    {
        return view('pages.docs.index', ['docs' => self::DOCS]);
    }

    public function show(string $slug): Response
    {
        $doc = self::DOCS[$slug] ?? abort(404);
        $path = base_path('docs/'.$doc['file']);
        abort_unless(is_file($path), 404);

        return response(file_get_contents($path), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
