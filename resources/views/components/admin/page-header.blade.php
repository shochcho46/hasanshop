{{--
    <x-admin.page-header title="Orders" subtitle="..." :breadcrumbs="['Orders' => null]">
        <x-slot:actions> buttons </x-slot:actions>
    </x-admin.page-header>
    breadcrumbs: label => url (null for the current page). "Dashboard" is prepended automatically.
--}}
@props(['title', 'subtitle' => null, 'breadcrumbs' => [], 'actions' => null])

<div class="app-content-header">
    <div class="container-fluid">
        <div {{ $attributes->class(['page-header']) }}>
            <div class="min-w-0">
                @if ($breadcrumbs !== [])
                    <nav aria-label="{{ __('admin::components.breadcrumb') }}">
                        <ol class="breadcrumb mb-1">
                            @if (Route::has('admin.dashboard') && auth('admin')->user()?->can('dashboard.view'))
                                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('admin::components.dashboard') }}</a></li>
                            @endif
                            @foreach ($breadcrumbs as $label => $url)
                                @if ($url && ! $loop->last)
                                    <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                                @elseif (! $loop->last)
                                    <li class="breadcrumb-item">{{ $label }}</li>
                                @else
                                    <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
                                @endif
                            @endforeach
                        </ol>
                    </nav>
                @endif
                <h1 class="page-title">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="page-subtitle">{{ $subtitle }}</p>
                @endif
            </div>
            @if ($actions && trim($actions) !== '')
                <div class="page-actions">{{ $actions }}</div>
            @endif
        </div>
    </div>
</div>
