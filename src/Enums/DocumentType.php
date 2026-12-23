<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Enums;

enum DocumentType: string
{
    case Invoice = 'FT';
    case SimplifiedInvoice = 'FS';
    case InvoiceReceipt = 'FR';
    case DebitNote = 'ND';
    case CreditNote = 'NC';
    case CashSale = 'VD';
    case SalesTicket = 'TV';
    case ReturnTicket = 'TD';
    case AssetDisposal = 'AA';
    case AssetReturn = 'DA';
    case InsurancePremium = 'RP';
    case InsuranceReversal = 'RE';
    case CoinsurerAllocation = 'CS';
    case LeadCoinsurerAllocation = 'LD';
    case ReinsuranceAccepted = 'RA';
    case DeliveryNote = 'GR';
    case TransportNote = 'GT';
    case OwnAssetsNote = 'GA';
    case ConsignmentNote = 'GC';
    case ReturnNote = 'GD';
    case TableOrder = 'CM';
    case ConsignmentCredit = 'CC';
    case ConsignmentInvoice = 'FC';
    case WorkSheet = 'FO';
    case Order = 'NE';
    case Other = 'OU';
    case Quote = 'OR';
    case Proforma = 'PF';
    case DeliveryConfirmation = 'DC';
    case CashVatReceipt = 'RC';
    case Receipt = 'RG';

    /**
     * The SAF-T tables the type can appear in. The insurance types are in two.
     *
     * @return non-empty-list<DocumentTable>
     */
    public function tables(): array
    {
        return match ($this) {
            self::Invoice,
            self::SimplifiedInvoice,
            self::InvoiceReceipt,
            self::DebitNote,
            self::CreditNote,
            self::CashSale,
            self::SalesTicket,
            self::ReturnTicket,
            self::AssetDisposal,
            self::AssetReturn => [DocumentTable::SalesInvoices],
            self::InsurancePremium,
            self::InsuranceReversal,
            self::CoinsurerAllocation,
            self::LeadCoinsurerAllocation,
            self::ReinsuranceAccepted => [DocumentTable::SalesInvoices, DocumentTable::WorkingDocuments],
            self::DeliveryNote,
            self::TransportNote,
            self::OwnAssetsNote,
            self::ConsignmentNote,
            self::ReturnNote => [DocumentTable::MovementOfGoods],
            self::TableOrder,
            self::ConsignmentCredit,
            self::ConsignmentInvoice,
            self::WorkSheet,
            self::Order,
            self::Other,
            self::Quote,
            self::Proforma,
            self::DeliveryConfirmation => [DocumentTable::WorkingDocuments],
            self::CashVatReceipt,
            self::Receipt => [DocumentTable::Payments],
        };
    }

    public function isSalesInvoice(): bool
    {
        return in_array(DocumentTable::SalesInvoices, $this->tables(), true);
    }

    /**
     * AT lets only documents outside the sales invoices table leave the fiscal space at 0.
     */
    public function allowsNoFiscalSpace(): bool
    {
        return $this->tables() !== [DocumentTable::SalesInvoices];
    }

    public function allowsStatus(DocumentStatus $status): bool
    {
        return array_any(
            $this->tables(),
            static fn (DocumentTable $table): bool => in_array($status, $table->statuses(), true),
        );
    }
}
