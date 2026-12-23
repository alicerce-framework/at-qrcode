<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Exceptions;

use LogicException;

final class MissingImageLibraryException extends LogicException
{
    public function __construct()
    {
        parent::__construct('Drawing the QR code needs chillerlan/php-qrcode. Install it with "composer require chillerlan/php-qrcode".');
    }
}
