<?php
declare(strict_types=1);

function get_gear_catalog(): array
{
    return [
        'first-aid-kit' => [
            'name' => 'Trekking first-aid kit',
            'category' => 'Safety essential',
            'icon' => 'bi-bandaid',
            'description' => 'Look for a compact travel kit suited to your route. Check the contents and expiry date with the shop.',
        ],
        'rain-jacket' => [
            'name' => 'Waterproof rain jacket',
            'category' => 'Weather layer',
            'icon' => 'bi-cloud-rain',
            'description' => 'A lightweight outer shell can help with wind and rain. Check the fit and weather rating before buying.',
        ],
        'trekking-trousers' => [
            'name' => 'Trekking trousers',
            'category' => 'Clothing',
            'icon' => 'bi-person-walking',
            'description' => 'Choose comfortable, quick-drying trousers that allow a full range of movement.',
        ],
        'thermal-base-layer' => [
            'name' => 'Thermal base layer',
            'category' => 'Warm layers',
            'icon' => 'bi-layers',
            'description' => 'A moisture-managing base layer can add comfort in colder conditions.',
        ],
        'warm-mid-layer' => [
            'name' => 'Warm mid-layer',
            'category' => 'Warm layers',
            'icon' => 'bi-wind',
            'description' => 'Consider a packable insulating layer for chilly starts, evenings, and rest stops.',
        ],
        'trekking-socks' => [
            'name' => 'Trekking socks',
            'category' => 'Footwear',
            'icon' => 'bi-thermometer-half',
            'description' => 'Bring comfortable socks that fit well with the footwear you plan to use.',
        ],
        'trekking-boots' => [
            'name' => 'Trekking boots',
            'category' => 'Footwear',
            'icon' => 'bi-bag',
            'description' => 'Prioritize a secure fit and break in new footwear before a long trek.',
        ],
    ];
}
