<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode;

use Alicerce\AtQrCode\Enums\VatCategory;

final readonly class TaxLine
{
    /**
     * Amounts are in cents.
     */
    public function __construct(
        public VatCategory $category,
        public int $base,
        public int $tax = 0,
        public string $fiscalSpace = 'PT',
    ) {
    }
}
