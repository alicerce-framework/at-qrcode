<?php

declare(strict_types = 1);

use Alicerce\AtQrCode\Enums\Field;

test('The fields are the ones in AT\'s table, in its order, with its lengths', function (): void {
    $block = static fn (string $letter): array => ["{$letter}1" => 5, "{$letter}2" => 16, "{$letter}3" => 16, "{$letter}4" => 16, "{$letter}5" => 16, "{$letter}6" => 16, "{$letter}7" => 16, "{$letter}8" => 16];

    $lengths = [];

    foreach (Field::cases() as $field) {
        $lengths[$field->value] = $field->maxLength();
    }

    expect($lengths)->toBe([
        'A' => 9, 'B' => 30, 'C' => 12, 'D' => 2, 'E' => 1, 'F' => 8, 'G' => 60, 'H' => 70,
        ...$block('I'), ...$block('J'), ...$block('K'),
        'L' => 16, 'M' => 16, 'N' => 16, 'O' => 16, 'P' => 16, 'Q' => 4, 'R' => 4, 'S' => 65,
    ]);
});

test('The fields AT marks with a plus are required', function (): void {
    $required = array_filter(Field::cases(), static fn (Field $field): bool => $field->isRequired());

    expect(array_column($required, 'value'))->toBe(['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I1', 'N', 'O', 'Q', 'R']);
});
