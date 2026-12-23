<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode;

use Alicerce\AtQrCode\Enums\Field;
use Alicerce\AtQrCode\Enums\FiscalBlock;
use Alicerce\AtQrCode\Enums\VatCategory;
use Alicerce\AtQrCode\Exceptions\InvalidQrCodeException;
use Alicerce\AtQrCode\Support\Amount;
use InvalidArgumentException;

final readonly class Generator
{
    private const array NATIONAL_FISCAL_SPACES = ['PT', 'PT-AC', 'PT-MA'];

    public function __construct(
        private Validator $validator = new Validator(),
    ) {
    }

    /**
     * @throws InvalidQrCodeException when the message would break AT's specification
     */
    public function generate(QrCodeData $data): Message
    {
        $values = [
            Field::IssuerTaxNumber->value => $data->issuerTaxNumber,
            Field::CustomerTaxNumber->value => $data->customerTaxNumber,
            Field::CustomerCountry->value => $data->customerCountry,
            Field::DocumentType->value => $data->documentType->value,
            Field::DocumentStatus->value => $data->documentStatus->value,
            Field::DocumentDate->value => $data->documentDate->format('Ymd'),
            Field::DocumentNumber->value => $data->documentNumber,
            Field::Atcud->value => $data->atcud,
            ...$this->fiscalBlocks($data),
        ];

        $notSubject = $this->notSubject($data);

        if ($notSubject > 0) {
            $values[Field::NotSubject->value] = Amount::format($notSubject);
        }

        if ($data->stampDuty > 0) {
            $values[Field::StampDuty->value] = Amount::format($data->stampDuty);
        }

        $values[Field::TaxTotal->value] = Amount::format($data->taxTotal);
        $values[Field::GrossTotal->value] = Amount::format($data->grossTotal);

        if ($data->withholding > 0) {
            $values[Field::Withholding->value] = Amount::format($data->withholding);
        }

        $values[Field::HashCharacters->value] = $data->hashCharacters;
        $values[Field::CertificateNumber->value] = $data->certificateNumber;

        if ($data->otherInformation !== null) {
            $values[Field::OtherInformation->value] = $data->otherInformation;
        }

        $fields = [];

        foreach ($values as $code => $value) {
            $fields[] = new MessageField(code: $code, value: $value);
        }

        $message = new Message(fields: $fields);
        $result = $this->validator->validate(message: $message);

        if (! $result->isValid()) {
            throw new InvalidQrCodeException(result: $result);
        }

        return $message;
    }

    /**
     * @return array<string, string>
     */
    private function fiscalBlocks(QrCodeData $data): array
    {
        $spaces = [];

        foreach ($data->taxLines as $line) {
            if (in_array($line->category, [VatCategory::NotSubject, VatCategory::SpecialRegime], true)) {
                continue;
            }

            $category = $line->category->value;
            $spaces[$line->fiscalSpace][$category]['base'] = ($spaces[$line->fiscalSpace][$category]['base'] ?? 0) + $line->base;
            $spaces[$line->fiscalSpace][$category]['tax'] = ($spaces[$line->fiscalSpace][$category]['tax'] ?? 0) + $line->tax;
        }

        if ($spaces === []) {
            return [Field::FirstFiscalSpace->value => $data->documentType->isSalesInvoice()
                ? $data->issuerFiscalSpace
                : FiscalBlock::NO_FISCAL_SPACE];
        }

        if (count($spaces) > count(FiscalBlock::cases())) {
            throw new InvalidArgumentException('A QR code can carry at most three fiscal spaces.');
        }

        $ordered = array_values(array_unique([
            ...array_intersect(self::NATIONAL_FISCAL_SPACES, array_keys($spaces)),
            ...array_keys($spaces),
        ]));

        $values = [];

        foreach ($ordered as $index => $space) {
            $block = FiscalBlock::cases()[$index];
            $values[$block->fiscalSpace()->value] = $space;

            foreach (VatCategory::cases() as $category) {
                $base = $spaces[$space][$category->value]['base'] ?? 0;
                $tax = $spaces[$space][$category->value]['tax'] ?? 0;
                $baseField = $block->base(category: $category);
                $vatField = $block->vat(category: $category);

                if ($baseField !== null && $base !== 0) {
                    $values[$baseField->value] = Amount::format($base);
                }

                if ($vatField !== null && ($base !== 0 || $tax !== 0)) {
                    $values[$vatField->value] = Amount::format($tax);
                }
            }
        }

        return $values;
    }

    /**
     * AT FAQ 4129: special regimes can't show their VAT, so they go in with it included.
     */
    private function notSubject(QrCodeData $data): int
    {
        return array_sum(array_map(static fn (TaxLine $line): int => match ($line->category) {
            VatCategory::NotSubject => $line->base,
            VatCategory::SpecialRegime => $line->base + $line->tax,
            default => 0,
        }, $data->taxLines));
    }
}
