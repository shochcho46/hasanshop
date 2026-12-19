<?php

namespace Modules\Report\Exceptions;

use RuntimeException;

/** An expense category that has expenses (including deleted ones) cannot be deleted. */
class ExpenseCategoryInUse extends RuntimeException
{
    public static function for(string $name, int $count): self
    {
        return new self(__('report::expenses.flash.category_in_use', ['name' => $name, 'count' => localized_number($count)]));
    }
}
