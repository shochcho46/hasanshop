<?php

namespace Modules\Payment\Support;

/** Send the customer to an external gateway page. */
final class RedirectResult
{
    public function __construct(
        public readonly string $url,
        public readonly ?string $transactionId = null,
    ) {}
}
