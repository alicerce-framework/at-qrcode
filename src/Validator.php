<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode;

use Alicerce\AtQrCode\Enums\DocumentStatus;
use Alicerce\AtQrCode\Enums\DocumentType;
use Alicerce\AtQrCode\Enums\Field;
use Alicerce\AtQrCode\Enums\FiscalBlock;
use Alicerce\AtQrCode\Enums\Rule;
use Alicerce\AtQrCode\Enums\VatCategory;
use Alicerce\AtQrCode\Support\Amount;
use Alicerce\AtQrCode\Support\SaftCountries;
use Alicerce\AtQrCode\Support\TaxNumber;
use Alicerce\AtQrCode\Validation\Issue;
use Alicerce\AtQrCode\Validation\ValidationResult;

final class Validator
{
    public function validate(string | Message $message): ValidationResult
    {
        if (is_string($message)) {
            $message = Message::fromString(message: $message);
        }

        return new ValidationResult(issues: [
            ...$this->structure($message),
            ...$this->values($message),
            ...$this->document($message),
            ...$this->fiscalSpaces($message),
            ...$this->totals($message),
        ]);
    }

    /**
     * @return iterable<Issue>
     */
    private function structure(Message $message): iterable
    {
        $seen = [];
        $lastPosition = -1;

        foreach ($message->fields as $messageField) {
            $code = $messageField->code;

            if ($messageField->value === null) {
                yield $this->issue(Rule::MalformedField, $code, "\"{$code}\" is not a field: a field is a code, a colon and a value.");

                continue;
            }

            $field = $messageField->field();

            if ($field === null) {
                yield $this->issue(Rule::UnknownField, $code, "\"{$code}\" is not one of AT's fields.");

                continue;
            }

            if (isset($seen[$code])) {
                yield $this->issue(Rule::RepeatedField, $code, "Field {$code} appears more than once.");

                continue;
            }

            $seen[$code] = true;

            if ($field->position() < $lastPosition) {
                yield $this->issue(Rule::FieldOutOfOrder, $code, "Field {$code} comes after a field it should come before.");
            }

            $lastPosition = max($lastPosition, $field->position());
        }

        foreach (Field::cases() as $field) {
            if ($field->isRequired() && ! isset($seen[$field->value])) {
                yield $this->issue(Rule::MissingField, $field->value, "Field {$field->value} is required.");
            }
        }
    }

    /**
     * @return iterable<Issue>
     */
    private function values(Message $message): iterable
    {
        foreach ($message->fields as $messageField) {
            $field = $messageField->field();
            $value = $messageField->value;

            if ($field === null || $value === null) {
                continue;
            }

            if ($value === '') {
                yield $this->issue(Rule::EmptyField, $field->value, "Field {$field->value} has no value.");

                continue;
            }

            if (str_contains($value, Message::FIELD_SEPARATOR)) {
                yield $this->issue(Rule::SeparatorInValue, $field->value, "Field {$field->value} can't contain an asterisk.");
            }

            if (mb_strlen($value) > $field->maxLength()) {
                yield $this->issue(Rule::ValueTooLong, $field->value, "Field {$field->value} can have at most {$field->maxLength()} characters.");
            }

            $issue = $field->isAmount()
                ? $this->amount($message, $field, $value)
                : $this->format($message, $field, $value);

            if ($issue instanceof Issue) {
                yield $issue;
            }
        }
    }

    private function amount(Message $message, Field $field, string $value): ?Issue
    {
        $amount = Amount::parse($value);

        return match (true) {
            $amount === null => $this->issue(Rule::InvalidAmount, $field->value, "Field {$field->value} needs an amount with a dot and two decimals, such as 1234.50."),
            $amount < 0 => $this->issue(Rule::NegativeAmount, $field->value, "Field {$field->value} is negative, which SAF-T doesn't allow for amounts."),
            $amount === 0 && ! $field->isRequired() && ! $this->isVatOfABase($message, $field) => $this->issue(Rule::ZeroAmount, $field->value, "Field {$field->value} is zero, so it should be left out."),
            default => null,
        };
    }

    /**
     * VAT can round to zero on a small base, and is then still stated beside it.
     */
    private function isVatOfABase(Message $message, Field $field): bool
    {
        foreach (FiscalBlock::cases() as $block) {
            foreach (VatCategory::cases() as $category) {
                $base = $block->base(category: $category);

                if ($base !== null && $block->vat(category: $category) === $field) {
                    return (Amount::parse($message->value($base) ?? '') ?? 0) !== 0;
                }
            }
        }

        return false;
    }

