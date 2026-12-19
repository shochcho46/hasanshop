{{-- 403 error page (Bangla i18n): standalone, translated through admin::errors.forbidden_*. --}}
@extends('errors::shell')

@section('title', __('admin::errors.forbidden_title'))
@section('code', '403')
@section('heading', __('admin::errors.forbidden_heading'))
@section('text', __('admin::errors.forbidden_text'))
