<?php

declare(strict_types = 1);

use Alicerce\AtQrCode\Enums\DocumentType;
use Alicerce\AtQrCode\Enums\Field;
use Alicerce\AtQrCode\Enums\VatCategory;
use Alicerce\AtQrCode\Exceptions\InvalidQrCodeException;
use Alicerce\AtQrCode\Generator;
use Alicerce\AtQrCode\Message;
use Alicerce\AtQrCode\QrCodeData;
use Alicerce\AtQrCode\TaxLine;

test('AT\'s own examples are written exactly as AT writes them', function (QrCodeData $data, string $example): void {
    expect(new Generator()->generate(data: $data)->toString())->toBe(atExamples()[$example]);
})->with([
    'invoice' => [new QrCodeData(
        issuerTaxNumber: '123456789',
        documentType: DocumentType::Invoice,
        documentDate: new DateTimeImmutable('2019-12-31'),
        documentNumber: 'FT AB2019/0035',
        atcud: 'CSDF7T5H-0035',
        taxLines: [
            new TaxLine(category: VatCategory::Normal, base: 4000000, tax: 880000, fiscalSpace: 'PT-MA'),
            new TaxLine(category: VatCategory::Exempt, base: 500000, fiscalSpace: 'PT-MA'),
            new TaxLine(category: VatCategory::Reduced, base: 1250000, tax: 62500, fiscalSpace: 'PT-MA'),
            new TaxLine(category: VatCategory::Intermediate, base: 2500000, tax: 300000, fiscalSpace: 'PT-MA'),
            new TaxLine(category: VatCategory::Exempt, base: 1200000),
            new TaxLine(category: VatCategory::Reduced, base: 1500000, tax: 90000),
            new TaxLine(category: VatCategory::Intermediate, base: 5000000, tax: 650000),
            new TaxLine(category: VatCategory::Normal, base: 5000000, tax: 1150000),
            new TaxLine(category: VatCategory::Normal, base: 3000000, tax: 690000),
            new TaxLine(category: VatCategory::Exempt, base: 1000000, fiscalSpace: 'PT-AC'),
            new TaxLine(category: VatCategory::Reduced, base: 2500056, tax: 100002, fiscalSpace: 'PT-AC'),
            new TaxLine(category: VatCategory::Intermediate, base: 7500000, tax: 675000, fiscalSpace: 'PT-AC'),
            new TaxLine(category: VatCategory::Normal, base: 10000000, tax: 1800000, fiscalSpace: 'PT-AC'),
            new TaxLine(category: VatCategory::NotSubject, base: 10000),
        ],
        taxTotal: 6400002,
        grossTotal: 51360058,
        hashCharacters: 'kLp0',
        certificateNumber: '9999',
        stampDuty: 2500,
        withholding: 10000,
        otherInformation: 'TB;PT00000000000000000000000;513500.58',
    ), 'invoice in three fiscal spaces'],
    'simplified invoice' => [new QrCodeData(
        issuerTaxNumber: '123456789',
        documentType: DocumentType::SimplifiedInvoice,
        documentDate: new DateTimeImmutable('2019-08-12'),
        documentNumber: 'FS CDVF/12345',
        atcud: 'CDF7T5HD-12345',
        taxLines: [new TaxLine(category: VatCategory::Normal, base: 65, tax: 15)],
        taxTotal: 15,
        grossTotal: 80,
        hashCharacters: 'YhGV',
        certificateNumber: '9999',
        otherInformation: 'NU;0.80',
    ), 'simplified invoice'],
    'pro forma invoice' => [new QrCodeData(
        issuerTaxNumber: '500000000',
        documentType: DocumentType::Proforma,
        documentDate: new DateTimeImmutable('2019-01-23'),
        documentNumber: 'PF G2019CB/145789',
        atcud: 'HB6FT7RV-145789',
        taxLines: [
            new TaxLine(category: VatCategory::Exempt, base: 1234534),
            new TaxLine(category: VatCategory::Reduced, base: 1253265, tax: 75196),
            new TaxLine(category: VatCategory::Intermediate, base: 5278900, tax: 686257),
            new TaxLine(category: VatCategory::Normal, base: 3242569, tax: 745791),
        ],
        taxTotal: 1507244,
        grossTotal: 12516512,
        hashCharacters: 'r/fY',
        certificateNumber: '9999',
        customerTaxNumber: '123456789',
    ), 'pro forma invoice'],
    'transport document' => [new QrCodeData(
        issuerTaxNumber: '500000000',
        documentType: DocumentType::TransportNote,
        documentDate: new DateTimeImmutable('2019-07-20'),
        documentNumber: 'GT G234CB/50987',
        atcud: 'GTVX4Y8B-50987',
        taxLines: [],
        taxTotal: 0,
        grossTotal: 0,
        hashCharacters: '5uIg',
        certificateNumber: '9999',
        customerTaxNumber: '123456789',
    ), 'transport document'],
]);

