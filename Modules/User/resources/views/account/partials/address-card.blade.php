{{-- @param \Modules\User\Models\CustomerAddress $address; @param bool $actions --}}
@php($labelIcon = $address->label === 'Office' ? 'briefcase' : ($address->label === 'Home' ? 'home' : 'pin'))
<article class="acc-card addr {{ $address->is_default ? 'addr--default' : '' }}" data-tilt>
    <header class="addr__head">
        <span class="addr__icon" aria-hidden="true"><x-storefront::icon :name="$labelIcon" :size="20" /></span>
        <h3 class="addr__label">{{ $address->labelText() }}</h3>
        @if ($address->is_default)
            <span class="spill spill--shipped">{{ __('user::account.addresses.default') }}</span>
        @endif
    </header>
    <address class="addr__body">
        <strong>{{ $address->recipient_name }}</strong>
        <span>{{ $address->phone }}</span>
        <span>{{ $address->fullAddress() }}</span>
        @if ($address->zoneLabel())
            <span class="muted">{{ $address->zoneLabel() }}</span>
        @endif
    </address>
    @if ($actions ?? false)
        <footer class="addr__actions">
            <a href="{{ route('account.addresses.edit', $address) }}" class="btn btn--ghost btn--sm"><x-storefront::icon name="edit" :size="16" /> {{ __('user::account.addresses.edit') }}</a>
            @unless ($address->is_default)
                <form method="POST" action="{{ route('account.addresses.default', $address) }}" data-submit-lock>
                    @csrf
                    <button type="submit" class="btn btn--ghost btn--sm">{{ __('user::account.addresses.make_default') }}</button>
                </form>
            @endunless
            <form method="POST" action="{{ route('account.addresses.destroy', $address) }}" class="addr__delete"
                  onsubmit="return confirm({{ json_encode(__('user::account.addresses.delete_confirm'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }});">
                @csrf
                @method('DELETE')
                <button type="submit" class="linkbtn linkbtn--danger"><x-storefront::icon name="trash" :size="16" /> {{ __('user::account.addresses.delete') }}</button>
            </form>
        </footer>
    @endif
</article>