    private function format(Message $message, Field $field, string $value): ?Issue
    {
        return match ($field) {
            Field::IssuerTaxNumber => TaxNumber::isValid($value)
                ? null
                : $this->issue(Rule::InvalidIssuerTaxNumber, $field->value, 'Field A needs a valid Portuguese tax number, without the country prefix.'),
            Field::CustomerTaxNumber => $message->value(Field::CustomerCountry) !== 'PT' || TaxNumber::isValid($value)
                ? null
                : $this->issue(Rule::InvalidCustomerTaxNumber, $field->value, "Field B isn't a valid Portuguese tax number, though the customer's country is PT."),
            Field::CustomerCountry => SaftCountries::isCustomerCountry($value)
                ? null
                : $this->issue(Rule::InvalidCountry, $field->value, 'Field C needs a two-letter country code, or "Desconhecido".'),
            Field::DocumentType => DocumentType::tryFrom($value) instanceof DocumentType
                ? null
                : $this->issue(Rule::InvalidDocumentType, $field->value, 'Field D needs a SAF-T document type, such as FT.'),
            Field::DocumentStatus => $this->status($message, $value),
            Field::DocumentDate => $this->isDate($value)
                ? null
                : $this->issue(Rule::InvalidDate, $field->value, 'Field F needs a real date written as YYYYMMDD.'),
            Field::DocumentNumber => preg_match('/\A[^ ]+ [^\/^ ]+\/[0-9]+\z/', $value) === 1
                ? null
                : $this->issue(Rule::InvalidDocumentNumber, $field->value, 'Field G needs a type, a space, a series, a slash and a number, such as FT AB2019/0035.'),
            Field::Atcud => $this->atcud($value),
            Field::HashCharacters => preg_match('/\A[A-Za-z0-9+\/=]{4}\z/', $value) === 1
                ? null
                : $this->issue(Rule::InvalidHashCharacters, $field->value, 'Field Q needs four characters of the hash.'),
            Field::CertificateNumber => ctype_digit($value)
                ? null
                : $this->issue(Rule::InvalidCertificateNumber, $field->value, "Field R needs the number of the software's certificate."),
            default => null,
        };
    }

    private function status(Message $message, string $value): ?Issue
    {
        $status = DocumentStatus::tryFrom($value);
        $type = DocumentType::tryFrom($message->value(Field::DocumentType) ?? '');

        if ($status === null) {
            return $this->issue(Rule::InvalidDocumentStatus, Field::DocumentStatus->value, 'Field E needs a SAF-T document status, such as N.');
        }

        if ($type !== null && ! $type->allowsStatus(status: $status)) {
            return $this->issue(Rule::InvalidDocumentStatus, Field::DocumentStatus->value, "Status {$status->value} doesn't exist for documents of type {$type->value}.");
        }

        if ($status === DocumentStatus::Cancelled) {
            return $this->issue(Rule::CancelledStatus, Field::DocumentStatus->value, 'Field E keeps the status the document was issued with, so cancelling it later should not change it.');
        }

        return null;
    }

    private function atcud(string $value): ?Issue
    {
        if ($value === '0') {
            return $this->issue(Rule::AtcudNotAssigned, Field::Atcud->value, 'Field H is 0, which AT accepts only for a series with no validation code yet.');
        }

        if (preg_match('/\A[A-Z0-9]+-[0-9]+\z/', $value) !== 1) {
            return $this->issue(Rule::InvalidAtcud, Field::Atcud->value, "Field H needs the series' validation code, a hyphen and a number, such as CSDF7T5H-0035.");
        }

        return null;
    }

