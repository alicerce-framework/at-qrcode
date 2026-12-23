<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Enums;

enum Field: string
{
    case IssuerTaxNumber = 'A';
    case CustomerTaxNumber = 'B';
    case CustomerCountry = 'C';
    case DocumentType = 'D';
    case DocumentStatus = 'E';
    case DocumentDate = 'F';
    case DocumentNumber = 'G';
    case Atcud = 'H';
    case FirstFiscalSpace = 'I1';
    case FirstExemptBase = 'I2';
    case FirstReducedBase = 'I3';
    case FirstReducedVat = 'I4';
    case FirstIntermediateBase = 'I5';
    case FirstIntermediateVat = 'I6';
    case FirstNormalBase = 'I7';
    case FirstNormalVat = 'I8';
    case SecondFiscalSpace = 'J1';
    case SecondExemptBase = 'J2';
    case SecondReducedBase = 'J3';
    case SecondReducedVat = 'J4';
    case SecondIntermediateBase = 'J5';
    case SecondIntermediateVat = 'J6';
    case SecondNormalBase = 'J7';
    case SecondNormalVat = 'J8';
    case ThirdFiscalSpace = 'K1';
    case ThirdExemptBase = 'K2';
    case ThirdReducedBase = 'K3';
    case ThirdReducedVat = 'K4';
    case ThirdIntermediateBase = 'K5';
    case ThirdIntermediateVat = 'K6';
    case ThirdNormalBase = 'K7';
    case ThirdNormalVat = 'K8';
    case NotSubject = 'L';
    case StampDuty = 'M';
    case TaxTotal = 'N';
    case GrossTotal = 'O';
    case Withholding = 'P';
    case HashCharacters = 'Q';
    case CertificateNumber = 'R';
    case OtherInformation = 'S';

    /**
     * Where the field goes in the message, which follows the order of the cases.
     */
    public function position(): int
    {
        return (int) array_search($this, self::cases(), true);
    }

    public function maxLength(): int
    {
        return match ($this) {
            self::DocumentStatus => 1,
            self::DocumentType => 2,
            self::HashCharacters, self::CertificateNumber => 4,
            self::FirstFiscalSpace, self::SecondFiscalSpace, self::ThirdFiscalSpace => 5,
            self::DocumentDate => 8,
            self::IssuerTaxNumber => 9,
            self::CustomerCountry => 12,
            self::CustomerTaxNumber => 30,
            self::DocumentNumber => 60,
            self::OtherInformation => 65,
            self::Atcud => 70,
            default => 16,
        };
    }

    public function isRequired(): bool
    {
        return match ($this) {
            self::IssuerTaxNumber,
            self::CustomerTaxNumber,
            self::CustomerCountry,
            self::DocumentType,
            self::DocumentStatus,
            self::DocumentDate,
            self::DocumentNumber,
            self::Atcud,
            self::FirstFiscalSpace,
            self::TaxTotal,
            self::GrossTotal,
            self::HashCharacters,
            self::CertificateNumber => true,
            default => false,
        };
    }

    public function isAmount(): bool
    {
        return $this->maxLength() === 16;
    }
}
