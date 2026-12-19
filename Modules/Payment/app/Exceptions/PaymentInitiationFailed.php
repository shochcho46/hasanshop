<?php

namespace Modules\Payment\Exceptions;

use RuntimeException;

/** The gateway session could not be started (not configured, gateway down, rejected request). */
class PaymentInitiationFailed extends RuntimeException {}
