{{-- 419 Page Expired (stale CSRF token), translated through admin::errors.expired_*. --}}
@extends('errors::shell')

@section('title', __('admin::errors.expired_title'))
@section('code', '419')
@section('heading', __('admin::errors.expired_heading'))
@section('text', __('admin::errors.expired_text'))

@section('actions')
    @php($back = url()->previous())
    <a class="btn" href="{{ $back !== url()->current() ? $back : url('/') }}">{{ __('admin::errors.go_back') }}</a>
    <a class="btn btn--ghost" href="{{ url('/') }}">{{ __('admin::errors.back_home') }}</a>
@endsection
