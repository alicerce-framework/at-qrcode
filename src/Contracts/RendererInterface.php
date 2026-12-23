<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Contracts;

use Alicerce\AtQrCode\Message;

interface RendererInterface
{
    public function png(Message $message, int $size = 120): string;

    public function pngDataUri(Message $message, int $size = 120): string;

    public function svg(Message $message, int $size = 120): string;
}
