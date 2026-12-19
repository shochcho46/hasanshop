<?php

namespace Modules\Setting\Http\Requests;

use Closure;
use Illuminate\Http\UploadedFile;

class UpdateGeneralSettingsRequest extends SettingsFormRequest
{
    public function group(): string
    {
        return 'general';
    }

    protected function fieldRules(): array
    {
        $url = ['nullable', 'string', 'url:http,https', 'max:255'];

        return [
            'store_name' => ['required', 'string', 'max:120'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048', $this->safeSvg(...)],
            'favicon' => ['nullable', 'file', 'mimes:ico,png', 'max:1024'],
            'phone' => ['nullable', 'string', self::PHONE_REGEX],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            // Bangla i18n. "sometimes": older clients that omit the field keep the saved value.
            'default_locale' => ['sometimes', 'required', 'string', 'in:'.implode(',', array_keys(config('app.supported_locales', ['en' => 'English'])))],
            'timezone' => ['required', 'string', 'timezone:all'],
            'site_status' => ['required', 'in:live,maintenance'],
            'facebook' => $url,
            'instagram' => $url,
            'youtube' => $url,
            'tiktok' => $url,
            'hero_title' => ['nullable', 'string', 'max:150'],
            'hero_subtitle' => ['nullable', 'string', 'max:300'],
            'hero_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'announcement_text' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * Phase 13 hardening: an SVG is served from the public disk, so one carrying a script, an event
     * handler, a javascript: URL or a foreign object would run when the file is opened directly.
     */
    protected function safeSvg(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $isSvg = strtolower((string) $value->getClientOriginalExtension()) === 'svg'
            || str_contains((string) $value->getMimeType(), 'svg');

        if (! $isSvg) {
            return;
        }

        $content = (string) file_get_contents($value->getRealPath());

        if (preg_match('/<\s*script|<\s*foreignObject|\son[a-z]+\s*=|javascript\s*:|<!ENTITY/i', $content) === 1) {
            $fail(__('setting::settings.svg_unsafe'));
        }
    }
}
