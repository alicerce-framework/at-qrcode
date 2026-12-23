<?php

declare(strict_types = 1);

use Alicerce\AtQrCode\Message;
use Alicerce\AtQrCode\Rendering\Renderer;
use Zxing\QrReader;

test('The image reads back as the message', function (string $text): void {
    $png = new Renderer()->png(message: Message::fromString(message: $text), size: 150);

    expect(new QrReader($png, QrReader::SOURCE_TYPE_BLOB)->text())->toBe($text);
})->with(atExamples());

test('The image is never smaller than version 9, the smallest AT allows', function (): void {
    $png = new Renderer()->png(message: Message::fromString(message: 'A:1'), size: 90);

    expect(getimagesizefromstring($png)[0] ?? null)->toBe((53 + 2 * 2) * 2);
});

test('The image can be a data URI', function (): void {
    $renderer = new Renderer();
    $message = Message::fromString(message: SIMPLE_MESSAGE);

    expect($renderer->pngDataUri(message: $message))->toBe('data:image/png;base64,'.base64_encode($renderer->png(message: $message)));
});

test('The image can be an SVG', function (): void {
    $svg = new Renderer()->svg(message: Message::fromString(message: SIMPLE_MESSAGE));

    expect(simplexml_load_string($svg)->getName())->toBe('svg');
});
