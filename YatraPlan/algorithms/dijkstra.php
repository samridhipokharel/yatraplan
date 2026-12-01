<?php
declare(strict_types=1);

function shortest_route(array $graph, string $start, string $end): ?array
{
    if (!isset($graph[$start], $graph[$end])) {
        return null;
    }

    $distances = array_fill_keys(array_keys($graph), INF);
    $previous = [];
    $visited = [];
    $distances[$start] = 0;

    while (true) {
        $current = null;
        $best = INF;
        foreach ($distances as $node => $distance) {
            if (!isset($visited[$node]) && $distance < $best) {
                $current = $node;
                $best = $distance;
            }
        }
        if ($current === null || $current === $end) {
            break;
        }
        $visited[$current] = true;
        foreach ($graph[$current] as $neighbor => $weight) {
            $candidate = $best + $weight;
            if ($candidate < $distances[$neighbor]) {
                $distances[$neighbor] = $candidate;
                $previous[$neighbor] = $current;
            }
        }
    }

    if (!is_finite($distances[$end])) {
        return null;
    }
    $path = [$end];
    while (end($path) !== $start) {
        $parent = $previous[end($path)] ?? null;
        if ($parent === null) {
            return null;
        }
        $path[] = $parent;
    }

    return ['path' => array_reverse($path), 'distance' => $distances[$end]];
}