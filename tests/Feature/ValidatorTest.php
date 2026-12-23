<?php

declare(strict_types = 1);

use Alicerce\AtQrCode\Enums\Rule;
use Alicerce\AtQrCode\Enums\Severity;
use Alicerce\AtQrCode\Validator;

test('AT\'s own examples have no errors or warnings', function (string $message): void {
    expect(brokenRules($message))->toBe([]);
})->with(atExamples());

test('Breaking a rule reports it, and nothing else', function (string $search, string $replace, Rule $rule, string $field): void {
    expect(SIMPLE_MESSAGE)->toContain($search)
        ->and(brokenRules(str_replace($search, $replace, SIMPLE_MESSAGE)))->toBe([broken($rule, $field)])
    ;
})->with([
    'field with no value separator' => ['*N:', '*X*N:', Rule::MalformedField, 'X'],
    'unknown field' => ['*N:', '*Z:1*N:', Rule::UnknownField, 'Z'],
    'lowercase field' => ['*N:', '*l:1.00*N:', Rule::UnknownField, 'l'],
    'repeated field' => ['*C:PT', '*C:PT*C:PT', Rule::RepeatedField, 'C'],
    'field out of order' => ['*C:PT*D:FT', '*D:FT*C:PT', Rule::FieldOutOfOrder, 'C'],
    'empty field' => ['B:999999990', 'B:', Rule::EmptyField, 'B'],
    'value too long' => ['R:9999', 'R:99999', Rule::ValueTooLong, 'R'],
    'issuer with a wrong check digit' => ['A:123456789', 'A:123456780', Rule::InvalidIssuerTaxNumber, 'A'],
    'issuer with letters' => ['A:123456789', 'A:PT1234567', Rule::InvalidIssuerTaxNumber, 'A'],
    'Portuguese customer with a wrong check digit' => ['B:999999990', 'B:123456780', Rule::InvalidCustomerTaxNumber, 'B'],
    'Portuguese customer with letters' => ['B:999999990', 'B:PT999999990', Rule::InvalidCustomerTaxNumber, 'B'],
    'unknown country' => ['C:PT', 'C:XX', Rule::InvalidCountry, 'C'],
    'region as a country' => ['C:PT', 'C:PT-AC', Rule::InvalidCountry, 'C'],
    'unknown document type' => ['D:FT', 'D:XX', Rule::InvalidDocumentType, 'D'],
    'unknown status' => ['E:N', 'E:X', Rule::InvalidDocumentStatus, 'E'],
    'status of another table' => ['E:N', 'E:T', Rule::InvalidDocumentStatus, 'E'],
    'cancelled' => ['E:N', 'E:A', Rule::CancelledStatus, 'E'],
    'date that does not exist' => ['F:20260928', 'F:20260229', Rule::InvalidDate, 'F'],
    'date with hyphens' => ['F:20260928', 'F:26-09-28', Rule::InvalidDate, 'F'],
    'document number without a series' => ['G:FT 2026/3', 'G:FT/3', Rule::InvalidDocumentNumber, 'G'],
    'ATCUD without a hyphen' => ['H:AAJFJFKPHK-3', 'H:AAJFJFKPHK3', Rule::InvalidAtcud, 'H'],
    'ATCUD not assigned yet' => ['H:AAJFJFKPHK-3', 'H:0', Rule::AtcudNotAssigned, 'H'],
    'ATCUD of another document' => ['H:AAJFJFKPHK-3', 'H:AAJFJFKPHK-4', Rule::AtcudNumberMismatch, 'H'],
    'unknown fiscal space' => ['I1:PT', 'I1:XX', Rule::InvalidFiscalSpace, 'I1'],
    'repeated fiscal space' => ['*N:', '*J1:PT*N:', Rule::RepeatedFiscalSpace, 'J1'],
    'second block without a fiscal space' => ['*I7:100.00*I8:23.00', '*J7:100.00*J8:23.00', Rule::MissingFiscalSpace, 'J1'],
    'amount with one decimal' => ['O:123.00', 'O:123.0', Rule::InvalidAmount, 'O'],
    'amount with a comma' => ['O:123.00', 'O:123,00', Rule::InvalidAmount, 'O'],
    'amount with a thousands separator' => ['O:123.00', 'O:1.123.00', Rule::InvalidAmount, 'O'],
    'amount ending in a line break' => ['O:123.00', "O:123.00\n", Rule::InvalidAmount, 'O'],
    'optional field at zero' => ['*N:', '*L:0.00*N:', Rule::ZeroAmount, 'L'],
    'VAT at zero with no base' => ['*I7:', '*I4:0.00*I7:', Rule::ZeroAmount, 'I4'],
    'negative withholding' => ['*Q:', '*P:-1.00*Q:', Rule::NegativeAmount, 'P'],
    'gross total that does not add up' => ['O:123.00', 'O:124.00', Rule::GrossTotalMismatch, 'O'],
    'three hash characters' => ['Q:Zt0S', 'Q:Zt0', Rule::InvalidHashCharacters, 'Q'],
    'certificate with letters' => ['R:9999', 'R:99A', Rule::InvalidCertificateNumber, 'R'],
]);

