<?php

namespace Modules\User\Http\Requests\Api;

use Modules\User\Http\Requests\UpdateProfileRequest;

/** PUT api/v1/profile: name and email (the phone changes only through OTP re-verification). */
class ApiUpdateProfileRequest extends UpdateProfileRequest {}
