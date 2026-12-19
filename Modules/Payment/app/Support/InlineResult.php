<?php

namespace Modules\Payment\Support;

/** Nothing to redirect to (e.g. cash on delivery); show a message on our own page. */
final class InlineResult
{
    public function __construct(public readonly string $message) {}
}
