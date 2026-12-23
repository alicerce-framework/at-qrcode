<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Exceptions;

use Alicerce\AtQrCode\Validation\Issue;
use Alicerce\AtQrCode\Validation\ValidationResult;
use RuntimeException;

final class InvalidQrCodeException extends RuntimeException
{
    public function __construct(public readonly ValidationResult $result)
    {
        parent::__construct('The QR code would break AT\'s specification: '.implode(' ', array_map(
            static fn (Issue $issue): string => $issue->message,
            $result->errors(),
        )));
    }
}
