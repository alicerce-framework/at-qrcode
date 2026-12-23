<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode;

use Alicerce\AtQrCode\Enums\Field;
use Stringable;

final readonly class Message implements Stringable
{
    public const string FIELD_SEPARATOR = '*';

    public const string VALUE_SEPARATOR = ':';

    /**
     * @param list<MessageField> $fields
     */
    public function __construct(
        public array $fields,
    ) {
    }

    /**
     * Reads a message as written, broken ones included, so it always turns back into the same text.
     */
    public static function fromString(string $message): self
    {
        $fields = [];

        foreach (explode(self::FIELD_SEPARATOR, $message) as $field) {
            $parts = explode(self::VALUE_SEPARATOR, $field, 2);

            $fields[] = new MessageField(code: $parts[0], value: $parts[1] ?? null);
        }

        return new self(fields: $fields);
    }

    public function value(Field $field): ?string
    {
        return array_find(
            $this->fields,
            static fn (MessageField $messageField): bool => $messageField->field() === $field,
        )?->value;
    }

    public function toString(): string
    {
        return implode(self::FIELD_SEPARATOR, array_map(
            static fn (MessageField $field): string => $field->toString(),
            $this->fields,
        ));
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
