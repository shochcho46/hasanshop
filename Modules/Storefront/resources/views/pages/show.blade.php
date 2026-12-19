@extends('storefront::layouts.shop')

@section('title', $page['title'])
@section('page', 'static')

@section('content')
    <section class="listing-hero listing-hero--slim">
        <div class="aurora aurora--soft" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
        <div class="wrap">
            <x-storefront::breadcrumbs :items="[$page['title'] => null]" />
            <h1 class="listing-hero__title" data-split>{{ $page['title'] }}</h1>
        </div>
    </section>
    <article class="section wrap prose prose--page" data-reveal>
        @foreach ($page['paragraphs'] as $paragraph)
            <p>{!! nl2br(e($paragraph)) !!}</p>
        @endforeach
    </article>
@endsection
