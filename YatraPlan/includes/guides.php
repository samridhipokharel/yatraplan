<?php
declare(strict_types=1);

require_once __DIR__ . '/content-overrides.php';

function get_guides(): array
{
    $guides = [
        'tashi-sherpa' => [
            'name' => 'Tashi Sherpa',
            'home' => 'Namche Bazaar, Solukhumbu',
            'experience' => 8,
            'languages' => ['Nepali', 'Sherpa', 'English'],
            'specialties' => ['Everest region', 'Altitude-aware pacing', 'Local culture'],
            'destinations' => ['everest-base-camp', 'khaptad'],
            'daily_rate' => 65,
            'rating' => 4.9,
            'image' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=800&q=85',
            'bio' => 'A calm, encouraging companion for high trails, village visits, and learning about life in the Khumbu.',
            'quote' => 'The best pace is the one that lets you enjoy the view.',
            'contact_number' => '+977 98XX XXX XXX',
        ],
        'maya-gurung' => [
            'name' => 'Maya Gurung',
            'home' => 'Pokhara, Gandaki Province',
            'experience' => 6,
            'languages' => ['Nepali', 'Gurung', 'English'],
            'specialties' => ['Annapurna region', 'First-time trekkers', 'Village homestays'],
            'destinations' => ['annapurna-circuit', 'ghandruk', 'mardi-himal', 'poon-hill'],
            'daily_rate' => 58,
            'rating' => 4.9,
            'image' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=800&q=85',
            'bio' => 'A friendly mountain guide who loves helping new hikers feel prepared and welcome on the trail.',
            'quote' => 'A shared cup of tea is part of every good itinerary.',
            'contact_number' => '+977 98XX XXX XXX',
        ],
        'kiran-tamang' => [
            'name' => 'Kiran Tamang',
            'home' => 'Syabrubesi, Rasuwa',
            'experience' => 7,
            'languages' => ['Nepali', 'Tamang', 'English'],
            'specialties' => ['Langtang region', 'Gosaikunda', 'Wildlife and nature'],
            'destinations' => ['langtang-valley', 'gosaikunda', 'tsum-valley'],
            'daily_rate' => 60,
            'rating' => 4.8,
            'image' => 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=800&q=85',
            'bio' => 'An experienced route-finder for forest paths and high lakes, with a special interest in local stories.',
            'quote' => 'The forest has its own way of welcoming you.',
            'contact_number' => '+977 98XX XXX XXX',
        ],
        'nima-lama' => [
            'name' => 'Nima Lama',
            'home' => 'Kathmandu, Bagmati Province',
            'experience' => 9,
            'languages' => ['Nepali', 'Tibetan', 'English'],
            'specialties' => ['Remote Himalayan routes', 'Cultural interpretation', 'Trip preparation'],
            'destinations' => ['upper-mustang', 'rara-lake', 'tsum-valley'],
            'daily_rate' => 70,
            'rating' => 4.9,
            'image' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=800&q=85',
            'bio' => 'A thoughtful trip companion for travelers who want to understand the landscapes and cultures they visit.',
            'quote' => 'Listen first, walk lightly, and leave time for the unexpected.',
            'contact_number' => '+977 98XX XXX XXX',
        ],
    ];

    foreach (get_content_overrides('guide') as $slug => $override) {
        if (isset($guides[$slug])) {
            $guides[$slug] = array_replace($guides[$slug], $override);
        }
    }

    return $guides;
}
