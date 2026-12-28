<?php
declare(strict_types=1);

final class Auth
{
    private const MAX_FAILURES = 10;
    private const WINDOW = 900;

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        Db::pdo(); // makes sure the data directory exists
        session_save_path(data_dir('/sessions'));
        session_name('sunup');
        session_set_cookie_params([
            'path' => '/', 'httponly' => true, 'samesite' => 'Strict',
            'secure' => str_starts_with(app_url(), 'https://'),
        ]);
        session_start(['use_strict_mode' => true, 'gc_maxlifetime' => 43200, 'gc_probability' => 1, 'gc_divisor' => 100]);
    }

    public static function isAdmin(): bool
    {
        if (!isset($_COOKIE['sunup'])) {
            return false;
        }
        self::startSession();
        return isset($_SESSION['admin']) && hash_equals(self::fingerprint(), $_SESSION['admin'])
            && time() < ($_SESSION['until'] ?? PHP_INT_MAX);
    }

    /** Tied to how people sign in, so changing the password or switching to Cloudflare signs everyone out. */
    private static function fingerprint(): string
    {
        $ways = self::ways();
        return hash('sha256', ($ways['cloudflare'] ? 'sunup-access|' . CloudflareAccess::fingerprint() : '')
            . ($ways['password'] ? 'sunup-session|' . env('ADMIN_PASSWORD') : ''));
    }

    /** @return array{cloudflare: bool, password: bool} how people may sign in. At least one is on. */
    public static function ways(): array
    {
        $cloudflare = CloudflareAccess::isOn();
        return ['cloudflare' => $cloudflare, 'password' => !$cloudflare || Meta::get('password_too') === '1'];
    }

    /**
     * Signs in someone Cloudflare has already checked. The session is needed because Access only
     * covers /manage, and uploads go to /api. It ends when the Cloudflare sign-in does.
     */
    public static function continueAs(array $visitor): void
    {
        if (!self::isAdmin() || $_SESSION['who'] !== $visitor['email']) {
            self::newSession($visitor['email']);
        }
        $_SESSION['until'] = $visitor['exp'];
    }

    private static function newSession(string $who): void
    {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION = ['admin' => self::fingerprint(), 'csrf' => bin2hex(random_bytes(32)), 'who' => $who];
    }

    private static function clientIp(): string
    {
        $header = env('TRUSTED_IP_HEADER');
        $value = $header === '' ? '' : ($_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $header))] ?? '');
        $ip = trim(explode(',', $value)[0]);
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    public static function login(string $password): void
    {
        self::checkPassword($password);
        self::newSession('Manager');
    }

    /** Keeps the person who changed how people sign in, while everyone else is signed out. */
    public static function stay(?array $visitor): void
    {
        $visitor ? self::continueAs($visitor) : self::newSession('Manager');
    }

    public static function checkPassword(string $password): void
    {
        $expected = env('ADMIN_PASSWORD');
        if (strlen($expected) < 12) {
            throw new HttpError(503, 'Admin sign-in is off. Set ADMIN_PASSWORD to at least 12 characters.');
        }
        $ip = self::clientIp();
        Db::run('DELETE FROM login_failures WHERE at < ?', [time() - self::WINDOW]);
        if ((int) Db::value('SELECT COUNT(*) FROM login_failures WHERE ip = ?', [$ip]) >= self::MAX_FAILURES) {
            throw new HttpError(429, 'Too many attempts. Try again in 15 minutes.');
        }
        if (!hash_equals(hash('sha256', $expected), hash('sha256', $password))) {
            Db::insert('login_failures', ['ip' => $ip, 'at' => time()]);
            throw new HttpError(403, 'Wrong password.');
        }
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];
        session_destroy();
    }

    public static function csrf(): string
    {
        return $_SESSION['csrf'] ?? '';
    }

    public static function checkCsrf(string $given): void
    {
        if (self::csrf() === '' || !hash_equals(self::csrf(), $given)) {
            throw new HttpError(403, 'Your session changed. Reload the page and try again.');
        }
    }

    public static function createToken(string $name, ?int $projectId): string
    {
        $token = 'dl_' . bin2hex(random_bytes(24));
        Db::insert('tokens', ['name' => $name, 'hash' => hash('sha256', $token), 'project_id' => $projectId, 'created_at' => now()]);
        return $token;
    }

    /**
     * Allows a signed-in admin, or an API token. Tokens limited to one project can't touch
     * other projects or buckets.
     */
    public static function requireWrite(?int $projectId = null, bool $anyToken = false): void
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/^Bearer (dl_[a-f0-9]{48})$/D', $header, $m)) {
            $token = Db::one('SELECT * FROM tokens WHERE hash = ?', [hash('sha256', $m[1])]) ?? throw new HttpError(401, 'Unknown API token.');
            if (!$anyToken && $token['project_id'] !== null && (int) $token['project_id'] !== $projectId) {
                throw new HttpError(403, 'This token is limited to another project.');
            }
            Db::run('UPDATE tokens SET last_used_at = ? WHERE id = ?', [now(), $token['id']]);
            Activity::$who = $token['name'];
            return;
        }
        if (self::isAdmin()) {
            self::checkCsrf($_SERVER['HTTP_X_CSRF'] ?? '');
            Activity::$who = $_SESSION['who'] ?? 'Manager';
            return;
        }
        throw new HttpError(401, 'Send an API token: Authorization: Bearer dl_...');
    }
}
