{{-- Shared "view response" modal. Buttons carry data-courier-response="{url}" (JSON from admin.courier.show). --}}
@once
<div class="modal fade" id="courierResponseModal" tabindex="-1" aria-labelledby="courierResponseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:14px">
            <div class="modal-header">
                <h5 class="modal-title" id="courierResponseModalLabel">{{ __('courier::courier.modal.title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('courier::courier.modal.close') }}"></button>
            </div>
            <div class="modal-body">
                <p class="small text-body-secondary mb-2">{{ __('courier::courier.show.redacted') }}</p>
                <div data-courier-modal-status class="small mb-2"></div>
                <h6>{{ __('courier::courier.show.request') }}</h6>
                <pre class="bg-body-tertiary p-2 rounded small" data-courier-modal-request style="max-height:240px;overflow:auto"></pre>
                <h6>{{ __('courier::courier.show.response') }}</h6>
                <pre class="bg-body-tertiary p-2 rounded small" data-courier-modal-response style="max-height:240px;overflow:auto"></pre>
                <h6>{{ __('courier::courier.show.history') }}</h6>
                <ul class="list-unstyled small mb-0" data-courier-modal-logs></ul>
            </div>
        </div>
    </div>
</div>

@php($courierModalI18n = ['loading' => __('courier::courier.modal.loading'), 'courier' => __('courier::courier.modal.courier'), 'nothing' => __('courier::courier.show.nothing_stored'), 'noHistory' => __('courier::courier.show.no_history'), 'error' => __('courier::courier.modal.load_error')])
@push('custome-js')
<script>
    (function () {
        var i18n = @json($courierModalI18n);
        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-courier-response]');
            if (!button) { return; }
            var modal = document.getElementById('courierResponseModal');
            var set = function (selector, text) { modal.querySelector(selector).textContent = text; };
            set('[data-courier-modal-status]', i18n.loading);
            set('[data-courier-modal-request]', '');
            set('[data-courier-modal-response]', '');
            modal.querySelector('[data-courier-modal-logs]').replaceChildren();

            fetch(button.getAttribute('data-courier-response'), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
                .then(function (json) {
                    var d = json.data || {};
                    set('[data-courier-modal-status]', (d.order_number || '') + ' · ' + (d.status || '') + ' · ' + i18n.courier + ': ' + (d.courier_status || '—'));
                    set('[data-courier-modal-request]', d.request ? JSON.stringify(d.request, null, 2) : i18n.nothing);
                    set('[data-courier-modal-response]', d.response ? JSON.stringify(d.response, null, 2) : i18n.nothing);
                    var list = modal.querySelector('[data-courier-modal-logs]');
                    (d.logs || []).forEach(function (log) {
                        var li = document.createElement('li');
                        li.className = 'border-bottom py-1';
                        li.textContent = [log.at, log.source, log.status || '', log.message || ''].filter(Boolean).join(' · ');
                        list.appendChild(li);
                    });
                    if (!(d.logs || []).length) { list.textContent = i18n.noHistory; }
                })
                .catch(function () { set('[data-courier-modal-status]', i18n.error); });
        });

        // Disable submit buttons while a courier request is being sent (no double booking clicks).
        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (!form.matches('[data-courier-submit]')) { return; }
            form.querySelectorAll('button[type=submit]').forEach(function (b) {
                b.disabled = true;
                if (b.dataset.busyText) { b.textContent = b.dataset.busyText; }
            });
        });
    })();
</script>
@endpush
@endonce
