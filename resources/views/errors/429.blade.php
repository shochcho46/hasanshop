{{-- 429 error page (Bangla i18n): standalone, translated through admin::errors.too_many_*. --}}
@extends('errors::shell')

@section('title', __('admin::errors.too_many_title'))
@section('code', '429')
@section('heading', __('admin::errors.too_many_heading'))
@section('text', __('admin::errors.too_many_text'))
