<?php
declare(strict_types=1);

/**
 * Lets people sign in to the manager through Cloudflare Access, alone or next to the password.
 *
 * Access adds a signed token to every request it lets through. SunUP checks the signature, and
 * that the token was made for this very application: anyone can make a Cloudflare team, so a
 * valid signature alone proves nothing. Which application that is gets saved when the owner
 * switches this on, while signed in another way.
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
        return self::from(self::trusted());
    }

    /** The team and application that may sign people in, or null while this is off. */
    public static function trusted(): ?array
    {
        return self::isOn() ? ['iss' => Meta::get('access_iss'), 'aud' => Meta::get('access_aud')] : null;
    }

    /** "my-team" from https://my-team.cloudflareaccess.com */
    public static function team(string $iss): string
    {
        return preg_replace('#^https://|\.cloudflareaccess\.com$#', '', $iss);
    }

    /** What someone typed as their team and application, in the form that tokens have it. */
    public static function read(string $team, string $aud): array
    {
        $team = self::team(rtrim(strtolower($team), '/'));
        if (!preg_match('/^[a-z0-9-]+$/D', $team)) {
            throw new HttpError(422, 'Enter your Cloudflare team name, such as my-team.');
        }
        if (!preg_match('/^[A-Za-z0-9_-]+$/D', $aud)) {
            throw new HttpError(422, "Enter the application's AUD tag. It's on the application's page in Cloudflare.");
        }
        return ['iss' => "https://$team.cloudflareaccess.com", 'aud' => $aud];
    }

    /** Who this visit is from, going by one team and application, or by any while $trust is null. */
    public static function from(?array $trust): ?array
    {
        // Cloudflare recommends the header. The cookie is the same token, for proxies that drop headers.
        foreach ([$_SERVER['HTTP_CF_ACCESS_JWT_ASSERTION'] ?? '', $_COOKIE['CF_Authorization'] ?? ''] as $token) {
            if (is_string($token) && $token !== '' && ($visitor = self::verify($token, $trust))) {
                return $visitor;
            }
        }
        return null;
    }

    /** @param array{iss: string, aud: string} $trust */
    public static function turnOn(array $trust, bool $keepPassword = false): void
    {
        Db::tx(function () use ($trust, $keepPassword): void {
            Meta::set('access_iss', $trust['iss']);
            Meta::set('access_aud', $trust['aud']);
            $keepPassword ? Meta::set('password_too', '1') : Meta::delete('password_too');
        });
    }

    public static function turnOff(): void
    {
        Meta::delete('access_aud');
        Meta::delete('access_iss');
        Meta::delete('password_too');
    }

    private static function verify(string $token, ?array $trust): ?array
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
        if ($trust) {
            $aud = $trust['aud'];
            if ($iss !== $trust['iss'] || !in_array($aud, $auds, true)) {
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
