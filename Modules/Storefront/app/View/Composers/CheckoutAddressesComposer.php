<?php

namespace Modules\Storefront\View\Composers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\User\Services\AddressService;

/**
 * Adds the logged-in customer's saved addresses to the checkout page so they can pick one.
 * Picking only fills the normal form fields; the server validates the submitted values as usual.
 */
class CheckoutAddressesComposer
{
    public function __construct(private readonly Request $request, private readonly AddressService $addresses) {}

    public function compose(View $view): void
    {
        $user = $this->request->user('web');

        $view->with('savedAddresses', $user instanceof User
            ? $this->addresses->listFor($user)->map(fn ($address) => [
                'id' => $address->id,
                'label' => $address->label ?: __('storefront::shop.address_default_label'),
                'name' => $address->recipient_name,
                'phone' => $address->phone,
                'address' => $address->fullAddress(),
                'zone' => $address->zone,
                'is_default' => (bool) $address->is_default,
            ])->values()->all()
            : []);
    }
}
