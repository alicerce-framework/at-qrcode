<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Enums;

enum Severity: string
{
    case Error = 'error';
    case Warning = 'warning';
}
