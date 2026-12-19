<?php

namespace Modules\Order\Contracts;

/**
 * Which payment methods checkout may offer right now. The Order module binds
 * Modules\Order\Support\SettingsPaymentMethodResolver with bindIf(); the Payment module (phase 06)
 * replaces it with its gateway registry.
 */
interface PaymentMethodResolver
{
    public function isAvailable(string $method): bool;

    /**
     * Enabled and configured methods, in display order.
     *
     * @return array<string, string> method id => label
     */
    public function available(): array;
}
