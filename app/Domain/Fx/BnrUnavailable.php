<?php

namespace App\Domain\Fx;

use RuntimeException;
use Throwable;

/** BNR did not answer in time, answered with an error, or sent a file that cannot be read. */
final class BnrUnavailable extends RuntimeException
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self("BNR rates unavailable: {$reason}.", 0, $previous);
    }
}
