<?php
declare(strict_types=1);

function get_content_overrides(string $contentType): array
{
    static $cache = [];

    if (!in_array($contentType, ['destination', 'guide'], true)) {
        throw new InvalidArgumentException('Unsupported content type.');
    }
    if (array_key_exists($contentType, $cache)) {
        return $cache[$contentType];
    }

    require_once __DIR__ . '/../config/db.php';

    try {
        $statement = db()->prepare('SELECT slug, content_json FROM content_overrides WHERE content_type = :content_type');
        $statement->execute(['content_type' => $contentType]);
        $overrides = [];
        foreach ($statement->fetchAll() as $row) {
            $content = json_decode($row['content_json'], true);
            if (is_array($content)) {
                $overrides[$row['slug']] = $content;
            } else {
                error_log('Ignoring invalid YatraPlan content override for ' . $contentType . ':' . $row['slug']);
            }
        }
        $cache[$contentType] = $overrides;
    } catch (PDOException $exception) {
        error_log('Could not load YatraPlan content overrides: ' . $exception->getMessage());
        $cache[$contentType] = [];
    }

    return $cache[$contentType];
}

function save_content_override(string $contentType, string $slug, array $content): void
{
    if (!in_array($contentType, ['destination', 'guide'], true) || $slug === '') {
        throw new InvalidArgumentException('A supported content type and slug are required.');
    }

    $json = json_encode($content, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    require_once __DIR__ . '/../config/db.php';
    $statement = db()->prepare(
        'INSERT INTO content_overrides (content_type, slug, content_json)
         VALUES (:content_type, :slug, :content_json)
         ON DUPLICATE KEY UPDATE content_json = :updated_json, updated_at = CURRENT_TIMESTAMP'
    );
    $statement->execute([
        'content_type' => $contentType,
        'slug' => $slug,
        'content_json' => $json,
        'updated_json' => $json,
    ]);
}
