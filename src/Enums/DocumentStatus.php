<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Enums;

enum DocumentStatus: string
{
    case Normal = 'N';
    case SelfBilled = 'S';
    case ThirdParty = 'T';
    case Cancelled = 'A';
    case Summary = 'R';
    case Billed = 'F';
}
