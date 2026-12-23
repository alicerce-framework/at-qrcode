<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode;

use InvalidArgumentException;

final class HashCharacters
{
    private const array POSITIONS = [0, 10, 20, 30];

    /**
     * The 1st, 11th, 21st and 31st characters of the hash, as Portaria 363/2010 asks.
     */
    public static function fromHash(string $hash): string
    {
        if (mb_strlen($hash) <= max(self::POSITIONS)) {
            throw new InvalidArgumentException('The hash needs at least 31 characters.');
        }

        return implode('', array_map(
            static fn (int $position): string => mb_substr($hash, $position, 1),
            self::POSITIONS,
        ));
    }
}
