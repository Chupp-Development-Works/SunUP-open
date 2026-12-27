<?php
declare(strict_types=1);

final class Downloads
{
    public const DAYS = 30;

    public static function count(int $projectId, int $assetId): void
    {
        Db::tx(function () use ($projectId, $assetId): void {
            Db::run('UPDATE assets SET downloads = downloads + 1 WHERE id = ?', [$assetId]);
            Db::run('INSERT INTO download_days (project_id, day, n) VALUES (?, ?, 1) ON CONFLICT (project_id, day) DO UPDATE SET n = n + 1', [$projectId, gmdate('Y-m-d')]);
        });
    }

    /** @return array<string, int> downloads per day, oldest first, with quiet days as 0 */
    public static function perDay(?int $projectId = null): array
    {
        $days = [];
        for ($i = self::DAYS - 1; $i >= 0; $i--) {
            $days[gmdate('Y-m-d', time() - $i * 86400)] = 0;
        }
        $rows = Db::all(
            'SELECT day, SUM(n) AS n FROM download_days WHERE day >= ?' . ($projectId === null ? '' : ' AND project_id = ?') . ' GROUP BY day',
            $projectId === null ? [array_key_first($days)] : [array_key_first($days), $projectId]
        );
        foreach ($rows as $row) {
            if (isset($days[$row['day']])) {
                $days[$row['day']] = (int) $row['n'];
            }
        }
        return $days;
    }

    public static function byPlatform(): array
    {
        return Db::all('SELECT os AS label, SUM(downloads) AS n FROM assets GROUP BY os HAVING n > 0 ORDER BY n DESC');
    }
}
