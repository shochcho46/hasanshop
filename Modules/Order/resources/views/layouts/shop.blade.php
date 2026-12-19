{{--
    Checkout / success / tracking / payment pages. Phase 10: now a thin wrapper over the storefront layout
    (storefront::layouts.shop). Child views keep using @section('title'), @section('content') and @push('scripts').
    `page--flow` styles the simple markup (card, btn, notice, errors, badge, totals) used by the payment page.
--}}
@extends('storefront::layouts.shop')

@section('main_class', 'page page--flow')
@push('meta')<meta name="robots" content="noindex">@endpush
