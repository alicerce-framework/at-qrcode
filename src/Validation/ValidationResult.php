<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Validation;

use Alicerce\AtQrCode\Enums\Severity;

final readonly class ValidationResult
{
    /**
     * @param list<Issue> $issues
     */
    public function __construct(
        public array $issues,
    ) {
    }

    /**
     * Whether it follows AT's specification. Warnings don't make it invalid.
     */
    public function isValid(): bool
    {
        return $this->errors() === [];
    }

    /**
     * @return list<Issue>
     */
    public function errors(): array
    {
        return $this->withSeverity(severity: Severity::Error);
    }

    /**
     * @return list<Issue>
     */
    public function warnings(): array
    {
        return $this->withSeverity(severity: Severity::Warning);
    }

    /**
     * @return list<Issue>
     */
    private function withSeverity(Severity $severity): array
    {
        return array_values(array_filter(
            $this->issues,
            static fn (Issue $issue): bool => $issue->severity === $severity,
        ));
    }
}
