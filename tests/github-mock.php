<?php
// Stands in for api.github.com: php -S 127.0.0.1:PORT tests/github-mock.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/certs') {
    readfile(getenv('TEST_CERTS'));
    return;
}
if ($path === '/VERSION') {
    echo "99.0.0\n";
    return;
}
$base = 'http://' . $_SERVER['HTTP_HOST'];
$tauri = base64_encode("untrusted comment: signature from tauri secret key\nRUQ=\n");
$files = ['1' => 'linux build', '2' => 'windows build', '3' => $tauri, '4' => 'meta', '5' => 'beta build', '6' => 'damaged'];
if (preg_match('#^/assets/(\d)$#', $path, $m)) {
    echo $files[$m[1]];
    return;
}
$asset = fn (string $id, string $name, ?string $digest = null) => [
    'name' => $name, 'size' => strlen($files[$id]), 'url' => "$base/assets/$id", 'digest' => $digest ?? 'sha256:' . hash('sha256', $files[$id]),
];
$release = fn (string $tag, bool $pre, bool $draft, array $assets) => [
    'tag_name' => $tag, 'prerelease' => $pre, 'draft' => $draft, 'body' => "Notes for $tag", 'published_at' => '2026-01-02T03:04:05Z', 'assets' => $assets,
];
header('Content-Type: application/json');
echo json_encode([
    $release('v3.0.0', false, true, []),
    $release('v2.1.0', false, false, [$asset('6', 'app-linux-x64.AppImage', 'sha256:' . str_repeat('0', 64))]),
    $release('v2.0.0-beta.1', true, false, [$asset('5', 'app-linux-x64.AppImage')]),
    $release('app-v1.0.0', false, false, [$asset('1', 'app-linux-x64.AppImage'), $asset('2', 'app-setup-x64.exe'), $asset('3', 'app-linux-x64.AppImage.sig'), $asset('4', 'latest.yml')]),
    $release('weekly', false, false, [$asset('1', 'x.zip')]),
]);
