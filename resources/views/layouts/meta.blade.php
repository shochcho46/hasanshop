@php($metaStoreName = function_exists('setting') ? (string) setting('general.store_name', config('app.name')) : config('app.name'))
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0F1222">
@include('layouts.favicon')
<title>{{ trim($__env->yieldContent('title')) !== '' ? trim($__env->yieldContent('title')).' · ' : '' }}{{ __('admin::layout.meta_title', ['store' => $metaStoreName]) }}</title>
