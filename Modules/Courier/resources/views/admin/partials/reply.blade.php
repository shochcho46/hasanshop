{{--
    A courier reply: the error when it failed, otherwise its useful part, plus the raw (redacted) body.
    @include('courier::admin.partials.reply', ['reply' => $reply])
--}}
@if ($reply === null)
    <div class="alert alert-warning mb-0"><i class="bi bi-exclamation-triangle"></i> {{ __('courier::courier.errors.not_configured_api') }}</div>
@elseif (! $reply->ok)
    <div class="alert alert-danger mb-0"><i class="bi bi-x-octagon"></i> {{ $reply->error }}</div>
@else
    @if ($reply->message() && ($showMessage ?? true))
        <p class="small text-body-secondary">{{ $reply->message() }}</p>
    @endif
    @include('courier::admin.partials.data', ['value' => $reply->payload()])
    <details class="mt-3">
        <summary class="small text-body-secondary">{{ __('courier::accounts.data.raw') }}</summary>
        <pre class="bg-body-tertiary p-2 rounded small mb-0">{{ json_encode($reply->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
    </details>
@endif
