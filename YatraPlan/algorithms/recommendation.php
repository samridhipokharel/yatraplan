<?php
declare(strict_types=1);

function recommend_destinations(array $destinations, string $interest, int $days): array
{
    $ranked = [];
    foreach ($destinations as $slug => $destination) {
        $score = 0;
        if ($interest === 'Any' || $destination['category'] === $interest) {
            $score += 3;
        }
        if ($destination['days'] <= $days) {
            $score += 2;
        }
        if ($destination['days'] === $days) {
            $score += 1;
        }
        $destination['slug'] = $slug;
        $destination['match_score'] = $score;
        $ranked[] = $destination;
    }

    usort($ranked, static function (array $a, array $b): int {
        return $b['match_score'] <=> $a['match_score']
            ?: $a['days'] <=> $b['days'];
    });

    return array_slice($ranked, 0, 3);
}