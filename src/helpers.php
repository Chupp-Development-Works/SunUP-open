<?php
declare(strict_types=1);

/** An error that is safe to show to the caller. */
final class HttpError extends RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message);
    }
}

function env(string $key, string $default = ''): string
{
    $value = getenv($key);
    return $value === false || $value === '' ? $default : $value;
}

/** The Debian service keeps its settings in a file. Docker passes them in the environment, which wins. */
function load_settings(string $file): void
{
    if (!is_readable($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
        if (preg_match('/^([A-Z][A-Z0-9_]*)=(.*)$/', trim($line), $m) && getenv($m[1]) === false) {
            putenv($m[1] . '=' . preg_replace('/^([\'"])(.*)\\1$/', '$2', trim($m[2])));
        }
    }
}

function app_url(string $path = ''): string
{
    return rtrim(env('APP_URL', 'http://localhost:8080'), '/') . $path;
}

function files_url(string $path = ''): string
{
    return rtrim(env('FILES_URL', app_url()), '/') . $path;
}

function url_authority(string $url): string
{
    $parts = parse_url($url);
    return strtolower(($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : ''));
}

function on_files_host(): bool
{
    return has_separate_files_host() && strtolower($_SERVER['HTTP_HOST'] ?? '') === url_authority(files_url());
}

function has_separate_files_host(): bool
{
    return url_authority(files_url()) !== url_authority(app_url());
}

function data_dir(string $path = ''): string
{
    return rtrim(env('DATA_DIR', dirname(__DIR__) . '/data'), '/') . $path;
}

function max_upload_bytes(): int
{
    return (int) env('MAX_UPLOAD_MB', '2048') * 1024 * 1024;
}

function now(): string
{
    return gmdate('Y-m-d\TH:i:s\Z');
}

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function human_size(int $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    $n = (float) $bytes;
    while ($n >= 1024 && $i < count($units) - 1) {
        $n /= 1024;
        $i++;
    }
    return ($i === 0 ? (string) $bytes : number_format($n, $n < 10 ? 1 : 0)) . ' ' . $units[$i];
}

function human_date(?string $iso): string
{
    return $iso ? gmdate('M j, Y', (int) strtotime($iso)) : '';
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function redirect(string $url, int $status = 303): never
{
    header('Location: ' . $url, true, $status);
    exit;
}

/** Reads a scalar query or form value. Arrays (?a[]=1) are treated as missing. */
function input(array $source, string $key, string $default = ''): string
{
    $value = $source[$key] ?? $default;
    return is_scalar($value) ? trim((string) $value) : $default;
}

function valid_slug(string $slug): bool
{
    return preg_match('/^[a-z0-9](?:[a-z0-9-]{0,62}[a-z0-9])?$/D', $slug) === 1;
}

function clean_filename(string $name): string
{
    $name = basename(str_replace('\\', '/', $name));
    $name = trim((string) preg_replace('/[^A-Za-z0-9._+() -]/', '_', $name), ' .');
    if ($name === '' || strlen($name) > 180) {
        throw new HttpError(422, 'That file name is empty or too long.');
    }
    return $name;
}

function is_web_address(string $url): bool
{
    return preg_match('#^https?://#i', $url) === 1 && filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/** Text color that stays readable on the given accent. */
function on_accent(string $hex): string
{
    return luminance($hex) > 0.32 ? '#111111' : '#ffffff';
}

/** How bright a color looks, from 0 for black to 1 for white. */
function luminance(string $hex): float
{
    $lum = 0.0;
    foreach ([[1, 0.2126], [3, 0.7152], [5, 0.0722]] as [$at, $weight]) {
        $c = hexdec(substr($hex, $at, 2)) / 255;
        $lum += $weight * ($c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4);
    }
    return $lum;
}

/** From 1, the same, to 21, black on white. Small text needs 4.5. */
function contrast(string $a, string $b): float
{
    $pair = [luminance($a), luminance($b)];
    return (max($pair) + .05) / (min($pair) + .05);
}
