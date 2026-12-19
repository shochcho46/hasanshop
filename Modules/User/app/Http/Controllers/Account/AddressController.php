<?php

namespace Modules\User\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\User\Http\Requests\AddressRequest;
use Modules\User\Models\CustomerAddress;
use Modules\User\Services\AddressService;

class AddressController extends Controller
{
    public function __construct(private readonly AddressService $addresses) {}

    public function index(Request $request): View
    {
        return view('user::account.addresses.index', [
            'addresses' => $this->addresses->listFor($request->user()),
        ]);
    }

    public function create(): View
    {
        return view('user::account.addresses.form', [
            'address' => new CustomerAddress(['label' => 'Home']),
        ]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $this->addresses->create($request->user(), $request->validated());

        return redirect()->route('account.addresses.index')
            ->with(['message' => __('user::account.flash.address_saved'), 'alert-type' => 'success']);
    }

    public function edit(CustomerAddress $address): View
    {
        $this->authorize('update', $address);

        return view('user::account.addresses.form', ['address' => $address]);
    }

    public function update(AddressRequest $request, CustomerAddress $address): RedirectResponse
    {
        $this->authorize('update', $address);

        $this->addresses->update($request->user(), $address, $request->validated());

        return redirect()->route('account.addresses.index')
            ->with(['message' => __('user::account.flash.address_updated'), 'alert-type' => 'success']);
    }

    public function makeDefault(Request $request, CustomerAddress $address): RedirectResponse
    {
        $this->authorize('update', $address);

        $this->addresses->setDefault($request->user(), $address);

        return redirect()->route('account.addresses.index')
            ->with(['message' => __('user::account.flash.default_updated'), 'alert-type' => 'success']);
    }

    public function destroy(Request $request, CustomerAddress $address): RedirectResponse
    {
        $this->authorize('delete', $address);

        $this->addresses->delete($request->user(), $address);

        return redirect()->route('account.addresses.index')
            ->with(['message' => __('user::account.flash.address_deleted'), 'alert-type' => 'success']);
    }
}
