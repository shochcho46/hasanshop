<?php

namespace Modules\Storefront\Support;

/**
 * Policy pages served at /page/{slug}. The text lives in the "pages" settings group (admin → Settings → Pages).
 */
final class StaticPages
{
    /** slug => [settings key, English title]. Display titles come from storefront::shop.pages_titles (Bangla i18n). */
    public const PAGES = [
        'about' => ['key' => 'pages.about', 'title' => 'About us'],
        'privacy' => ['key' => 'pages.privacy', 'title' => 'Privacy policy'],
        'terms' => ['key' => 'pages.terms', 'title' => 'Terms and conditions'],
        'return-policy' => ['key' => 'pages.returns', 'title' => 'Return policy'],
    ];

    /** @return list<string> */
    public static function slugs(): array
    {
        return array_keys(self::PAGES);
    }

    /** @return array{slug: string, title: string, paragraphs: list<string>}|null */
    public static function find(string $slug): ?array
    {
        $page = self::PAGES[$slug] ?? null;

        if ($page === null) {
            return null;
        }

        return [
            'slug' => $slug,
            'title' => self::title($slug),
            'paragraphs' => self::paragraphs((string) setting($page['key'])),
        ];
    }

    /** Pages that have content, for the footer. @return array<string, string> slug => title */
    public static function links(): array
    {
        $links = [];

        foreach (self::PAGES as $slug => $page) {
            if (trim((string) setting($page['key'])) !== '') {
                $links[$slug] = self::title($slug);
            }
        }

        return $links;
    }

    /** The page title in the current locale (falls back to the English title). */
    public static function title(string $slug): string
    {
        $key = 'storefront::shop.pages_titles.'.$slug;
        $title = __($key);

        return $title === $key ? (self::PAGES[$slug]['title'] ?? $slug) : $title;
    }

    /**
     * Plain text → paragraphs (blank lines separate them). Rendered escaped by the view.
     *
     * @return list<string>
     */
    public static function paragraphs(string $text): array
    {
        $parts = preg_split('/\R\s*\R/u', trim(str_replace("\r\n", "\n", $text))) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $p) => $p !== ''));
    }
}
