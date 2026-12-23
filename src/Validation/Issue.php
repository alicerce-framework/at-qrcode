<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Validation;

use Alicerce\AtQrCode\Enums\Rule;
use Alicerce\AtQrCode\Enums\Severity;

final readonly class Issue
{
    public Severity $severity;

    public function __construct(
        public Rule $rule,
        public ?string $field,
        public string $message,
    ) {
        $this->severity = $rule->severity();
    }
}
