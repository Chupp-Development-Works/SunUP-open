<?php
declare(strict_types=1);

/**
 * Lets Cloudflare Access be the only sign-in for the manager.
 *
 * Access adds a signed token to every request it lets through. SunUP checks the signature, and
 * that the token was made for this very application: anyone can make a Cloudflare team, so a
 * valid signature alone proves nothing. Which application that is gets saved when the owner
 * switches this on, while signed in with the password.
 */
final class CloudflareAccess
{
    private const SKEW = 60;

    public static function isOn(): bool
    {
        return Meta::get('access_aud') !== '';
    }

    /** Changes whenever the trusted application does, so old sessions stop working. */
    public static function fingerprint(): string
    {
        return Meta::get('access_iss') . '|' . Meta::get('access_aud');
    }

    /**
     * Who Cloudflare says this is, or null. While this is off, the answer can come from anyone's
     * Cloudflare team, so it may only be shown, or passed to turnOn() after a password check.
     *
     * @return array{email: string, iss: string, aud: string, exp: int}|null
     */
    public static function visitor(): ?array
    {
        // Cloudflare recommends the header. The cookie is the same token, for proxies that drop headers.
        foreach ([$_SERVER['HTTP_CF_ACCESS_JWT_ASSERTION'] ?? '', $_COOKIE['CF_Authorization'] ?? ''] as $token) {
            if (is_string($token) && $token !== '' && ($visitor = self::verify($token))) {
                return $visitor;
            }
        }
        return null;
    }

    public static function turnOn(array $visitor): void
    {
        Db::tx(function () use ($visitor): void {
            Meta::set('access_iss', $visitor['iss']);
            Meta::set('access_aud', $visitor['aud']);
        });
    }

    public static function turnOff(): void
    {
        Meta::delete('access_aud');
        Meta::delete('access_iss');
    }

    private static function verify(string $token): ?array
    {
        $parts = explode('.', $token);
        if (strlen($token) > 8192 || count($parts) !== 3) {
            return null;
        }
        $head = json_decode(self::decode($parts[0]), true);
        $claims = json_decode(self::decode($parts[1]), true);
        if (!is_array($head) || !is_array($claims) || ($head['alg'] ?? '') !== 'RS256' || !is_string($head['kid'] ?? null)) {
            return null;
        }
        $iss = $claims['iss'] ?? '';
        $auds = array_values(array_filter((array) ($claims['aud'] ?? []), fn ($a) => is_string($a) && $a !== ''));
        $email = $claims['email'] ?? '';
        $exp = $claims['exp'] ?? 0;
        $nbf = $claims['nbf'] ?? 0;
        // Service tokens have no email address. They are for programs, which use SunUP's own API tokens.
        if (!is_string($iss) || !preg_match('#^https://[a-z0-9-]+\.cloudflareaccess\.com$#D', $iss) || !$auds
            || !is_string($email) || $email === '' || ($claims['type'] ?? 'app') !== 'app'
            || !is_int($exp) || $exp <= time() || !is_int($nbf) || $nbf > time() + self::SKEW) {
            return null;
        }
        $aud = $auds[0];
        if (self::isOn()) {
            $aud = Meta::get('access_aud');
            if ($iss !== Meta::get('access_iss') || !in_array($aud, $auds, true)) {
                return null;
            }
        }
        $key = self::key($iss, $head['kid']);
        if ($key === null || openssl_verify("$parts[0].$parts[1]", self::decode($parts[2]), $key, OPENSSL_ALGO_SHA256) !== 1) {
            return null;
        }
        return ['email' => $email, 'iss' => $iss, 'aud' => $aud, 'exp' => $exp];
    }

    private static function decode(string $part): string
    {
        return (string) base64_decode(strtr($part, '-_', '+/'));
    }

    /** Cloudflare changes its keys every few weeks, so an unknown one means look again, but not on every bad token. */
    private static function key(string $iss, string $kid): ?OpenSSLAsymmetricKey
    {
        $cache = json_decode(Meta::get('access_keys'), true) ?: ['iss' => '', 'at' => 0, 'keys' => []];
        $known = $cache['iss'] === $iss ? ($cache['keys'][$kid] ?? null) : null;
        $age = time() - $cache['at'];
        if (($known === null || $age > 86400) && $age >= ($cache['iss'] === $iss ? 60 : 5)) {
            $keys = self::fetchKeys($iss) ?? ($cache['iss'] === $iss ? $cache['keys'] : []);
            Meta::set('access_keys', json_encode(['iss' => $iss, 'at' => time(), 'keys' => $keys], JSON_THROW_ON_ERROR));
            $known = $keys[$kid] ?? null;
        }
        return is_string($known) ? (openssl_pkey_get_public($known) ?: null) : null;
    }

    private static function fetchKeys(string $iss): ?array
    {
        $ch = curl_init(env('ACCESS_CERTS_URL', "$iss/cdn-cgi/access/certs"));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FAILONERROR => true, CURLOPT_TIMEOUT => 5, CURLOPT_USERAGENT => 'sunup']);
        $data = json_decode((string) curl_exec($ch), true);
        if (!is_array($data['public_certs'] ?? null)) {
            error_log("sunup: could not get Cloudflare's sign-in keys from $iss: " . (curl_error($ch) ?: 'unexpected answer'));
            return null;
        }
        return array_column($data['public_certs'], 'cert', 'kid');
    }
}
