<?php

namespace Modules\Courier\Enums;

/** Where a courier_status_logs row came from. */
enum StatusLogSource: string
{
    case Api = 'api';
    case Webhook = 'webhook';
    case Manual = 'manual';

    public function label(): string
    {
        return __('courier::courier.source.'.$this->value);
    }
}
