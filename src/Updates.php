<?php
declare(strict_types=1);

/** Looks for a newer SunUP. It only reads the version number on GitHub, and sends nothing about this copy. */
final class Updates
{
    private const LATEST = 'https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/VERSION';
    private const EVERY = 600;

    /** The newer version, or null when this one is current or it isn't known. */
    public static function newer(): ?string
    {
        $latest = Meta::get('latest_version');
        return $latest !== '' && Version::compare($latest, SUNUP_VERSION) > 0 ? $latest : null;
    }

    public static function checkedAt(): string
    {
        return Meta::get('latest_checked_at');
    }

    /** Called every minute. Looks once every ten. */
    public static function checkWhenDue(): void
    {
        if (Meta::get('latest_tried_at') <= gmdate('Y-m-d\TH:i:s\Z', time() - self::EVERY)) {
            self::check();
        }
    }

    public static function check(): bool
    {
        Meta::set('latest_tried_at', now());
        $ch = curl_init(env('UPDATE_URL', self::LATEST));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FAILONERROR => true, CURLOPT_TIMEOUT => 5, CURLOPT_USERAGENT => 'sunup']);
        $latest = Version::normalize(trim((string) curl_exec($ch)));
        if ($latest === null) {
            return false;
        }
        Meta::set('latest_version', $latest);
        Meta::set('latest_checked_at', now());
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
}
