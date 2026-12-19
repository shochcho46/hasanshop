<?php

namespace Modules\Order\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\RedirectResponse;
use Modules\Order\Http\Requests\Admin\StoreOrderNoteRequest;
use Modules\Order\Models\Order;
use Modules\Order\Services\OrderService;

/** Internal (admin-only) notes thread on an order. Never shown to customers. */
class OrderNoteController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function store(StoreOrderNoteRequest $request, Order $order): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        $this->orders->addNote($order, $admin, $request->validated('body'));

        return redirect()->to(route('admin.orders.show', $order).'#order-notes')
            ->with(['message' => __('order::admin.note_added'), 'alert-type' => 'success']);
    }
}
