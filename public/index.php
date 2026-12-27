<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

// PHP's built-in server (development only) needs to be told to serve static files itself.
if (PHP_SAPI === 'cli-server' && preg_match('#^/(widget\.js|assets/[a-z0-9.-]+)$#D', (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$parts = $path === '/' ? [] : array_map('rawurldecode', explode('/', trim($path, '/')));
$isApi = ($parts[0] ?? '') === 'api';

try {
    if (!mb_check_encoding(implode('/', $parts), 'UTF-8') || str_contains(implode('', $parts), "\0")) {
        throw new HttpError(400, 'Bad request.');
    }
    $onFilesHost = has_separate_files_host() && strtolower($_SERVER['HTTP_HOST'] ?? '') === url_authority(files_url());
    $isFile = in_array($parts[0] ?? '', ['dl', 'cdn'], true);
    if ($onFilesHost && !$parts) {
        // People type this address to see if it works. There's no page here, so show them the real one.
        redirect(app_url('/'), 302);
    }
    if ($onFilesHost && !$isFile && !in_array($parts, [['healthz'], ['_logo']], true)) {
        throw new HttpError(404, 'Not found.');
    }
    if ($isFile && has_separate_files_host() && !$onFilesHost) {
        redirect(files_url($_SERVER['REQUEST_URI']), 302);
    }

    if ($isApi && ($parts[1] ?? '') === 'v1' && isset($parts[2])) {
        Api::handle($method, array_slice($parts, 2));
    }
    if (($parts[0] ?? '') === 'admin') {
        // The manager's address before 0.5.0. 307 keeps a form that was open during the update.
        $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
        redirect(app_url(implode('/', ['/manage', ...array_map('rawurlencode', array_slice($parts, 1))]) . ($query === '' ? '' : "?$query")), 307);
    }
    if (($parts[0] ?? '') === 'manage') {
        Admin::handle($method, array_slice($parts, 1));
    }
    if ($parts === ['_settings'] && $method === 'POST') {
        Look::saveVisitorChoice();
    }
    if ($method !== 'GET') {
        throw new HttpError(405, 'Method not allowed.');
    }
    if (($parts[0] ?? '') === 'feeds' && isset($parts[1])) {
        Feeds::handle($parts[1], array_slice($parts, 2));
    }
    Site::handle($parts);
} catch (HttpError $e) {
    fail($e->status, $e->getMessage(), $isApi);
} catch (Throwable $e) {
    error_log((string) $e);
    fail(500, 'Something went wrong on the server. The log has the details.', $isApi);
}

function fail(int $status, string $message, bool $json): never
{
    header('Cache-Control: no-store');
    if ($json) {
        header('Access-Control-Allow-Origin: *');
        json_out(['error' => $message], $status);
    }
    Site::error($status, $message);
}
