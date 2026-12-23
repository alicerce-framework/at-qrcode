<?php

declare(strict_types = 1);

use Alicerce\AtQrCode\HashCharacters;

test('The printed characters are the 1st, 11th, 21st and 31st of the hash', function (): void {
    expect(HashCharacters::fromHash(hash: 'A123456789B123456789C123456789D123456789'))->toBe('ABCD');
});

test('A hash too short to have them is refused', function (): void {
    HashCharacters::fromHash(hash: str_repeat('A', 30));
})->throws(InvalidArgumentException::class);
