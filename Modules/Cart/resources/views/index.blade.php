{{--
    Cart page, re-skinned by phase 10 (storefront layout). Logic unchanged: the same PATCH/DELETE forms and
    field names; the summary comes from CartService::summary() (re-priced server-side).
    $suggestions (empty cart only) is added by Modules\Storefront\View\Composers\CartSuggestionsComposer.
--}}
@extends('storefront::layouts.shop')

@section('title', __('cart::cart.title'))
@section('page', 'cart')
@push('meta')<meta name="robots" content="noindex">@endpush

@section('content')
    <section class="flow wrap" data-cart-page>
        <header class="flow__head flow-hero has-backdrop">
            <x-storefront::backdrop :orbs="false" />
            <x-storefront::breadcrumbs :items="[__('cart::cart.breadcrumb') => null]" />
            <h1 class="flow__title">{{ __('cart::cart.title') }} @unless ($summary->isEmpty())<span class="flow__count">{{ trans_choice('cart::cart.items_count', $summary->count(), ['count' => localized_number($summary->count())]) }}</span>@endunless</h1>
        </header>

        @if ($errors->any())
            <div class="alert alert--error" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @foreach ($summary->notices as $notice)
            <div class="alert alert--warn" role="status">{{ $notice }}</div>
        @endforeach

        @if ($summary->isEmpty())
            <x-storefront::empty-state :title="__('cart::cart.empty_title')" icon="bag" data-enter>
                <p>{{ __('cart::cart.empty_body') }}</p>
                <p><a class="btn btn--primary btn--lg" href="{{ route('shop.index') }}">{{ __('cart::cart.start_shopping') }}</a></p>
            </x-storefront::empty-state>

            @if (($suggestions ?? collect())->isNotEmpty())
                <section class="section" aria-labelledby="suggest-title">
                    <x-storefront::section-heading :eyebrow="__('cart::cart.popular_now')" :title="__('cart::cart.you_might_like')" id="suggest-title" :href="route('shop.index')" />
                    <div class="grid grid--4" data-stagger>
                        @foreach ($suggestions as $product)
                            <x-storefront::product-card :product="$product" />
                        @endforeach
                    </div>
                </section>
            @endif
        @else
            <div class="flow__grid">
                <ul class="lines" aria-label="{{ __('cart::cart.items_in_cart') }}" data-enter="children">
                    @foreach ($summary->lines as $line)
                        <li class="line {{ $line->isPurchasable ? '' : 'line--issue' }}">
                            <a class="line__img" href="{{ route('shop.product', $line->product->slug) }}" tabindex="-1" aria-hidden="true">
                                <img src="{{ $line->product->imageUrl('thumb') }}" alt="" width="96" height="96" loading="lazy" decoding="async">
                            </a>
                            <div class="line__main">
                                <h2 class="line__name"><a href="{{ route('shop.product', $line->product->slug) }}">{{ $line->product->tr('name') }}</a></h2>
                                <div class="price price--sm">
                                    <span class="price__now">{{ money($line->unitSelling->toDecimal()) }}</span>
                                    @if ($line->unitDiscount->isPositive())
                                        <s class="price__was">{{ money($line->unitRegular->toDecimal()) }}</s>
                                        <span class="pill pill--deal">-{{ localized_number($line->discountPercentage) }}%</span>
                                    @endif
                                </div>
                                <x-storefront::stock-badge :availability="$line->availability" />
                                @if ($line->issue)
                                    <p class="line__issue" role="alert">{{ $line->issue }}</p>
                                @endif
                            </div>
                            <div class="line__actions">
                                <form method="POST" action="{{ route('shop.cart.items.update', $line->itemId) }}" class="line__qty" data-line-update>
                                    @csrf
                                    @method('PATCH')
                                    <x-storefront::quantity-stepper id="qty-{{ $line->itemId }}" :value="$line->quantity" :min="0" :max="max($line->maxQty, $line->quantity)" :label="__('cart::cart.quantity_of', ['name' => $line->product->tr('name')])" />
                                    <button type="submit" class="btn btn--ghost btn--sm" data-line-submit>{{ __('cart::cart.update') }}</button>
                                </form>
                                <p class="line__total">{{ money($line->lineTotal->toDecimal()) }}</p>
                                <form method="POST" action="{{ route('shop.cart.items.destroy', $line->itemId) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="linkbtn" aria-label="{{ __('cart::cart.remove_item', ['name' => $line->product->tr('name')]) }}"><x-storefront::icon name="trash" :size="16" /> {{ __('cart::cart.remove') }}</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <aside class="summary summary--sticky" aria-labelledby="cart-summary-title" data-enter>
                    <h2 id="cart-summary-title" class="summary__title">{{ __('cart::cart.summary') }}</h2>
                    <dl class="sum">
                        <div><dt>{{ __('cart::cart.subtotal') }}</dt><dd data-count="{{ $summary->subtotal->toDecimal() }}">{{ money($summary->subtotal->toDecimal()) }}</dd></div>
                        @if ($summary->discountTotal->isPositive())
                            <div><dt>{{ __('cart::cart.discount') }}</dt><dd class="sum__save">-{{ money($summary->discountTotal->toDecimal()) }}</dd></div>
                        @endif
                        <div><dt>{{ __('cart::cart.items_total') }}</dt><dd data-count="{{ $summary->itemsTotal->toDecimal() }}">{{ money($summary->itemsTotal->toDecimal()) }}</dd></div>
                        <div><dt>{{ __('cart::cart.delivery') }} <small>{{ __('cart::cart.estimate') }}</small></dt><dd>{{ money($summary->deliveryFee->toDecimal()) }}</dd></div>
                        <div class="sum__total"><dt>{{ __('cart::cart.payable') }}</dt><dd data-count="{{ $summary->payable->toDecimal() }}">{{ money($summary->payable->toDecimal()) }}</dd></div>
                    </dl>
                    @if ($summary->discountTotal->isPositive())
                        <p class="savings"><x-storefront::icon name="sparkle" :size="16" /> {{ __('cart::cart.you_save_order', ['amount' => money($summary->discountTotal->toDecimal())]) }}</p>
                    @endif

                    @if (Route::has('shop.checkout') && $summary->canCheckout())
                        <a class="btn btn--primary btn--lg btn--block" href="{{ route('shop.checkout') }}" data-magnetic>{{ __('cart::cart.checkout_total', ['total' => money($summary->payable->toDecimal())]) }}</a>
                    @elseif (! $summary->canCheckout())
                        <p class="alert alert--warn">{{ __('cart::cart.needs_attention') }}</p>
                    @endif
                    <a class="btn btn--ghost btn--block" href="{{ route('shop.index') }}">{{ __('cart::cart.continue_shopping') }}</a>
                    <p class="summary__note">{{ __('cart::cart.fee_note') }}</p>
                </aside>
            </div>
        @endif
    </section>
@endsection
