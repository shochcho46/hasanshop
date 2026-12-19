{{-- Any other 4xx page without its own view (405, 410...), translated through admin::errors.client_*. --}}
@extends('errors::shell')

@section('title', __('admin::errors.client_title'))
@section('code', isset($exception) ? (string) $exception->getStatusCode() : '400')
@section('heading', __('admin::errors.client_heading'))
@section('text', __('admin::errors.client_text'))
