<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Enums;

enum DocumentTable
{
    case SalesInvoices;
    case MovementOfGoods;
    case WorkingDocuments;
    case Payments;

    /**
     * @return list<DocumentStatus>
     */
    public function statuses(): array
    {
        return match ($this) {
            self::SalesInvoices => [
                DocumentStatus::Normal,
                DocumentStatus::SelfBilled,
                DocumentStatus::Cancelled,
                DocumentStatus::Summary,
                DocumentStatus::Billed,
            ],
            self::MovementOfGoods => [
                DocumentStatus::Normal,
                DocumentStatus::ThirdParty,
                DocumentStatus::Cancelled,
                DocumentStatus::Billed,
                DocumentStatus::Summary,
            ],
            self::WorkingDocuments => [
                DocumentStatus::Normal,
                DocumentStatus::Cancelled,
                DocumentStatus::Billed,
            ],
            self::Payments => [
                DocumentStatus::Normal,
                DocumentStatus::Cancelled,
            ],
        };
    }
}
