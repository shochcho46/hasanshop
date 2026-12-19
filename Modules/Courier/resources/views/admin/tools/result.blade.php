@extends('layouts.app')

@section('content')
<x-admin.page-header :title="$title"
    :breadcrumbs="[__('courier::courier.courier') => route('admin.courier.index'), $breadcrumb => $back, $title => null]" />

<div class="app-content">
    <div class="container-fluid">
        <div class="card shadow-sm" style="border-radius:14px">
            <div class="card-body">
                @include('courier::admin.partials.reply', ['reply' => $reply])
                <a href="{{ $back }}" class="btn btn-sm btn-outline-secondary mt-3">&larr; {{ __('courier::courier.show.back') }}</a>
            </div>
        </div>
    </div>
</div>
@endsection
