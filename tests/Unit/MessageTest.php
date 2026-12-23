<?php

declare(strict_types = 1);

use Alicerce\AtQrCode\Enums\Field;
use Alicerce\AtQrCode\Message;

test('A message turns back into exactly the text it was read from', function (string $text): void {
    expect(Message::fromString(message: $text)->toString())->toBe($text);
})->with([
    ...array_values(atExamples()),
    'SANDBOX:Documento sem validade fiscal',
    '',
    '*',
    'A:1:2**B*A:3',
]);

test('A message gives the value of a field', function (): void {
    $message = Message::fromString(message: atExamples()['transport document']);

    expect($message->value(Field::Atcud))->toBe('GTVX4Y8B-50987')
        ->and($message->value(Field::Withholding))->toBeNull()
    ;
});
