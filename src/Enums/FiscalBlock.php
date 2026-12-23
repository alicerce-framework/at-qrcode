<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Enums;

enum FiscalBlock: string
{
    case First = 'I';
    case Second = 'J';
    case Third = 'K';

    public const string NO_FISCAL_SPACE = '0';

    public function fiscalSpace(): Field
    {
        return Field::from("{$this->value}1");
    }

    public function base(VatCategory $category): ?Field
    {
        return match ($category) {
            VatCategory::Exempt => Field::from("{$this->value}2"),
            VatCategory::Reduced => Field::from("{$this->value}3"),
            VatCategory::Intermediate => Field::from("{$this->value}5"),
            VatCategory::Normal => Field::from("{$this->value}7"),
            VatCategory::NotSubject, VatCategory::SpecialRegime => null,
        };
    }

    public function vat(VatCategory $category): ?Field
    {
        return match ($category) {
            VatCategory::Reduced => Field::from("{$this->value}4"),
            VatCategory::Intermediate => Field::from("{$this->value}6"),
            VatCategory::Normal => Field::from("{$this->value}8"),
            VatCategory::Exempt, VatCategory::NotSubject, VatCategory::SpecialRegime => null,
        };
    }

    /**
     * @return list<Field>
     */
    public function bases(): array
    {
        return array_values(array_filter(array_map($this->base(...), VatCategory::cases())));
    }

    /**
     * @return list<Field>
     */
    public function vats(): array
    {
        return array_values(array_filter(array_map($this->vat(...), VatCategory::cases())));
    }
}
