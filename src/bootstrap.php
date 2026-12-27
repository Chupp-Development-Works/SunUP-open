<?php
declare(strict_types=1);

define('SUNUP_VERSION', trim((string) file_get_contents(dirname(__DIR__) . '/VERSION')));

foreach (['helpers', 'Db', 'Version', 'Platform', 'Storage', 'Releases', 'Buckets', 'Links', 'Fleet', 'Meta', 'CloudflareAccess', 'Auth', 'Activity', 'Updates', 'Look', 'Downloads', 'Feeds', 'GithubMirror', 'Markdown', 'Api', 'Site', 'Admin'] as $file) {
    require __DIR__ . "/$file.php";
}

load_settings(env('SUNUP_SETTINGS', '/etc/sunup/sunup.env'));
date_default_timezone_set('UTC');
error_reporting(E_ALL);
ini_set('display_errors', PHP_SAPI === 'cli' ? '1' : '0');
ini_set('log_errors', '1');

set_error_handler(function (int $no, string $msg, string $file, int $line): bool {
    if (!(error_reporting() & $no)) {
        return false;
    }
    throw new ErrorException($msg, 0, $no, $file, $line);
});
