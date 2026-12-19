<?php

namespace Modules\Admin\View;

use App\Models\Admin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Order\Services\OrderService;
use Modules\Setting\Services\SettingService;
use Throwable;

/**
 * Shared data for the admin chrome (layouts.header, layouts.adminsidebar, layouts.footer):
 * the store brand from settings and the pending-order badge. The
 * values are computed once per request (memoised on the request attributes) even though several
 * partials use them.
 */
class AdminLayoutComposer
{
    private const KEY = 'admin_layout_composer';

    public function compose(View $view): void
    {
        $attributes = request()->attributes;

        if (! $attributes->has(self::KEY)) {
            $attributes->set(self::KEY, ['brand' => $this->brand(), 'pending' => $this->pendingOrdersCount()]);
        }

        $data = $attributes->get(self::KEY);
        $view->with('adminBrand', $data['brand']);
        $view->with('pendingOrdersCount', $data['pending']);
    }

    /** @return array{name: string, logo_url: ?string, initials: string} */
    public function brand(): array
    {
        $name = function_exists('setting') ? (string) setting('general.store_name', config('app.name')) : (string) config('app.name');
        $name = trim($name) !== '' ? $name : (string) config('app.name', 'Store');

        $logo = null;
        if (class_exists(SettingService::class)) {
            try {
                $logo = app(SettingService::class)->fileUrl('general.logo');
            } catch (Throwable) {
                $logo = null;
            }
        }

        $initials = collect(preg_split('/\s+/u', trim($name)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn (string $word): string => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');

        return ['name' => $name, 'logo_url' => $logo, 'initials' => $initials !== '' ? $initials : 'HS'];
    }

    /** Pending orders (all time) for the sidebar badge; 0 when the admin cannot view orders. */
    public function pendingOrdersCount(): int
    {
        $admin = Auth::guard('admin')->user();

        if (! $admin instanceof Admin || ! $admin->can('orders.view') || ! class_exists(OrderService::class)) {
            return 0;
        }

        return (int) (app(OrderService::class)->countsByStatus()['pending'] ?? 0);
    }
}
