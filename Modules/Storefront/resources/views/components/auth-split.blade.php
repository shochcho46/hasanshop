{{-- Split auth layout: aurora art panel + the form card. Mobile shows a compact aurora header above the form. --}}
@props(['title', 'subtitle' => null, 'art' => null])
<section class="auth">
    <div class="auth__art" aria-hidden="true">
        <div class="aurora aurora--panel"><span></span><span></span><span></span><span></span></div>
        <p class="auth__art-text">{{ $art ?? __('storefront::shop.auth_art') }}</p>
    </div>
    <div class="auth__card">
        <h1 class="auth__title">{{ $title }}</h1>
        @if ($subtitle)<p class="auth__sub">{{ $subtitle }}</p>@endif
        {{ $slot }}
    </div>
</section>
