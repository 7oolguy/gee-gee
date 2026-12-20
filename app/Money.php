<?php

namespace App;

use InvalidArgumentException;

class Money
{
    public static function cents(string|int|float|null $value): int
    {
        $value = trim((string) ($value ?? '0'));

        if ($value === '') {
            return 0;
        }

        if (! preg_match('/^(-?)(\d+)(?:\.(\d{0,2}))?$/', $value, $matches)) {
            throw new InvalidArgumentException('Informe um valor com até duas casas decimais.');
        }

        if (strlen(ltrim($matches[2], '0')) > 14) {
            throw new InvalidArgumentException('O valor informado é muito alto.');
        }

        $cents = ((int) $matches[2] * 100) + (int) str_pad($matches[3] ?? '', 2, '0');

        return ($matches[1] === '-') ? -$cents : $cents;
    }

    /**
     * Subtotal in cents: quantity × unit value + shipping (discount not applied).
     */
    public static function subtotal(string|int|null $quantity, string|int|float|null $unitValue, string|int|float|null $shipping): int
    {
        return ((int) $quantity * self::cents($unitValue)) + self::cents($shipping);
    }

    public static function decimal(int $cents): string
    {
        return ($cents < 0 ? '-' : '').intdiv(abs($cents), 100).'.'.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function format(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }
}
