<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Support;

final class Amount
{
    public static function format(int $cents): string
    {
        return sprintf('%s%d.%02d', $cents < 0 ? '-' : '', intdiv(abs($cents), 100), abs($cents) % 100);
    }

    /**
     * The amount in cents, or null when it isn't written the way AT asks.
     */
    public static function parse(string $value): ?int
    {
        if (preg_match('/\A-?(0|[1-9][0-9]{0,14})\.[0-9]{2}\z/', $value) !== 1) {
            return null;
        }

        return (int) str_replace('.', '', $value);
    }
}
