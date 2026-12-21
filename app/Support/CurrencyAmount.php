<?php

namespace App\Support;

use InvalidArgumentException;

final class CurrencyAmount
{
    private const ZERO_DECIMAL_CURRENCIES = [
        'bif', 'clp', 'djf', 'gnf', 'jpy', 'kmf', 'krw', 'mga', 'pyg',
        'rwf', 'ugx', 'vnd', 'vuv', 'xaf', 'xof', 'xpf',
    ];

    private const THREE_DECIMAL_CURRENCIES = ['bhd', 'jod', 'kwd', 'omr', 'tnd'];

    public static function precision(string $currency): int
    {
        $currency = strtolower(trim($currency));
        if (! preg_match('/\A[a-z]{3}\z/', $currency)) {
            throw new InvalidArgumentException('Currency must be a three-letter code.');
        }

        return match (true) {
            \in_array($currency, self::ZERO_DECIMAL_CURRENCIES, true) => 0,
            \in_array($currency, self::THREE_DECIMAL_CURRENCIES, true) => 3,
            default => 2,
        };
    }

    public static function toMinorUnits(string $amount, string $currency): int
    {
        $precision = self::precision($currency);
        $amount = trim($amount);

        if (! preg_match('/\A([0-9]+)(?:\.([0-9]+))?\z/', $amount, $matches)) {
            throw new InvalidArgumentException('Payment amount must be a positive decimal value.');
        }

        $fraction = $matches[2] ?? '';
        if (\strlen($fraction) > $precision && trim(substr($fraction, $precision), '0') !== '') {
            throw new InvalidArgumentException('Payment amount exceeds the currency precision.');
        }

        $whole = ltrim($matches[1], '0') ?: '0';
        $fraction = substr(str_pad($fraction, $precision, '0'), 0, $precision);
        $minorUnits = ltrim($whole.$fraction, '0');
        if ($minorUnits === '') {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        $maximum = (string) PHP_INT_MAX;
        if (\strlen($minorUnits) > \strlen($maximum)
            || (\strlen($minorUnits) === \strlen($maximum) && strcmp($minorUnits, $maximum) > 0)) {
            throw new InvalidArgumentException('Payment amount is too large.');
        }

        return (int) $minorUnits;
    }

    public static function format(string|int|float $amount, string $currency): string
    {
        return number_format((float) $amount, self::precision($currency), '.', ',');
    }
}