test('A missing required field is reported', function (string $field): void {
    $message = (string) preg_replace("/(\\A|\\*){$field}:[^*]*/", '', SIMPLE_MESSAGE);

    expect($message)->not->toBe(SIMPLE_MESSAGE)
        ->and(brokenRules(mb_ltrim($message, '*')))->toContain(broken(Rule::MissingField, $field))
    ;
})->with(['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I1', 'N', 'O', 'Q', 'R']);

test('What AT allows is not reported', function (string $search, string $replace): void {
    expect(SIMPLE_MESSAGE)->toContain($search)
        ->and(brokenRules(str_replace($search, $replace, SIMPLE_MESSAGE)))->toBe([])
    ;
})->with([
    'foreign customer number with letters' => ['B:999999990*C:PT', 'B:B12345678*C:ES'],
    'foreign customer number like a wrong Portuguese one' => ['B:999999990*C:PT', 'B:123456780*C:FR'],
    'country not known' => ['C:PT', 'C:Desconhecido'],
    'self-billed' => ['E:N', 'E:S'],
    'ATCUD number with leading zeros' => ['H:AAJFJFKPHK-3', 'H:AAJFJFKPHK-0003'],
    'region in the first block' => ['I1:PT', 'I1:PT-MA'],
    'foreign fiscal space' => ['I1:PT', 'I1:ES'],
    'regions in any order' => ['*I1:PT*I7:100.00*I8:23.00', '*I1:PT-MA*I7:50.00*I8:11.50*J1:PT*J7:30.00*J8:6.90*K1:ES*K7:20.00*K8:4.60'],
    'VAT rounded to zero on a small base' => ['*I7:100.00*I8:23.00*N:23.00*O:123.00', '*I7:0.01*I8:0.00*N:0.00*O:0.01'],
    'colon in other information' => ['R:9999', 'R:9999*S:ref:1'],
]);

test('Zero as the fiscal space is refused on an invoice', function (): void {
    $message = str_replace('*I7:100.00*I8:23.00*N:23.00*O:123.00', '*N:0.00*O:0.00', SIMPLE_MESSAGE);

    expect(brokenRules(str_replace('I1:PT', 'I1:0', $message)))->toBe([broken(Rule::FiscalSpaceRequired, 'I1')]);
});

test('Zero as the fiscal space is refused when VAT amounts follow it', function (): void {
    $message = str_replace(['D:FT', 'I1:PT'], ['D:GT', 'I1:0'], SIMPLE_MESSAGE);

    expect(brokenRules($message))->toBe([broken(Rule::AmountsWithoutFiscalSpace, 'I1')]);
});

test('Zero is only a fiscal space in the first block', function (): void {
    expect(brokenRules(str_replace('*N:', '*J1:0*N:', SIMPLE_MESSAGE)))->toBe([broken(Rule::InvalidFiscalSpace, 'J1')]);
});

test('A tax total that does not add up is a warning on both totals', function (): void {
    expect(brokenRules(str_replace('N:23.00', 'N:22.00', SIMPLE_MESSAGE)))->toBe([
        broken(Rule::TaxTotalMismatch, 'N'),
        broken(Rule::GrossTotalMismatch, 'O'),
    ]);
});

test('Every problem is reported at once', function (): void {
    $result = new Validator()->validate(message: 'A:1*D:XX*O:1');

    expect($result->isValid())->toBeFalse()
        ->and(count($result->errors()))->toBe(13)
    ;
});

test('Warnings leave the message valid', function (): void {
    $result = new Validator()->validate(message: str_replace('E:N', 'E:A', SIMPLE_MESSAGE));

    expect($result->isValid())->toBeTrue()
        ->and($result->errors())->toBe([])
        ->and($result->warnings())->toHaveCount(1)
        ->and($result->warnings()[0]->severity)->toBe(Severity::Warning)
    ;
});

test('Text that is not an AT code is refused without failing', function (string $message): void {
    expect(new Validator()->validate(message: $message)->isValid())->toBeFalse();
})->with(['', '*', ':', 'https://example.com/?a=1*2', "\xFF\xFE", 'SANDBOX:Documento sem validade fiscal']);
