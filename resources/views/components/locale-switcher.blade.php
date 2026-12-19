{{--
    Bangla i18n: the "বাংলা / English" toggle. Plain links to route('locale.switch'), so it works without JS.

    <x-locale-switcher />                     both languages, the current one marked (aria-current)
    <x-locale-switcher variant="toggle" />    only the language you can switch to (compact, e.g. mobile)
    <x-locale-switcher class="ms-2" />        extra classes are merged onto the wrapper

    Style hooks (no CSS ships with the component; each layout styles it):
      .locale-switcher, .locale-switcher__link, .locale-switcher__link.is-active, .locale-switcher__sep
--}}
@props(['variant' => 'both'])

@php
    $locales = \App\Support\Localization::supported();
    $current = app()->getLocale();
    $others = array_diff_key($locales, [$current => true]);
@endphp

@if (count($locales) > 1 && Route::has('locale.switch'))
    <nav {{ $attributes->class(['locale-switcher'])->merge(['aria-label' => __('common.switch_language')]) }}>
        @if ($variant === 'toggle')
            @foreach ($others as $code => $label)
                <a href="{{ route('locale.switch', $code) }}"
                   class="locale-switcher__link"
                   lang="{{ $code }}"
                   hreflang="{{ $code }}"
                   rel="nofollow"
                   title="{{ __('common.switch_to', ['language' => $label]) }}">{{ $label }}</a>
            @endforeach
        @else
            @foreach ($locales as $code => $label)
                @if (! $loop->first)
                    <span class="locale-switcher__sep" aria-hidden="true">/</span>
                @endif
                @if ($code === $current)
                    <span class="locale-switcher__link is-active" lang="{{ $code }}" aria-current="true">{{ $label }}</span>
                @else
                    <a href="{{ route('locale.switch', $code) }}"
                       class="locale-switcher__link"
                       lang="{{ $code }}"
                       hreflang="{{ $code }}"
                       rel="nofollow"
                       title="{{ __('common.switch_to', ['language' => $label]) }}">{{ $label }}</a>
                @endif
            @endforeach
        @endif
    </nav>
@endif
