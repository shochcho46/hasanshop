<script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.3.0/browser/overlayscrollbars.browser.es6.min.js" integrity="sha256-H2VM7BKda+v2Z4+DRy69uknwxjyDRhszjXFhsL4gD3w=" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha256-whL0tQWoY1Ku1iskqPFvmZ+CHsvmRWx/PIoEvIeWh4I=" crossorigin="anonymous"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.min.js" crossorigin="anonymous"></script>
<script src="{{ asset('bootstrap/js/bootstrap.min.js') }}"></script>
<script src="{{ asset('js/adminlte.js') }}"></script>

{{-- Admin UI behaviour (phase 11): scrollbars, toasts, confirm/delete modals, form loading state,
     responsive tables, tooltips and the top page-loader bar. Plain JS; no build step. --}}
<script>
(function () {
    'use strict';

    var onReady = function (fn) {
        if (document.readyState !== 'loading') { fn(); } else { document.addEventListener('DOMContentLoaded', fn); }
    };

    // Sidebar scrollbars ---------------------------------------------------------------------------
    onReady(function () {
        var sidebarWrapper = document.querySelector('.sidebar-wrapper');
        if (sidebarWrapper && window.OverlayScrollbarsGlobal && OverlayScrollbarsGlobal.OverlayScrollbars) {
            OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
                scrollbars: { theme: 'os-theme-light', autoHide: 'leave', clickScroll: true }
            });
        }
        // Close the off-canvas sidebar after choosing a link on small screens.
        document.querySelectorAll('.app-sidebar .sidebar-menu a.nav-link[href]:not([href="#"])').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth < 992) { document.body.classList.remove('sidebar-open'); document.body.classList.add('sidebar-collapse'); }
            });
        });
    });

    // Toastr ---------------------------------------------------------------------------------------
    if (window.toastr) {
        toastr.options = {
            closeButton: true,
            progressBar: true,
            newestOnTop: true,
            positionClass: 'toast-top-right',
            preventDuplicates: true,
            timeOut: 5000,
            extendedTimeOut: 2000,
            showDuration: 200,
            hideDuration: 200
        };
    }
    @if (Session::has('message'))
        onReady(function () {
            var type = {!! json_encode((string) Session::get('alert-type', 'info'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
            var message = {!! json_encode((string) Session::get('message'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
            if (!window.toastr) { return; }
            if (['success', 'error', 'warning', 'info'].indexOf(type) === -1) { type = 'info'; }
            toastr[type](message);
        });
    @endif

    // Legacy delete modal (components/delete.blade.php): copy the button's data-url into the form.
    onReady(function () {
        document.addEventListener('click', function (event) {
            var button = event.target.closest('.delete-btn');
            if (!button) { return; }
            var form = document.getElementById('deleteForm');
            if (form && button.getAttribute('data-url')) { form.setAttribute('action', button.getAttribute('data-url')); }
        });
    });

    // Admin confirm-modal component: the trigger carries data-confirm-url / -method / -title / -message / -button.
    onReady(function () {
        document.querySelectorAll('[data-confirm-modal]').forEach(function (modal) {
            modal.addEventListener('show.bs.modal', function (event) {
                var trigger = event.relatedTarget;
                if (!trigger) { return; }
                var form = modal.querySelector('form');
                var data = trigger.dataset;
                if (data.confirmUrl) { form.setAttribute('action', data.confirmUrl); }
                var method = (data.confirmMethod || modal.dataset.defaultMethod || 'DELETE').toUpperCase();
                var spoof = form.querySelector('input[name="_method"]');
                if (spoof) { spoof.value = method; }
                if (data.confirmTitle) { modal.querySelector('[data-confirm-title]').textContent = data.confirmTitle; }
                if (data.confirmMessage) { modal.querySelector('[data-confirm-message]').textContent = data.confirmMessage; }
                if (data.confirmButton) { modal.querySelector('[data-confirm-button-label]').textContent = data.confirmButton; }
            });
        });
    });

    // Loading state: disable the submit button and show a spinner while a form submits. ------------
    // Opt out with data-no-loading on the form. The button is disabled on the next tick, after the
    // browser has built the form data, so a named submit button still sends its value.
    var restoreButton = function (button) {
        if (!button || !button.dataset.loadingOriginal) { return; }
        button.innerHTML = button.dataset.loadingOriginal;
        button.disabled = false;
        button.classList.remove('is-loading');
        button.removeAttribute('aria-busy');
        delete button.dataset.loadingOriginal;
    };
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented || form.hasAttribute('data-no-loading')) { return; }
        var submitter = event.submitter || form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]');
        if (!submitter || submitter.dataset.loadingOriginal) { return; }
        submitter.dataset.loadingOriginal = submitter.tagName === 'INPUT' ? submitter.value : submitter.innerHTML;
        if (submitter.tagName === 'BUTTON') {
            var label = submitter.getAttribute('data-loading-text') || submitter.textContent.trim() || {!! json_encode(__('admin::layout.working'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!};
            submitter.innerHTML = '<span class="spinner-border" role="status" aria-hidden="true"></span><span>' + label.replace(/[<>&]/g, '') + '</span>';
        }
        submitter.classList.add('is-loading');
        submitter.setAttribute('aria-busy', 'true');
        window.setTimeout(function () { submitter.disabled = true; }, 0);
        // Downloads (CSV export) and new-tab targets never navigate away: re-enable after a while.
        if (form.target === '_blank' || form.method.toLowerCase() === 'get') {
            window.setTimeout(function () { restoreButton(submitter); }, 4000);
        } else {
            window.setTimeout(function () { restoreButton(submitter); }, 15000);
        }
        var bar = document.querySelector('[data-page-loader]');
        if (bar && form.target !== '_blank') { bar.classList.add('is-active'); }
    });
    // Back/forward cache: never show a stuck spinner.
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('[data-loading-original]').forEach(restoreButton);
        var bar = document.querySelector('[data-page-loader]');
        if (bar) { bar.classList.remove('is-active', 'is-done'); }
    });

    // Tables inside cards scroll horizontally on small screens. ------------------------------------
    onReady(function () {
        document.querySelectorAll('.app-main .card table.table').forEach(function (table) {
            var parent = table.parentElement;
            if (!parent || parent.classList.contains('table-responsive') || parent.classList.contains('table-scroll')) { return; }
            var wrap = document.createElement('div');
            wrap.className = 'table-scroll';
            parent.insertBefore(wrap, table);
            wrap.appendChild(table);
        });
    });

    // Tooltips (data-bs-toggle="tooltip"). ----------------------------------------------------------
    onReady(function () {
        if (!window.bootstrap || !bootstrap.Tooltip) { return; }
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
            bootstrap.Tooltip.getOrCreateInstance(el, { container: 'body' });
        });
    });

    // Page loader bar for normal link navigation inside the admin.
    onReady(function () {
        var bar = document.querySelector('[data-page-loader]');
        if (!bar) { return; }
        document.addEventListener('click', function (event) {
            var link = event.target.closest('a[href]');
            if (!link || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || link.target === '_blank') { return; }
            var href = link.getAttribute('href');
            if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0 || link.hasAttribute('download') || link.dataset.bsToggle) { return; }
            if (/\/(export|invoice|packing-slip|attachment)(\/|\?|$)/.test(href)) { return; }
            bar.classList.add('is-active');
        });
    });
})();
</script>
