{{-- 503 error page (Bangla i18n): standalone, translated through admin::errors.unavailable_*. --}}
@extends('errors::shell')

@section('title', __('admin::errors.unavailable_title'))
@section('code', '503')
@section('heading', __('admin::errors.unavailable_heading'))
@section('text', __('admin::errors.unavailable_text'))
