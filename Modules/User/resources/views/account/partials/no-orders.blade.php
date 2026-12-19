<x-storefront::empty-state :title="__('user::account.orders.empty_title')" icon="bag" class="acc-empty">
    <p>{{ __('user::account.orders.empty_text') }}</p>
    <p><a href="{{ Route::has('shop.index') ? route('shop.index') : url('/') }}" class="btn btn--aurora" data-magnetic>{{ __('user::account.orders.start_shopping') }} <x-storefront::icon name="arrow-right" :size="16" /></a></p>
</x-storefront::empty-state>
