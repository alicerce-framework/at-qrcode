<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Support;

final class TaxNumber
{
    /**
     * Whether it is nine digits long and its last digit is the right check digit.
     */
    public static function isValid(string $taxNumber): bool
    {
        if (preg_match('/\A[0-9]{9}\z/', $taxNumber) !== 1) {
            return false;
        }

        $sum = 0;

        for ($position = 0; $position < 8; $position++) {
            $sum += (int) $taxNumber[$position] * (9 - $position);
        }

        $remainder = $sum % 11;

        return (int) $taxNumber[8] === ($remainder < 2 ? 0 : 11 - $remainder);
    }
}
