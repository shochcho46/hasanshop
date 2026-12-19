<?php

namespace Modules\User\Http\Requests\Api;

use Modules\User\Http\Requests\AddressRequest;

/**
 * POST / PUT api/v1/addresses: label (Home|Office|Other), recipient_name, phone (BD mobile),
 * address_line, optional area, city, zone (inside_dhaka|outside_dhaka) and is_default.
 */
class ApiAddressRequest extends AddressRequest {}
