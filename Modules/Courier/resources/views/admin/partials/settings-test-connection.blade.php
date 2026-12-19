{{-- Included by setting::admin.edit on the Courier group: Test connection + the webhook URL to set in Steadfast. --}}
<div class="card settings-card shadow-sm mt-4" style="border-radius:14px">
    <div class="card-header"><div class="card-title">{{ __('courier::courier.settings.title') }}</div></div>
    <div class="card-body">
        <p class="small mb-2">{!! __('courier::courier.settings.webhook_help', ['header' => '<code>Authorization: Bearer …</code>']) !!}</p>
        <div class="input-group input-group-sm mb-3">
            <input type="text" class="form-control font-monospace" value="{{ route('webhooks.steadfast') }}" readonly aria-label="{{ __('courier::courier.settings.webhook_url') }}">
        </div>
        <p class="small mb-3"><i class="bi bi-people"></i> {{ __('courier::accounts.accounts.settings_hint') }}
            <a href="{{ route('admin.courier.accounts.index') }}">{{ __('courier::accounts.nav.accounts') }} &rarr;</a></p>
        @can('courier.view')
            <form action="{{ route('admin.courier.test-connection') }}" method="post" class="d-inline" onsubmit="this.querySelector('button').disabled = true;">
                @csrf
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-plug"></i> {{ __('courier::courier.settings.test') }}</button>
            </form>
            <span class="small text-body-secondary ms-2">{{ __('courier::courier.settings.test_help') }}</span>
        @endcan
    </div>
</div>
