<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.meta')
    @include('layouts.css')
    @stack('custome-css')
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary admin-body">
    <a href="#main-content" class="skip-link">{{ __('admin::layout.skip_to_content') }}</a>
    <div class="page-loader-bar" data-page-loader aria-hidden="true"></div>
    <div class="app-wrapper">
        @include('layouts.header')

        @if (Auth::guard('admin')->check())
            @include('layouts.adminsidebar')
        @elseif (Auth::guard('web')->check())
            @include('layouts.sidebar')
        @endif

        <main class="app-main" id="main-content" tabindex="-1">
            @yield('content')
        </main>

        @include('layouts.footer')
    </div>
    @include('layouts.js')
    @stack('custome-js')
</body>
</html>
