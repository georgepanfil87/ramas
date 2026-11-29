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
    public static function create(?Throwable $previous = null): self
    {
        return new self('Amount is out of the supported range.', 0, $previous);
    }
}
