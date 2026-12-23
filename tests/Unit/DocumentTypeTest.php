<?php

declare(strict_types = 1);

use Alicerce\AtQrCode\Enums\DocumentStatus;
use Alicerce\AtQrCode\Enums\DocumentTable;
use Alicerce\AtQrCode\Enums\DocumentType;

test('Each SAF-T table has the types and statuses of AT\'s schema 1.04_01', function (DocumentTable $table, array $types, array $statuses): void {
    $typesInTable = array_filter(
        DocumentType::cases(),
        static fn (DocumentType $type): bool => in_array($table, $type->tables(), true),
    );

    expect(array_column($typesInTable, 'value'))->toEqualCanonicalizing($types)
        ->and(array_map(static fn (DocumentStatus $status): string => $status->value, $table->statuses()))->toBe($statuses)
    ;
})->with([
    'sales invoices' => [DocumentTable::SalesInvoices, ['FT', 'FS', 'FR', 'ND', 'NC', 'VD', 'TV', 'TD', 'AA', 'DA', 'RP', 'RE', 'CS', 'LD', 'RA'], ['N', 'S', 'A', 'R', 'F']],
    'movement of goods' => [DocumentTable::MovementOfGoods, ['GR', 'GT', 'GA', 'GC', 'GD'], ['N', 'T', 'A', 'F', 'R']],
    'working documents' => [DocumentTable::WorkingDocuments, ['CM', 'CC', 'FC', 'FO', 'NE', 'OU', 'OR', 'PF', 'DC', 'RP', 'RE', 'CS', 'LD', 'RA'], ['N', 'A', 'F']],
    'payments' => [DocumentTable::Payments, ['RC', 'RG'], ['N', 'A']],
]);
