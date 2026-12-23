<?php

declare(strict_types = 1);

use Alicerce\AtQrCode\Enums\DocumentType;
use Alicerce\AtQrCode\Enums\Rule;
use Alicerce\AtQrCode\Enums\VatCategory;
use Alicerce\AtQrCode\QrCodeData;
use Alicerce\AtQrCode\TaxLine;
use Alicerce\AtQrCode\Validation\Issue;
use Alicerce\AtQrCode\Validator;

const SIMPLE_MESSAGE = 'A:123456789*B:999999990*C:PT*D:FT*E:N*F:20260928*G:FT 2026/3*H:AAJFJFKPHK-3*I1:PT*I7:100.00*I8:23.00*N:23.00*O:123.00*Q:Zt0S*R:9999';

/**
 * @return array<string, string>
 */
function atExamples(): array
{
    return [
        'invoice in three fiscal spaces' => 'A:123456789*B:999999990*C:PT*D:FT*E:N*F:20191231*G:FT AB2019/0035*H:CSDF7T5H-0035*I1:PT*I2:12000.00*I3:15000.00*I4:900.00*I5:50000.00*I6:6500.00*I7:80000.00*I8:18400.00*J1:PT-AC*J2:10000.00*J3:25000.56*J4:1000.02*J5:75000.00*J6:6750.00*J7:100000.00*J8:18000.00*K1:PT-MA*K2:5000.00*K3:12500.00*K4:625.00*K5:25000.00*K6:3000.00*K7:40000.00*K8:8800.00*L:100.00*M:25.00*N:64000.02*O:513600.58*P:100.00*Q:kLp0*R:9999*S:TB;PT00000000000000000000000;513500.58',
        'simplified invoice' => 'A:123456789*B:999999990*C:PT*D:FS*E:N*F:20190812*G:FS CDVF/12345*H:CDF7T5HD-12345*I1:PT*I7:0.65*I8:0.15*N:0.15*O:0.80*Q:YhGV*R:9999*S:NU;0.80',
        'pro forma invoice' => 'A:500000000*B:123456789*C:PT*D:PF*E:N*F:20190123*G:PF G2019CB/145789*H:HB6FT7RV-145789*I1:PT*I2:12345.34*I3:12532.65*I4:751.96*I5:52789.00*I6:6862.57*I7:32425.69*I8:7457.91*N:15072.44*O:125165.12*Q:r/fY*R:9999',
        'transport document' => 'A:500000000*B:123456789*C:PT*D:GT*E:N*F:20190720*G:GT G234CB/50987*H:GTVX4Y8B-50987*I1:0*N:0.00*O:0.00*Q:5uIg*R:9999',
    ];
}

/**
 * @return list<string>
 */
function brokenRules(string $message): array
{
    return array_map(
        static fn (Issue $issue): string => "{$issue->rule->value} {$issue->field}",
        new Validator()->validate(message: $message)->issues,
    );
}

function broken(Rule $rule, string $field): string
{
    return "{$rule->value} {$field}";
}

/**
 * @param list<TaxLine>|null $taxLines
 */
function qrCodeData(
    ?array $taxLines = null,
    DocumentType $documentType = DocumentType::Invoice,
    int $taxTotal = 2300,
    int $grossTotal = 12300,
    string $issuerTaxNumber = '123456789',
    string $issuerFiscalSpace = 'PT',
    ?string $otherInformation = null,
    int $withholding = 0,
): QrCodeData {
    return new QrCodeData(
        issuerTaxNumber: $issuerTaxNumber,
        documentType: $documentType,
        documentDate: new DateTimeImmutable('2026-09-28'),
        documentNumber: 'FT 2026/3',
        atcud: 'AAJFJFKPHK-3',
        taxLines: $taxLines ?? [new TaxLine(category: VatCategory::Normal, base: 10000, tax: 2300)],
        taxTotal: $taxTotal,
        grossTotal: $grossTotal,
        hashCharacters: 'Zt0S',
        certificateNumber: '9999',
        issuerFiscalSpace: $issuerFiscalSpace,
        withholding: $withholding,
        otherInformation: $otherInformation,
    );
}
