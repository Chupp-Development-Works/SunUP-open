<?php
declare(strict_types=1);

/**
 * Links to files in private buckets.
 *
 * Each label, such as "Discord", has a secret key that never leaves the server. A link's token is
 * a signature made with it, for one file and one end date. It doesn't say which key made it, or
 * that there are keys at all. Turning a label off deletes its key, which ends all its links.
 */
final class Links
{
    public const DEFAULT = 'Default';
    /** How long a link can last, in days. 0 is forever. */
    public const DAYS = [0 => 'Never', 1 => 'After a day', 7 => 'After a week', 30 => 'After 30 days'];

    public static function url(array $bucket, string $path, string $label = self::DEFAULT, int $seconds = 0): string
    {
        $expires = $seconds > 0 ? base_convert((string) (time() + $seconds), 10, 36) : '';
        $token = self::sign(self::secret($label), $bucket['name'], $path, $expires) . ($expires === '' ? '' : ".$expires");
        return Buckets::url($bucket['name'], $path) . "?token=$token";
    }

    /** The manager's own link to a private file. It lasts an hour or two, and stays the same meanwhile so pictures can be cached. */
    public static function forManager(array $bucket, string $path): string
    {
        $expires = base_convert((string) ((intdiv(time(), 3600) + 2) * 3600), 10, 36);
        return Buckets::url($bucket['name'], $path) . '?token=' . self::sign(self::managerKey(), $bucket['name'], $path, $expires) . ".$expires";
    }

    private static function managerKey(): string
    {
        if (Meta::get('manager_link_key') === '') {
            Meta::set('manager_link_key', bin2hex(random_bytes(32)));
        }
        return Meta::get('manager_link_key');
    }

    public static function allows(array $bucket, string $path, string $token): bool
    {
        if (!preg_match('/^([A-Za-z0-9_-]{32})(?:\.([0-9a-z]{1,10}))?$/D', $token, $m)) {
            return false;
        }
        $expires = $m[2] ?? '';
        if ($expires !== '' && (int) base_convert($expires, 36, 10) <= time()) {
            return false;
        }
        if ($expires !== '' && hash_equals(self::sign(self::managerKey(), $bucket['name'], $path, $expires), $m[1])) {
            return true;
        }
        foreach (Db::all('SELECT id, secret, last_used_at FROM link_keys') as $key) {
            if (hash_equals(self::sign($key['secret'], $bucket['name'], $path, $expires), $m[1])) {
                // Playing one video takes many requests, so this is only written once a minute.
                if (($key['last_used_at'] ?? '') < gmdate('Y-m-d\TH:i:s\Z', time() - 60)) {
                    Db::run('UPDATE link_keys SET last_used_at = ? WHERE id = ?', [now(), $key['id']]);
                }
                return true;
            }
        }
        return false;
    }

    /** @return string[] with the default first, whether or not it has been used */
    public static function labels(): array
    {
        $labels = array_column(self::all(), 'label');
        return [self::DEFAULT, ...array_filter($labels, fn (string $l) => strcasecmp($l, self::DEFAULT) !== 0)];
    }

    public static function all(): array
    {
        return Db::all('SELECT id, label, created_at, last_used_at FROM link_keys ORDER BY label COLLATE NOCASE');
    }

    public static function turnOff(int $id): string
    {
        $label = Db::value('SELECT label FROM link_keys WHERE id = ?', [$id]);
        if ($label === false) {
            throw new HttpError(404, 'That label is already off.');
        }
        Db::run('DELETE FROM link_keys WHERE id = ?', [$id]);
        Activity::add("Turned off the links for $label");
        return $label;
    }

    /** The label's key, made the first time it's needed. */
    private static function secret(string $label): string
    {
        $label = trim($label);
        if ($label === '' || mb_strlen($label) > 40 || preg_match('/[\x00-\x1f\x7f]/', $label)) {
            throw new HttpError(422, 'Enter a label of up to 40 characters.');
        }
        $secret = Db::value('SELECT secret FROM link_keys WHERE label = ?', [$label]);
        if ($secret !== false) {
            return $secret;
        }
        Db::run('INSERT INTO link_keys (label, secret, created_at) VALUES (?, ?, ?) ON CONFLICT (label) DO NOTHING', [$label, bin2hex(random_bytes(32)), now()]);
        return Db::value('SELECT secret FROM link_keys WHERE label = ?', [$label]);
    }

    private static function sign(string $secret, string $bucket, string $path, string $expires): string
    {
        $signature = hash_hmac('sha256', "$bucket\n$path\n$expires", $secret, true);
        return strtr(base64_encode(substr($signature, 0, 24)), '+/', '-_');
    }
}
