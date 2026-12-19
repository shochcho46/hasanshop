@php
    $faviconUrl = $faviconUrl ?? (
        class_exists(\Modules\Setting\Services\SettingService::class)
            ? app(\Modules\Setting\Services\SettingService::class)->fileUrl('general.favicon')
            : null
    );
    $faviconFallback = $faviconFallback ?? 'favicon.ico';
@endphp
<link rel="icon" href="{{ $faviconUrl ?: asset($faviconFallback) }}">
