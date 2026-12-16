<?php

namespace App\Enums;

enum Currency: string
{
    case ETB = 'ETB';
    case USD = 'USD';
    case EUR = 'EUR';
    case GBP = 'GBP';

    public function label(): string
    {
        return match ($this) {
            self::ETB => 'Ethiopian Birr',
            self::USD => 'US Dollar',
            self::EUR => 'Euro',
            self::GBP => 'British Pound',
        };
    }

    public function symbol(): string
    {
        return match ($this) {
            self::ETB => 'ETB',
            self::USD => '$',
            self::EUR => '€',
            self::GBP => '£',
        };
    }

    public function decimalPlaces(): int
    {
        return 2;
    }

    public function isBase(): bool
    {
        return $this === self::ETB;
    }

    public function sortOrder(): int
    {
        return match ($this) {
            self::ETB => 1,
            self::USD => 2,
            self::EUR => 3,
            self::GBP => 4,
        };
    }

    /**
     * @return array<int, string>
     */
    public static function codes(): array
    {
        return array_map(
            static fn (self $currency): string => $currency->value,
            self::cases(),
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $currency): array => [
                'code' => $currency->value,
                'name' => $currency->label(),
                'symbol' => $currency->symbol(),
                'decimal_places' => $currency->decimalPlaces(),
                'is_base' => $currency->isBase(),
                'sort_order' => $currency->sortOrder(),
            ],
            self::cases(),
        );
    }

    public static function tryFromNormalized(?string $code): ?self
    {
        if ($code === null) {
            return null;
        }

        return self::tryFrom(strtoupper(trim($code)));
    }
}
