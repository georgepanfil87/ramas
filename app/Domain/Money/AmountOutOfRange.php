<?php

namespace App\Domain\Money;

use OverflowException;
use Throwable;

/**
 * An amount does not fit in a 64-bit integer of minor units. The message never contains the value:
 * amounts must not reach the logs (CLAUDE.md §6).
 */
final class AmountOutOfRange extends OverflowException
{
    /**
     * The cause is not chained: brick/math overflow messages quote the computed value, and loggers print
     * previous exceptions too. `$previous` is accepted for the call sites and dropped on purpose.
     */
    public static function create(?Throwable $previous = null): self
    {
        return new self('Amount is out of the supported range.');
    }
}
