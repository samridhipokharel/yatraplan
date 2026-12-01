<?php
declare(strict_types=1);

const YATRAPLAN_NPR_PER_USD = 140.0;

function convert_currency(float $amount, string $from, string $to, float $nprPerUsd): float
{
    if ($amount < 0 || !is_finite($amount) || $nprPerUsd < 50 || $nprPerUsd > 300) {
        throw new InvalidArgumentException('Enter a non-negative amount and a valid NPR per USD rate.');
    }

    if (!in_array($from, ['USD', 'NPR'], true) || !in_array($to, ['USD', 'NPR'], true)) {
        throw new InvalidArgumentException('Currency must be USD or NPR.');
    }

    if ($from === $to) {
        return round($amount, 2);
    }

    return $from === 'USD'
        ? round($amount * $nprPerUsd, 2)
        : round($amount / $nprPerUsd, 2);
}

function format_npr(float $amount): string
{
    return 'NPR ' . number_format((int) round($amount));
}
