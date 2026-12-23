<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode;

use Alicerce\AtQrCode\Enums\Field;

final readonly class MessageField
{
    public function __construct(
        public string $code,
        public ?string $value,
    ) {
    }

    public function field(): ?Field
    {
        return Field::tryFrom($this->code);
    }

    public function toString(): string
    {
        return $this->value === null ? $this->code : $this->code.Message::VALUE_SEPARATOR.$this->value;
    }
}
