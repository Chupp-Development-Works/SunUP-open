<?php
declare(strict_types=1);

/** Looks for a newer SunUP. It only reads the version number on GitHub, and sends nothing about this copy. */
final class Updates
{
    private const LATEST = 'https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/VERSION';

    /** The newer version, or null when this one is current or it isn't known. */
    public static function newer(): ?string
    {
        $latest = self::meta('latest_version');
        return $latest !== '' && Version::compare($latest, SUNUP_VERSION) > 0 ? $latest : null;
    }

    public static function checkedAt(): string
    {
        return self::meta('latest_checked_at');
    }

    public static function checkDaily(): void
    {
        if (self::meta('latest_tried_at') < gmdate('Y-m-d\TH:i:s\Z', time() - 86400)) {
            self::check();
        }
    }

    public static function check(): bool
    {
        self::setMeta('latest_tried_at', now());
        $ch = curl_init(env('UPDATE_URL', self::LATEST));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FAILONERROR => true, CURLOPT_TIMEOUT => 5, CURLOPT_USERAGENT => 'sunup']);
        $latest = Version::normalize(trim((string) curl_exec($ch)));
        if ($latest === null) {
            return false;
        }
        self::setMeta('latest_version', $latest);
        self::setMeta('latest_checked_at', now());
        return true;
    }

    /** The command that updates this copy, whichever way it was installed. */
    public static function command(): string
    {
        $base = 'https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/';
        return is_file('/etc/sunup/nginx.conf')
            ? "curl -fsSL {$base}install/debian.sh | bash"
            : "sh -c \"\$(curl -fsSL {$base}install.sh)\"";
    }

    private static function meta(string $key): string
    {
        return (string) (Db::value('SELECT value FROM meta WHERE key = ?', [$key]) ?: '');
    }

    private static function setMeta(string $key, string $value): void
    {
        Db::run('INSERT INTO meta (key, value) VALUES (?, ?) ON CONFLICT (key) DO UPDATE SET value = excluded.value', [$key, $value]);
    }
}
