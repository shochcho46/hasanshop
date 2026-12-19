<?php

namespace Modules\Product\Enums;

enum InventoryMovementType: string
{
    case Initial = 'initial';
    case Adjustment = 'adjustment';
    case Sale = 'sale';
    case CancelRestore = 'cancel_restore';
    case ReturnRestock = 'return_restock';
    case Correction = 'correction';

    public function label(): string
    {
        return __('product::inventory.movement.'.$this->value);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t) => [$t->value => $t->label()])->all();
    }
}
