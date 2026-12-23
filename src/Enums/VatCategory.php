<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Enums;

enum VatCategory: string
{
    case Exempt = 'ISE';
    case Reduced = 'RED';
    case Intermediate = 'INT';
    case Normal = 'NOR';
    case NotSubject = 'NS';
    case SpecialRegime = 'OUT';
}
