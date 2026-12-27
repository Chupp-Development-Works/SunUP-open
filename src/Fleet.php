<?php
declare(strict_types=1);

/** Opt-in install counts. Only clients that send ?id= are counted, and only a hash of the id is kept. */
final class Fleet
{
    public const ACTIVE_DAYS = 30;
    private const KEEP_DAYS = 90;

    public static function validId(string $id): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{16,64}$/D', $id) === 1;
    }

    public static function seen(array $project, string $installId, string $version, string $os, string $arch, string $channel): void
    {
        // The hourly guard keeps frequent update checks from turning into a write each.
        Db::run(
            'INSERT INTO installs (project_id, install_hash, version, os, arch, channel, first_seen, last_seen) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON CONFLICT (project_id, install_hash) DO UPDATE SET version = excluded.version, os = excluded.os, arch = excluded.arch,
                channel = excluded.channel, last_seen = excluded.last_seen
             WHERE installs.version <> excluded.version OR installs.channel <> excluded.channel OR installs.last_seen < ?',
            [$project['id'], hash('sha256', $project['slug'] . '|' . $installId), $version, $os, $arch, $channel, now(), now(), gmdate('Y-m-d\TH:i:s\Z', time() - 3600)]
        );
    }

    public static function counts(int $projectId, string $column): array
    {
        $column = in_array($column, ['version', 'os'], true) ? $column : throw new InvalidArgumentException($column);
        return Db::all(
            "SELECT $column AS label, COUNT(*) AS n FROM installs WHERE project_id = ? AND last_seen >= ? GROUP BY $column ORDER BY n DESC",
            [$projectId, gmdate('Y-m-d\TH:i:s\Z', time() - self::ACTIVE_DAYS * 86400)]
        );
    }

    public static function prune(): void
    {
        Db::run('DELETE FROM installs WHERE last_seen < ?', [gmdate('Y-m-d\TH:i:s\Z', time() - self::KEEP_DAYS * 86400)]);
    }
}
