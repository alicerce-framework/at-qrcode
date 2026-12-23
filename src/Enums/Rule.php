<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Enums;

enum Rule: string
{
    case MalformedField = 'malformed_field';
    case UnknownField = 'unknown_field';
    case RepeatedField = 'repeated_field';
    case FieldOutOfOrder = 'field_out_of_order';
    case MissingField = 'missing_field';
    case EmptyField = 'empty_field';
    case ValueTooLong = 'value_too_long';
    case SeparatorInValue = 'separator_in_value';
    case InvalidAmount = 'invalid_amount';
    case InvalidIssuerTaxNumber = 'invalid_issuer_tax_number';
    case InvalidCustomerTaxNumber = 'invalid_customer_tax_number';
    case InvalidCountry = 'invalid_country';
    case InvalidDocumentType = 'invalid_document_type';
    case InvalidDocumentStatus = 'invalid_document_status';
    case InvalidDate = 'invalid_date';
    case InvalidDocumentNumber = 'invalid_document_number';
    case InvalidAtcud = 'invalid_atcud';
    case InvalidFiscalSpace = 'invalid_fiscal_space';
    case RepeatedFiscalSpace = 'repeated_fiscal_space';
    case MissingFiscalSpace = 'missing_fiscal_space';
    case FiscalSpaceRequired = 'fiscal_space_required';
    case AmountsWithoutFiscalSpace = 'amounts_without_fiscal_space';
    case InvalidHashCharacters = 'invalid_hash_characters';
    case InvalidCertificateNumber = 'invalid_certificate_number';
    case CancelledStatus = 'cancelled_status';
    case AtcudNotAssigned = 'atcud_not_assigned';
    case AtcudNumberMismatch = 'atcud_number_mismatch';
    case ZeroAmount = 'zero_amount';
    case NegativeAmount = 'negative_amount';
    case TaxTotalMismatch = 'tax_total_mismatch';
    case GrossTotalMismatch = 'gross_total_mismatch';

    public function severity(): Severity
    {
        return match ($this) {
            self::CancelledStatus,
            self::AtcudNotAssigned,
            self::AtcudNumberMismatch,
            self::ZeroAmount,
            self::NegativeAmount,
            self::InvalidCustomerTaxNumber,
            self::TaxTotalMismatch,
            self::GrossTotalMismatch => Severity::Warning,
            default => Severity::Error,
        };
    }
}
