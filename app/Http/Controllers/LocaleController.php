<?php

namespace App\Http\Controllers;

use App\Support\Localization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * GET /locale/{locale} (name locale.switch): the "বাংলা / English" toggle.
 * Remembers the choice (session, cookie, user/admin column) and goes back to the same page.
 */
class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        Localization::persist($request, $locale);
        Localization::apply($locale);

        return redirect()->to($this->backUrl($request));
    }

    /** Same-host referrer (or the session's previous URL) without a stale ?lang=; else the home page. */
    private function backUrl(Request $request): string
    {
        foreach ([$request->headers->get('referer'), $request->session()->previousUrl()] as $candidate) {
            if (! is_string($candidate) || $candidate === '') {
                continue;
            }

            // A relative "/path" means this host; "//host" (protocol-relative) and other forms must name it.
            if (str_starts_with($candidate, '/') && ! str_starts_with($candidate, '//') && ! str_contains($candidate, '\\')) {
                $candidate = $request->getSchemeAndHttpHost().$candidate;
            }

            $parts = parse_url($candidate);
            if ($parts === false || ! isset($parts['host']) || strcasecmp($parts['host'], $request->getHost()) !== 0) {
                continue;
            }

            if (isset($parts['scheme']) && ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
                continue;
            }

            $path = $parts['path'] ?? '/';
            if (str_starts_with(ltrim($path, '/'), 'locale/')) {
                continue;
            }

            parse_str($parts['query'] ?? '', $query);
            unset($query[Localization::QUERY]);

            $origin = ($parts['scheme'] ?? $request->getScheme()).'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

            return $origin.$path.($query !== [] ? '?'.http_build_query($query) : '').(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
        }

        return route('home');
    }
}