    private function isDate(string $value): bool
    {
        return preg_match('/\A([0-9]{4})([0-9]{2})([0-9]{2})\z/', $value, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    /**
     * @return iterable<Issue>
     */
    private function document(Message $message): iterable
    {
        if (
            preg_match('/-([0-9]+)\z/', $message->value(Field::Atcud) ?? '', $atcud) === 1
            && preg_match('/\/([0-9]+)\z/', $message->value(Field::DocumentNumber) ?? '', $number) === 1
            && mb_ltrim($atcud[1], '0') !== mb_ltrim($number[1], '0')
        ) {
            yield $this->issue(Rule::AtcudNumberMismatch, Field::Atcud->value, "The number in field H ({$atcud[1]}) isn't the document's number in field G ({$number[1]}).");
        }
    }

    /**
     * @return iterable<Issue>
     */
    private function fiscalSpaces(Message $message): iterable
    {
        $seen = [];

        foreach (FiscalBlock::cases() as $block) {
            $field = $block->fiscalSpace();
            $space = $message->value($field);
            $hasAmounts = array_any(
                [...$block->bases(), ...$block->vats()],
                static fn (Field $amount): bool => $message->value($amount) !== null,
            );

            if ($space === null) {
                if ($hasAmounts && ! $field->isRequired()) {
                    yield $this->issue(Rule::MissingFiscalSpace, $field->value, "Field {$field->value} is required when its block has amounts.");
                }

                continue;
            }

            if ($space === '') {
                continue;
            }

            if ($block === FiscalBlock::First && $space === FiscalBlock::NO_FISCAL_SPACE) {
                yield from $this->noFiscalSpace($message);

                continue;
            }

            if (! SaftCountries::isFiscalSpace($space)) {
                yield $this->issue(Rule::InvalidFiscalSpace, $field->value, "Field {$field->value} needs a fiscal space, such as PT, PT-AC or PT-MA.");

                continue;
            }

            if (isset($seen[$space])) {
                yield $this->issue(Rule::RepeatedFiscalSpace, $field->value, "Fiscal space {$space} appears more than once.");
            }

            $seen[$space] = true;
        }
    }

    /**
     * @return iterable<Issue>
     */
    private function noFiscalSpace(Message $message): iterable
    {
        $type = DocumentType::tryFrom($message->value(Field::DocumentType) ?? '');

        if ($type !== null && ! $type->allowsNoFiscalSpace()) {
            yield $this->issue(Rule::FiscalSpaceRequired, Field::FirstFiscalSpace->value, "Field I1 can't be 0 on a document of type {$type->value}.");
        }

        foreach (FiscalBlock::cases() as $block) {
            foreach ([$block->fiscalSpace(), ...$block->bases(), ...$block->vats()] as $field) {
                if ($field !== Field::FirstFiscalSpace && $message->value($field) !== null) {
                    yield $this->issue(Rule::AmountsWithoutFiscalSpace, Field::FirstFiscalSpace->value, 'Field I1 is 0, which says the document has no VAT rate, but VAT amounts follow it.');

                    return;
                }
            }
        }
    }

    /**
     * @return iterable<Issue>
     */
    private function totals(Message $message): iterable
    {
        $bases = [Field::NotSubject];
        $taxes = [Field::StampDuty];

        foreach (FiscalBlock::cases() as $block) {
            $bases = [...$bases, ...$block->bases()];
            $taxes = [...$taxes, ...$block->vats()];
        }

        $baseTotal = $this->sum($message, $bases);
        $vatTotal = $this->sum($message, $taxes);
        $taxTotal = Amount::parse($message->value(Field::TaxTotal) ?? '');
        $grossTotal = Amount::parse($message->value(Field::GrossTotal) ?? '');

        if ($vatTotal !== null && $taxTotal !== null && $vatTotal !== $taxTotal) {
            yield $this->issue(Rule::TaxTotalMismatch, Field::TaxTotal->value, 'Field N is '.Amount::format($taxTotal).', but the VAT and stamp duty add up to '.Amount::format($vatTotal).'.');
        }

        if ($baseTotal !== null && $taxTotal !== null && $grossTotal !== null && $baseTotal + $taxTotal !== $grossTotal) {
            yield $this->issue(Rule::GrossTotalMismatch, Field::GrossTotal->value, 'Field O is '.Amount::format($grossTotal).', but the bases, field L and field N add up to '.Amount::format($baseTotal + $taxTotal).'.');
        }
    }

    /**
     * @param list<Field> $fields
     */
    private function sum(Message $message, array $fields): ?int
    {
        $total = 0;

        foreach ($fields as $field) {
            $value = $message->value($field);

            if ($value === null) {
                continue;
            }

            $amount = Amount::parse($value);

            if ($amount === null) {
                return null;
            }

            $total += $amount;
        }

        return $total;
    }

    private function issue(Rule $rule, string $field, string $message): Issue
    {
        return new Issue(rule: $rule, field: $field, message: $message);
    }
}
