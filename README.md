# AT QR code

Generates and validates the QR code the Portuguese Tax Authority (AT) requires on invoices and other fiscal documents. Both sides share one definition of the fields, and neither needs a framework.

## Installation

```bash
composer require alicerce/at-qrcode
```

Drawing the code as an image also needs `chillerlan/php-qrcode`, and the `gd` extension for a PNG:

```bash
composer require chillerlan/php-qrcode
```

## Generating

Amounts are in cents. A message that would break AT's specification throws an `InvalidQrCodeException`, which carries the problems found.

```php
use Alicerce\AtQrCode\Enums\DocumentType;
use Alicerce\AtQrCode\Enums\VatCategory;
use Alicerce\AtQrCode\Generator;
use Alicerce\AtQrCode\HashCharacters;
use Alicerce\AtQrCode\QrCodeData;
use Alicerce\AtQrCode\Rendering\Renderer;
use Alicerce\AtQrCode\TaxLine;

$message = new Generator()->generate(data: new QrCodeData(
    issuerTaxNumber: '123456789',
    documentType: DocumentType::Invoice,
    documentDate: new DateTimeImmutable('2026-09-28'),
    documentNumber: 'FT 2026/3',
    atcud: 'AAJFJFKPHK-3',
    taxLines: [new TaxLine(category: VatCategory::Normal, base: 10000, tax: 2300)],
    taxTotal: 2300,
    grossTotal: 12300,
    hashCharacters: HashCharacters::fromHash(hash: $hash),
    certificateNumber: '9999',
));

$message->toString();
new Renderer()->pngDataUri(message: $message, size: 150);
```

Store the text when the document is issued and draw reprints from it with `Message::fromString()`: AT doesn't let the code change afterwards (FAQ 4443).

## Validating

```php
use Alicerce\AtQrCode\Validator;

$result = new Validator()->validate(message: $text);

$result->isValid();
$result->errors();
$result->warnings();
```

Each issue has a `rule`, the `field` and a `message` in English. Translate from the rule. An error breaks AT's specification; a warning looks wrong but can be legitimate, and leaves the message valid.

Only the text is checked. A valid result means the code is well-formed, not that AT accepted the document. It can't tell whether:

- the document exists at AT
- the hash is the document's real signature
- the ATCUD's series is registered
- the printed code has the right size, margin and position

## The specification

| Source | What it settles |
| --- | --- |
| Especificações Técnicas, Código QR, v1.0 (August 2020), under Portaria 195/2020 | Fields, order, lengths, formats and the image |
| [AT's FAQ on the QR code](https://info.portaldasfinancas.gov.pt/pt/apoio_contribuinte/questoes_frequentes/pages/faqs-00084.aspx) | Fiscal spaces (4127), special regimes (4129), status and reprints (4443), ATCUD of 0 (4118) |
| SAF-T schema 1.04_01 | Document types, statuses, countries, fiscal spaces and document numbers |
| Portaria 363/2010 | The four characters of the hash |

## License

MIT. See [LICENSE](LICENSE).
