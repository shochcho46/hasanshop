{{--
    One reusable confirmation dialog per page. Triggers:
      <button type="button" data-bs-toggle="modal" data-bs-target="#confirmModal"
              data-confirm-url="{{ route(...) }}" data-confirm-method="DELETE"
              data-confirm-title="Delete product?" data-confirm-message="This cannot be undone."
              data-confirm-button="Delete">...</button>
    The global script in layouts/js.blade.php copies those values into the form when it opens.
--}}
@props([
    'id' => 'confirmModal',
    'title' => __('admin::components.confirm_title'),
    'message' => __('admin::components.confirm_message'),
    'button' => __('admin::components.confirm_button'),
    'variant' => 'danger',
    'method' => 'DELETE',
    'action' => '#',
    'icon' => 'bi bi-exclamation-triangle',
])

<div class="modal fade confirm-modal" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Title" aria-hidden="true" data-confirm-modal data-default-method="{{ strtoupper($method) }}">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ $action }}" class="modal-content">
            @csrf
            <input type="hidden" name="_method" value="{{ strtoupper($method) }}">
            <div class="modal-body p-4">
                <div class="d-flex gap-3">
                    <span class="confirm-icon bg-{{ $variant }}-subtle text-{{ $variant }}" aria-hidden="true"><i class="{{ $icon }}"></i></span>
                    <div>
                        <h2 class="h5 mb-1" id="{{ $id }}Title" data-confirm-title>{{ $title }}</h2>
                        <p class="text-body-secondary mb-0" data-confirm-message>{{ $message }}</p>
                        {{ $slot }}
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('admin::components.cancel') }}</button>
                <button type="submit" class="btn btn-{{ $variant }}"><span data-confirm-button-label>{{ $button }}</span></button>
            </div>
        </form>
    </div>
</div>
