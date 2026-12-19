<?php

namespace Modules\Storefront\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Modules\Storefront\Support\StaticPages;

/** Policy pages (/page/{slug}); the text is edited in admin → Settings → Pages. */
class PageController extends Controller
{
    public function show(string $slug): View
    {
        $page = StaticPages::find($slug) ?? abort(404);

        abort_if($page['paragraphs'] === [], 404);

        return view('storefront::pages.show', ['page' => $page]);
    }
}
