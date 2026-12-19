<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\View;
use Throwable;

/**
 * Bangla i18n: which locale a request uses, and how a visitor's choice is remembered.
 *
 * Web priority: ?lang= (persisted) > session('locale') > signed-in user/admin locale
 * > 'locale' cookie > setting('general.default_locale') > config('app.locale').
 * API priority: Accept-Language (bn* => bn, anything else => en) > the default setting.
 *
 * See docs/ai/I18N.md.
 */
class Localization
{
    public const SESSION_KEY = 'locale';

    public const COOKIE = 'locale';

    public const QUERY = 'lang';

    /** One year, in minutes. */
    public const COOKIE_MINUTES = 525600;

    /** @return array<string, string> code => native name */
    public static function supported(): array
    {
        $locales = config('app.supported_locales');

        return is_array($locales) && $locales !== [] ? $locales : ['en' => 'English'];
    }

    public static function isSupported(mixed $locale): bool
    {
        return is_string($locale) && array_key_exists($locale, self::supported());
    }

    /** The default for visitors who have not chosen: the admin setting, else config. */
    public static function default(): string
    {
        try {
            $setting = function_exists('setting') ? setting('general.default_locale') : null;
        } catch (Throwable) {
            $setting = null;
        }

        if (self::isSupported($setting)) {
            return $setting;
        }

        $config = config('app.locale');

        return self::isSupported($config) ? $config : 'en';
    }

    /** Resolve the locale of a web (storefront / admin) request. Does not persist anything. */
    public static function resolveForWeb(Request $request): string
    {
        $query = $request->query(self::QUERY);
        if (self::isSupported($query)) {
            return $query;
        }

        if ($request->hasSession()) {
            $session = $request->session()->get(self::SESSION_KEY);
            if (self::isSupported($session)) {
                return $session;
            }
        }

        $account = self::accountFor($request);
        if ($account !== null && self::isSupported($account->locale ?? null)) {
            return $account->locale;
        }

        $cookie = self::cookieValue($request);
        if (self::isSupported($cookie)) {
            return $cookie;
        }

        return self::default();
    }

    /**
     * Resolve and apply the locale of a request whose exception is being rendered.
     *
     * Unmatched URLs (fallback 404/405) never pass through the web group, so the session is not
     * started, cookies are still encrypted and SetLocale never ran; middleware errors such as a
     * 419 are thrown before SetLocale. This peeks at the visitor's session (read-only, never
     * saved) and decrypts the locale cookie so error pages speak the visitor's language.
     */
    public static function applyForException(Request $request): string
    {
        if ($request->is('api', 'api/*', 'webhooks/*')) {
            $locale = self::resolveForApi($request);
        } else {
            self::peekSession($request);
            $locale = self::resolveForWeb($request);
        }

        self::apply($locale);

        return $locale;
    }

    /** The 'locale' cookie: already decrypted by EncryptCookies, or decrypted here when it has not run. */
    private static function cookieValue(Request $request): ?string
    {
        $value = $request->cookie(self::COOKIE);
        if (self::isSupported($value)) {
            return $value;
        }

        return self::decryptCookie($request, self::COOKIE);
    }

    private static function decryptCookie(Request $request, string $name): ?string
    {
        $raw = $request->cookies->get($name);
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        try {
            $encrypter = app('encrypter');
            $decrypted = $encrypter->decrypt($raw, false);
            $value = CookieValuePrefix::validate($name, $decrypted, $encrypter->getAllKeys());
        } catch (Throwable) {
            return null;
        }

        return is_string($value) ? $value : null;
    }

    /** Attach the visitor's existing session (read-only) to a request that skipped StartSession. */
    private static function peekSession(Request $request): void
    {
        if ($request->hasSession()) {
            return;
        }

        try {
            $id = self::decryptCookie($request, (string) config('session.cookie'));
            if ($id === null) {
                return;
            }

            $session = app('session')->driver();
            $session->setId($id);
            if ($session->getId() !== $id) {
                return; // not a valid session id
            }

            $session->start();
            $request->setLaravelSession($session);
        } catch (Throwable) {
            // No usable session: fall back to the cookie and default.
        }
    }

    /** Resolve the locale of an API request from Accept-Language. */
    public static function resolveForApi(Request $request): string
    {
        $header = trim((string) $request->header('Accept-Language', ''));

        if ($header === '' || $header === '*') {
            return self::default();
        }

        $preferred = $request->getPreferredLanguage(array_keys(self::supported()));

        return self::isSupported($preferred) ? $preferred : (self::isSupported('en') ? 'en' : self::default());
    }

    /** Apply a locale to the app, Carbon and the views. */
    public static function apply(string $locale): void
    {
        if (! self::isSupported($locale)) {
            $locale = self::default();
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);
        Date::setLocale($locale);
        View::share('currentLocale', $locale);
    }

    /**
     * Remember a visitor's explicit choice: session, a one-year cookie, and the locale column
     * of whoever is signed in (customer on the web guard, admin on the admin guard).
     */
    public static function persist(Request $request, string $locale): void
    {
        if (! self::isSupported($locale)) {
            return;
        }

        if ($request->hasSession()) {
            $request->session()->put(self::SESSION_KEY, $locale);
        }

        Cookie::queue(Cookie::make(self::COOKIE, $locale, self::COOKIE_MINUTES, httpOnly: true, sameSite: 'lax'));

        foreach (['web', 'admin'] as $guard) {
            try {
                $account = Auth::guard($guard)->user();
            } catch (Throwable) {
                $account = null;
            }

            if ($account instanceof Model && ($account->getAttribute('locale') !== $locale)) {
                $account->forceFill(['locale' => $locale])->saveQuietly();
            }
        }
    }

    /** The signed-in account whose saved locale applies: the admin on admin pages, else the customer. */
    private static function accountFor(Request $request): ?Authenticatable
    {
        $guards = $request->is('admin', 'admin/*') ? ['admin', 'web'] : ['web'];

        foreach ($guards as $guard) {
            try {
                $user = Auth::guard($guard)->user();
            } catch (Throwable) {
                $user = null;
            }

            if ($user !== null) {
                return $user;
            }
        }

        return null;
    }
}
