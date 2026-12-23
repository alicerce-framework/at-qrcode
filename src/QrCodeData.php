<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode;

use Alicerce\AtQrCode\Enums\DocumentStatus;
use Alicerce\AtQrCode\Enums\DocumentType;
use DateTimeInterface;

final readonly class QrCodeData
{
    public const string FINAL_CONSUMER = '999999990';

    /**
     * Amounts are in cents.
     *
     * @param list<TaxLine> $taxLines
     */
    public function __construct(
        public string $issuerTaxNumber,
        public DocumentType $documentType,
        public DateTimeInterface $documentDate,
        public string $documentNumber,
        public string $atcud,
        public array $taxLines,
        public int $taxTotal,
        public int $grossTotal,
        public string $hashCharacters,
        public string $certificateNumber,
        public string $customerTaxNumber = self::FINAL_CONSUMER,
        public string $customerCountry = 'PT',
        public DocumentStatus $documentStatus = DocumentStatus::Normal,
        public string $issuerFiscalSpace = 'PT',
        public int $stampDuty = 0,
        public int $withholding = 0,
        public ?string $otherInformation = null,
    ) {
    }
}