test('A document\'s only fiscal space goes in the first block', function (string $fiscalSpace): void {
    $message = new Generator()->generate(data: qrCodeData(taxLines: [
        new TaxLine(category: VatCategory::Normal, base: 10000, tax: 2300, fiscalSpace: $fiscalSpace),
    ]));

    expect($message->value(Field::FirstFiscalSpace))->toBe($fiscalSpace)
        ->and($message->value(Field::FirstNormalBase))->toBe('100.00')
        ->and($message->value(Field::SecondFiscalSpace))->toBeNull()
    ;
})->with(['PT', 'PT-AC', 'PT-MA', 'ES']);

test('A foreign fiscal space goes after the national ones', function (): void {
    $message = new Generator()->generate(data: qrCodeData(taxLines: [
        new TaxLine(category: VatCategory::Normal, base: 10000, tax: 2100, fiscalSpace: 'ES'),
        new TaxLine(category: VatCategory::Normal, base: 10000, tax: 2200, fiscalSpace: 'PT-MA'),
    ], taxTotal: 4300, grossTotal: 24300));

    expect($message->value(Field::FirstFiscalSpace))->toBe('PT-MA')
        ->and($message->value(Field::SecondFiscalSpace))->toBe('ES')
    ;
});

test('More than three fiscal spaces are refused', function (): void {
    new Generator()->generate(data: qrCodeData(taxLines: array_map(
        static fn (string $fiscalSpace): TaxLine => new TaxLine(category: VatCategory::Normal, base: 100, tax: 23, fiscalSpace: $fiscalSpace),
        ['PT', 'PT-AC', 'PT-MA', 'ES'],
    )));
})->throws(InvalidArgumentException::class);

test('An invoice with no VAT lines still names the issuer\'s fiscal space', function (): void {
    $message = new Generator()->generate(data: qrCodeData(
        taxLines: [new TaxLine(category: VatCategory::NotSubject, base: 10000)],
        taxTotal: 0,
        grossTotal: 10000,
        issuerFiscalSpace: 'PT-AC',
    ));

    expect($message->value(Field::FirstFiscalSpace))->toBe('PT-AC')
        ->and($message->value(Field::NotSubject))->toBe('100.00')
    ;
});

test('A special regime goes in field L with its VAT included, never in the VAT blocks', function (): void {
    $message = new Generator()->generate(data: qrCodeData(
        taxLines: [new TaxLine(category: VatCategory::SpecialRegime, base: 10000, tax: 2300)],
        taxTotal: 0,
        grossTotal: 12300,
    ));

    expect($message->toString())->toContain('*I1:PT*L:123.00*N:0.00*O:123.00*');
});

test('VAT with no base is written without the base', function (): void {
    $message = new Generator()->generate(data: qrCodeData(
        taxLines: [new TaxLine(category: VatCategory::Normal, base: 0, tax: 2300)],
        grossTotal: 2300,
    ));

    expect($message->toString())->toContain('*I1:PT*I8:23.00*N:23.00*O:23.00*');
});

test('Withholding is written only when there is any', function (): void {
    expect(new Generator()->generate(data: qrCodeData())->value(Field::Withholding))->toBeNull()
        ->and(new Generator()->generate(data: qrCodeData(withholding: 2500))->value(Field::Withholding))->toBe('25.00')
    ;
});

test('A message that would break AT\'s specification is refused', function (QrCodeData $data, string $field): void {
    expect(static fn (): Message => new Generator()->generate(data: $data))
        ->toThrow(static function (InvalidQrCodeException $exception) use ($field): void {
            expect(array_column($exception->result->errors(), 'field'))->toBe([$field])
                ->and($exception->getMessage())->toContain($exception->result->errors()[0]->message)
            ;
        })
    ;
})->with([
    'invalid issuer' => [qrCodeData(issuerTaxNumber: '123456780'), 'A'],
    'asterisk in other information' => [qrCodeData(otherInformation: 'a*b'), 'S'],
    'other information too long' => [qrCodeData(otherInformation: str_repeat('a', 66)), 'S'],
]);
