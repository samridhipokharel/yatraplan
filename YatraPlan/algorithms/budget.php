<?php
declare(strict_types=1);

function estimate_trip_budget(int $days, int $travelers, string $travelStyle, bool $includeGuide): array
{
    $dailyRates = ['budget' => 35, 'comfort' => 75, 'premium' => 150];
    $rate = $dailyRates[$travelStyle] ?? $dailyRates['comfort'];
    $guidePerDay = $includeGuide ? 45 : 0;
    $perPerson = ($rate + $guidePerDay) * $days;
    $groupDiscount = $travelers >= 4 ? 0.9 : 1;
    $subtotal = (int) round($perPerson * $travelers * $groupDiscount);
    $contingency = (int) round($subtotal * 0.1);

    return [
        'per_person' => (int) round($perPerson),
        'subtotal' => $subtotal,
        'contingency' => $contingency,
        'total' => $subtotal + $contingency,
        'currency' => 'USD',
    ];
}