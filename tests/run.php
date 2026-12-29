<?php
declare(strict_types=1);

/*
 * End-to-end tests over real HTTP: php tests/run.php
 * Starts its own server with throwaway data. To test a server behind nginx instead, start it
 * with an empty DATA_DIR, then set TEST_URL and the same environment here.
 */

$port = 18080;
$external = getenv('TEST_URL') ?: null;
$url = $external ?: "http://127.0.0.1:$port";
$data = getenv('DATA_DIR') ?: sys_get_temp_dir() . '/sunup-test-' . bin2hex(random_bytes(4));
foreach (['APP_URL' => $url, 'DATA_DIR' => $data, 'ADMIN_PASSWORD' => 'correct horse battery', 'GITHUB_API' => 'http://127.0.0.1:18081', 'PHP_CLI_SERVER_WORKERS' => '4', 'MAX_UPLOAD_MB' => '64', 'FILES_URL' => '', 'UPDATE_URL' => 'http://127.0.0.1:18081/VERSION', 'ACCESS_CERTS_URL' => 'http://127.0.0.1:18081/certs', 'TEST_CERTS' => sys_get_temp_dir() . '/sunup-test-certs-' . getmypid()] as $k => $v) {
    putenv("$k=$v");
}
$root = dirname(__DIR__);
$procs = [];
$serve = function (string $addr, array $args) use (&$procs, $root): void {
    $procs[] = proc_open([PHP_BINARY, '-S', $addr, ...$args], [1 => ['file', '/dev/null', 'w'], 2 => ["file", "/dev/null", "a"]], $pipes, $root);
};
$serve('127.0.0.1:18081', ['tests/github-mock.php']);
if (!$external) {
    $serve("127.0.0.1:$port", ['-t', 'public', 'public/index.php']);
}
register_shutdown_function(function () use (&$procs): void {
    foreach ($procs as $p) {
        proc_terminate($p);
    }
});
require "$root/src/bootstrap.php";
usleep(700000);

$passed = 0;
$failed = 0;
function check(string $name, bool $ok, mixed $detail = null): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    if (!$ok) {
        echo "FAIL  $name" . ($detail === null ? '' : '  ' . json_encode($detail)) . "\n";
    }
}
function http(string $method, string $path, mixed $body = null, array $headers = [], bool $json = true): array
{
    global $url;
    $ch = curl_init(str_starts_with($path, 'http') ? $path : $url . $path);
    $out = [];
    if (is_array($body) && $json) {
        $body = json_encode($body);
    } elseif (is_array($body) && !array_filter($body, fn ($v) => $v instanceof CURLFile)) {
        $body = http_build_query($body);
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_NOBODY => $method === 'HEAD', CURLOPT_PATH_AS_IS => true,
        CURLOPT_HEADERFUNCTION => function ($c, $h) use (&$out) {
            if (str_contains($h, ':')) {
                [$k, $v] = explode(':', $h, 2);
                $out[strtolower($k)] = trim($v);
            }
            return strlen($h);
        },
    ] + ($body === null ? [] : [CURLOPT_POSTFIELDS => $body]));
    $text = (string) curl_exec($ch);
    return ['status' => curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'headers' => $out, 'body' => $text, 'json' => json_decode($text, true)];
}
function cli(array $args, array $env = []): array
{
    global $root, $url, $token;
    $p = proc_open([PHP_BINARY, "$root/cli/sunup.php", ...$args], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env + ['SUNUP_URL' => $url, 'SUNUP_TOKEN' => $token] + getenv());
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    return [proc_close($p), $out, $err];
}

// Versions
foreach ([['1.0.0', '1.0.0-preview', 1], ['1.10.0', '1.9.9', 1], ['1.0', '1.0.0', 0], ['1.0.0-beta.2', '1.0.0-beta.10', -1], ['1.0.0-alpha', '1.0.0-alpha.1', -1], ['1.0.0-1', '1.0.0-alpha', -1], ['2.0.0+b1', '2.0.0+b2', 0], ['1.0.0-rc.0', '1.0.0-rc.00', 0]] as [$a, $b, $want]) {
    check("compare $a $b", Version::compare($a, $b) === $want && Version::compare($b, $a) === -$want, Version::compare($a, $b));
}
check('tags', Version::fromTag('v1.2.0') === '1.2.0' && Version::fromTag('kiosk-v1.2.0-rc.1') === '1.2.0-rc.1' && Version::fromTag('weekly') === null && Version::normalize('1.0<script>') === null);
foreach (['App-1.0-win-x64.exe' => ['windows', 'x64'], 'app-darwin-arm64.zip' => ['macos', 'arm64'], 'App.dmg' => ['macos', 'any'], 'app_1.0_amd64.deb' => ['linux', 'x64'], 'notes.zip' => ['any', 'any']] as $file => $want) {
    check("guess $file", Platform::guess($file) === $want, Platform::guess($file));
}
$md = Markdown::render("# Hi <script>\n- **a** `<b>`\n- [x](javascript:alert(1)) [y](https://e.com/?a=1&b=\"2)");
check('markdown escapes', !str_contains($md, '<script') && !str_contains($md, 'href="javascript') && !str_contains($md, '"2') && str_contains($md, '<li><strong>a</strong> <code>&lt;b&gt;</code></li>'), $md);

// Setup
$token = Auth::createToken('test', null);
Db::insert('projects', ['slug' => 'app', 'name' => 'App', 'created_at' => now()]);
Db::insert('projects', ['slug' => 'other', 'name' => 'Other', 'created_at' => now()]);
Db::insert('buckets', ['name' => 'web', 'created_at' => now()]);
$limited = Auth::createToken('limited', (int) Db::value("SELECT id FROM projects WHERE slug = 'other'"));
$auth = ["Authorization: Bearer $token", 'Content-Type: application/json'];
$dir = "$data/fixtures";
mkdir($dir, 0755, true);
$make = function (string $name, string $content) use ($dir): string {
    file_put_contents("$dir/$name", $content);
    return "$dir/$name";
};

// Auth
check('write needs a token', http('POST', '/api/v1/projects/app/releases', ['version' => '1.0.0'])['status'] === 401);
check('bad token', http('POST', '/api/v1/uploads', ['filename' => 'a', 'size' => 1], ['Authorization: Bearer dl_' . str_repeat('0', 48)])['status'] === 401);
$lim = ["Authorization: Bearer $limited"];
check('limited token: other project', http('POST', '/api/v1/projects/app/releases', ['version' => '1.0.0'], $lim)['status'] === 403);
check('limited token: buckets', http('POST', '/api/v1/buckets/web/files', ['upload_id' => 'x'], $lim)['status'] === 403);
check('limited token: own project', http('POST', '/api/v1/projects/other/releases', ['version' => '9.0.0'], $lim)['status'] === 201);
check('publishing without files is refused', http('PATCH', '/api/v1/projects/other/releases/9.0.0', ['status' => 'live'], $lim)['status'] === 409);
$r = http('GET', '/admin/projects/app?channel=beta');
check('the old address leads to the new one', $r['status'] === 307 && $r['headers']['location'] === "$url/manage/projects/app?channel=beta" && http('GET', '/admin')['headers']['location'] === "$url/manage" && str_starts_with(http('GET', '/admin//evil.example')['headers']['location'], "$url/manage/"));
check('admin needs sign-in', http('GET', '/manage')['headers']['location'] === "$url/manage/login");

// Publish with a file larger than one chunk
$big = random_bytes(17 * 1024 * 1024 + 123);
$r = cli(['publish', 'app', 'v1.0.0', $make('app-linux-x64.AppImage', $big), $make('app-setup-x64.exe', 'win1'), $make('app-mac.zip', 'mac1'), '--notes=First']);
check('cli publish', $r[0] === 0 && str_contains($r[1], 'app 1.0.0 is live'), $r);
$l = http('GET', '/api/v1/projects/app/latest?current=0.9.0&os=linux&arch=x64');
check('update offered', $l['json']['action'] === 'update' && $l['json']['latest']['asset']['filename'] === 'app-linux-x64.AppImage', $l['json']);
check('cors', ($l['headers']['access-control-allow-origin'] ?? '') === '*');
$dl = $l['json']['latest']['asset']['url'];
$d = http('GET', $dl);
check('download intact', $d['status'] === 200 && $d['body'] === $big && hash('sha256', $d['body']) === $l['json']['latest']['asset']['sha256'], $d['status']);
check('download headers', str_contains($d['headers']['content-disposition'] ?? '', 'attachment') && str_contains($d['headers']['content-security-policy'] ?? '', 'sandbox') && ($d['headers']['x-content-type-options'] ?? '') === 'nosniff', $d['headers']);
if (getenv('ACCEL_REDIRECT') === '1') {
    $range = http('GET', $dl, null, ['Range: bytes=100-199']);
    check('range request', $range['status'] === 206 && $range['body'] === substr($big, 100, 100), $range['status']);
    check('blobs are not public', http('GET', '/_blobs/' . Storage::relativePath(hash('sha256', $big)))['status'] === 404);
}
http('HEAD', $dl);
check('downloads counted once', (int) Db::value("SELECT downloads FROM assets WHERE filename = 'app-linux-x64.AppImage'") === 1);
check('same version: nothing to do', http('GET', '/api/v1/projects/app/latest?current=1.0.0&os=linux')['json']['action'] === 'none');
check('newer than server: nothing to do', http('GET', '/api/v1/projects/app/latest?current=5.0.0&os=linux')['json']['action'] === 'none');
check('stable link', http('GET', '/dl/app/latest/linux-x64')['headers']['location'] === $dl);
check('bad version', http('GET', '/api/v1/projects/app/latest?current=abc')['status'] === 422);
check('array params', http('GET', '/api/v1/projects/app/latest?current[]=1&os[]=x')['status'] === 200);
check('duplicate version', cli(['publish', 'app', '1.0.0', "$dir/app-setup-x64.exe"])[0] === 1);

// Published files can't be swapped
$up = function (string $content, string $name) use ($auth): string {
    $id = http('POST', '/api/v1/uploads', ['filename' => $name, 'size' => strlen($content)], $auth)['json']['id'];
    http('PUT', "/api/v1/uploads/$id?offset=0", $content, [$auth[0], 'Content-Type: application/octet-stream']);
    return $id;
};
check('replace refused', http('POST', '/api/v1/projects/app/releases/1.0.0/assets', ['upload_id' => $up('evil', 'app-setup-x64.exe')], $auth)['status'] === 409);
check('delete refused', http('DELETE', '/api/v1/projects/app/releases/1.0.0/assets/app-setup-x64.exe', null, $auth)['status'] === 409);
check('back to draft refused', http('PATCH', '/api/v1/projects/app/releases/1.0.0', ['status' => 'draft'], $auth)['status'] === 409);

// Upload edge cases
$id = http('POST', '/api/v1/uploads', ['filename' => '../../etc/pass wd?.txt', 'size' => 4], $auth)['json']['id'];
check('file name cleaned', Db::value('SELECT filename FROM uploads WHERE id = ?', [$id]) === 'pass wd_.txt');
check('wrong offset', http('PUT', "/api/v1/uploads/$id?offset=2", 'ab', [$auth[0], 'Content-Type: application/octet-stream'])['status'] === 409);
check('too much data', http('PUT', "/api/v1/uploads/$id?offset=0", 'abcdef', [$auth[0], 'Content-Type: application/octet-stream'])['status'] === 413 && http('GET', "/api/v1/uploads/$id", null, $auth)['json']['received'] === 0);
check('incomplete', http('POST', '/api/v1/buckets/web/files', ['upload_id' => $id], $auth)['status'] === 409);
check('over limit', http('POST', '/api/v1/uploads', ['filename' => 'x', 'size' => 65 * 1024 * 1024], $auth)['status'] === 413);

// A release without a file for the client's platform is skipped
cli(['publish', 'app', '1.0.1', $make('app-setup-x64.exe', 'win2')]);
check('windows-only hotfix hidden from linux', http('GET', '/api/v1/projects/app/latest?current=1.0.0&os=linux&arch=x64')['json']['action'] === 'none');
check('windows-only hotfix offered to windows', http('GET', '/api/v1/projects/app/latest?current=1.0.0&os=win32&arch=amd64')['json']['latest']['version'] === '1.0.1');

// Channels
cli(['publish', 'app', '1.2.0-beta.1', $make('app-linux-x64.AppImage', 'beta'), '--channel=beta']);
check('beta hidden from stable', http('GET', '/api/v1/projects/app/latest?os=linux')['json']['latest']['version'] === '1.0.0');
check('beta seen on beta', http('GET', '/api/v1/projects/app/latest?os=linux&channel=beta')['json']['latest']['version'] === '1.2.0-beta.1');

// Rollout
cli(['publish', 'app', '1.1.0', $make('app-linux-x64.AppImage', 'lin110'), $make('app-setup-x64.exe', 'win110'), $make('app-mac.zip', 'mac110'), '--rollout=30']);
$get = fn (string $i) => http('GET', "/api/v1/projects/app/latest?current=1.0.0&os=linux&arch=x64&id=$i")['json']['latest']['version'];
$ids = array_map(fn (int $i) => sprintf('install-%012d', $i), range(1, 200));
$in = array_values(array_filter($ids, fn ($i) => $get($i) === '1.1.0'));
check('about 30% of 200 included', count($in) > 38 && count($in) < 82, count($in));
check('no id: not in rollout', http('GET', '/api/v1/projects/app/latest?os=linux')['json']['latest']['version'] === '1.0.0');
check('rollout hidden from the public page', !str_contains(http('GET', '/app')['body'], '1.1.0'));
$yml = http('GET', '/feeds/app/electron/latest-linux.yml')['body'];
check('electron staging', str_contains($yml, 'stagingPercentage: 30') && str_contains($yml, base64_encode(hash('sha512', 'lin110', true))), $yml);
cli(['rollout', 'app', '1.1.0', '60']);
check('raising keeps earlier installs', array_filter($in, fn ($i) => $get($i) !== '1.1.0') === []);
cli(['rollout', 'app', '1.1.0', '100']);
check('100% reaches everyone', http('GET', '/api/v1/projects/app/latest?os=linux')['json']['latest']['version'] === '1.1.0');

// Fleet
http('GET', '/api/v1/projects/app/latest?current=1.1.0&os=linux&id=' . $ids[0]);
$counts = array_column(Fleet::counts((int) Releases::project('app')['id'], 'version'), 'n', 'label');
check('fleet counts', $counts == ['1.0.0' => 199, '1.1.0' => 1], $counts);
check('raw ids not stored', !Db::value('SELECT 1 FROM installs WHERE install_hash LIKE ?', ['install-%']));
check('bad id', http('GET', '/api/v1/projects/app/latest?current=1.0.0&id=short')['status'] === 422);

// Kill switch
cli(['pull', 'app', '1.1.0', 'Crashes on startup']);
$l = http('GET', '/api/v1/projects/app/latest?current=1.1.0&os=linux&arch=x64')['json'];
check('rollback offered', $l['action'] === 'rollback' && $l['latest']['version'] === '1.0.0' && $l['current'] == ['version' => '1.1.0', 'pulled' => true, 'message' => 'Crashes on startup'], $l);
check('pulled download is off', http('GET', '/dl/app/1.1.0/app-linux-x64.AppImage')['status'] === 410);
check('page shows the pull', str_contains(http('GET', '/app')['body'], 'Crashes on startup'));
cli(['restore', 'app', '1.1.0']);
check('restored', http('GET', '/dl/app/1.1.0/app-linux-x64.AppImage')['body'] === 'lin110');

// Feeds
$yml = http('GET', '/feeds/app/electron/latest.yml');
check('electron windows', $yml['status'] === 200 && str_contains($yml['body'], 'version: "1.1.0"') && str_contains($yml['body'], '/dl/app/1.1.0/app-setup-x64.exe'), $yml['body']);
check('electron mac', str_contains(http('GET', '/feeds/app/electron/latest-mac.yml')['body'], 'app-mac.zip'));
check('electron beta', str_contains(http('GET', '/feeds/app/electron/beta-linux.yml')['body'], '1.2.0-beta.1'));
check('electron arm64 has nothing', http('GET', '/feeds/app/electron/latest-linux-arm64.yml')['status'] === 404);
check('tauri without its signature: no update', http('GET', '/feeds/app/tauri/linux/x86_64/1.0.0')['status'] === 204);

// Signing
[$code, $out] = cli(['keygen', "$dir/test.key"]);
$public = trim(explode("\n", trim($out))[2]);
check('key file is private', $code === 0 && (fileperms("$dir/test.key") & 0777) === 0600);
Db::run('UPDATE projects SET public_key = ? WHERE slug = ?', [$public, 'app']);
file_put_contents("$dir/app-linux-x64.AppImage.sig", 'dGF1cmk=');
$files = [$make('app-linux-x64.AppImage', 'signed'), $make('App.dmg', 'dmg')];
$r = cli(['publish', 'app', '1.3.0', ...$files]);
check('unsigned refused', $r[0] === 1 && str_contains($r[2], 'only accepts signed'), $r);
cli(['keygen', "$dir/wrong.key"]);
$r = cli(['publish', 'app', '1.3.1', ...$files], ['SUNUP_KEY' => "$dir/wrong.key"]);
check('wrong key refused', $r[0] === 1 && str_contains($r[2], 'Signature check failed'), $r);
$r = cli(['publish', 'app', '1.3.1', ...$files], ['SUNUP_KEY' => "$dir/test.key"]);
check('failed publish can be run again', $r[0] === 0, $r);
$r = cli(['publish', 'app', '1.4.0', ...$files, '--sparkle'], ['SUNUP_KEY' => "$dir/test.key"]);
check('signed publish', $r[0] === 0, $r);
$l = http('GET', '/api/v1/projects/app/latest?os=linux&arch=x64')['json']['latest'];
$a = $l['asset'];
$text = "sunup-v1\napp\n{$l['version']}\n{$a['os']}\n{$a['arch']}\n{$a['filename']}\n{$a['size']}\n{$a['sha256']}\n";
check('client can verify', sodium_crypto_sign_verify_detached(base64_decode($a['signature']), $text, base64_decode($public)));
check('signature covers the version', !sodium_crypto_sign_verify_detached(base64_decode($a['signature']), str_replace('1.4.0', '1.5.0', $text), base64_decode($public)));
$t = http('GET', '/feeds/app/tauri/linux/x86_64/1.0.0');
check('tauri update', $t['status'] === 200 && $t['json']['signature'] === 'dGF1cmk=' && $t['json']['version'] === '1.4.0', $t['json']);
check('tauri up to date', http('GET', '/feeds/app/tauri/linux/x86_64/1.4.0')['status'] === 204);
preg_match('/<enclosure url="([^"]+)"[^>]* sparkle:edSignature="([^"]+)"/', http('GET', '/feeds/app/appcast.xml')['body'], $enc);
check('sparkle signature is over the file', sodium_crypto_sign_verify_detached(base64_decode($enc[2] ?? ''), 'dmg', base64_decode($public)) && str_ends_with($enc[1], '/App.dmg'));

// Buckets
$svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';
$r = cli(['upload', 'web', $make('logo.svg', $svg), '--folder=img/v1']);
check('bucket upload', trim($r[1]) === "$url/cdn/web/img/v1/logo.svg", $r);
$c = http('GET', '/cdn/web/img/v1/logo.svg');
check('bucket file', $c['body'] === $svg && $c['headers']['content-type'] === 'image/svg+xml' && $c['headers']['cache-control'] === 'public, max-age=3600' && str_contains($c['headers']['content-security-policy'], 'sandbox') && $c['headers']['access-control-allow-origin'] === '*', $c['headers']);
check('traversal in path refused', http('POST', '/api/v1/buckets/web/files', ['upload_id' => $up('x', 'x'), 'path' => 'a/../../b'], $auth)['status'] === 422);
check('traversal in url', in_array(http('GET', '/cdn/web/..%2f..%2fsunup.sqlite')['status'], [400, 404], true));
$old = Storage::blobPath(hash('sha256', $svg));
cli(['upload', 'web', $make('copy.svg', $svg)]);
http('DELETE', '/api/v1/buckets/web/files?path=copy.svg', null, $auth);
check('shared content survives a delete', is_file($old));
cli(['upload', 'web', $make('logo.svg', '<svg/>'), '--folder=img/v1']);
clearstatcache();
check('replaced content is served and the old blob is gone', http('GET', '/cdn/web/img/v1/logo.svg')['body'] === '<svg/>' && !is_file($old));

// GitHub mirror
Db::insert('projects', ['slug' => 'mirror', 'name' => 'Mirror', 'github_repo' => 'me/app', 'created_at' => now()]);
ob_start();
GithubMirror::runDue();
ob_end_clean();
$m = Releases::project('mirror');
$rows = array_column(Db::all('SELECT version, status, channel FROM releases WHERE project_id = ?', [$m['id']]), null, 'version');
check('mirror imports', ($rows['1.0.0']['status'] ?? '') === 'live' && ($rows['2.0.0-beta.1']['channel'] ?? '') === 'beta' && !isset($rows['3.0.0']), [$rows, $m['last_sync_result']]);
check('damaged download stays unpublished', ($rows['2.1.0']['status'] ?? '') === 'draft' && str_contains($m['last_sync_result'], 'damaged'), $m['last_sync_result']);
$p = http('GET', '/api/v1/projects/mirror')['json'];
check('mirror skips updater metadata', array_column($p['releases'][0]['assets'], 'filename') === ['app-linux-x64.AppImage', 'app-setup-x64.exe'], $p);
check('mirror keeps tauri signature', http('GET', '/feeds/mirror/tauri/linux/x86_64/0.1.0')['status'] === 200);
check('mirror is quiet until due', (function () { ob_start(); GithubMirror::runDue(); return ob_get_clean() === ''; })());
$kp = trim(explode("\n", trim(cli(['keygen', "$dir/m.key"])[1]))[2]);
Db::run("UPDATE projects SET public_key = ? WHERE slug = 'mirror'", [$kp]);
$r = cli(['sign', 'mirror', '1.0.0', $make('app-setup-x64.exe', 'not the same')], ['SUNUP_KEY' => "$dir/m.key"]);
check('sign refuses a different file', $r[0] === 1 && str_contains($r[2], 'differs'), $r);
$r = cli(['sign', 'mirror', '1.0.0', $make('app-setup-x64.exe', 'windows build')], ['SUNUP_KEY' => "$dir/m.key"]);
check('sign a mirrored file', $r[0] === 0, $r);

// Admin over HTTP
check('wrong password', http('POST', '/manage/login', ['password' => 'nope'], [], false)['status'] === 403);
check('cross-site sign-in refused', http('POST', '/manage/login', ['password' => 'correct horse battery'], ['Sec-Fetch-Site: cross-site'], false)['status'] === 403);
$login = http('POST', '/manage/login', ['password' => 'correct horse battery'], [], false);
$cookie = ['Cookie: ' . explode(';', $login['headers']['set-cookie'] ?? '')[0]];
check('sign in', $login['status'] === 303 && preg_match('/HttpOnly/i', $login['headers']['set-cookie']) === 1, $login['headers']);
foreach (['/manage', '/manage/update', '/manage/projects/app', '/manage/projects/app/installs', '/manage/projects/app/connect', '/manage/projects/app/settings', '/manage/projects/app/releases/1.4.0', '/manage/projects/other/releases/9.0.0', '/manage/projects/mirror', '/manage/buckets', '/manage/buckets/web', '/manage/tokens', '/', '/app', '/app?channel=beta', '/mirror', '/healthz'] as $page) {
    $r = http('GET', $page, null, $cookie);
    check("page $page", $r['status'] === 200, $r['status']);
}
preg_match('/data-csrf="([a-f0-9]+)"/', http('GET', '/manage', null, $cookie)['body'], $m);
$csrf = $m[1] ?? '';
check('csrf required on forms', http('POST', '/manage/projects/new', ['slug' => 'x', 'name' => 'x'], $cookie, false)['status'] === 403);
check('csrf required on api', http('POST', '/api/v1/uploads', ['filename' => 'a', 'size' => 1], $cookie)['status'] === 403);
check('csrf accepted on api', http('POST', '/api/v1/uploads', ['filename' => 'a', 'size' => 1], [...$cookie, "X-CSRF: $csrf"])['status'] === 201);
$form = fn (string $path, array $f, string $from = '/manage') => http('POST', $path, $f + ['csrf' => $csrf], [...$cookie, "Referer: $url$from"], false)['headers']['location'] ?? '';
check('add project', $form('/manage/projects/new', ['slug' => 'made', 'name' => '<b>Made</b>']) === "$url/manage/projects/made");
check('names are escaped', str_contains(http('GET', '/made')['body'], '&lt;b&gt;Made') && !str_contains(http('GET', '/made')['body'], '<b>Made'));
check('reserved address', $form('/manage/projects/new', ['slug' => 'admin', 'name' => 'x']) === "$url/manage");
check('the old project list leads home', http('GET', '/manage/projects', null, $cookie)['headers']['location'] === "$url/manage");
// What the New release window does
$winMine = [...$cookie, "X-CSRF: $csrf"];
$winNew = http('POST', '/api/v1/projects', ['name' => 'Fresh App 2!'], $winMine);
check('a release can make its project', $winNew['status'] === 201 && $winNew['json'] === ['slug' => 'fresh-app-2', 'name' => 'Fresh App 2!'], $winNew);
check('but not twice, without a name, or signed out', http('POST', '/api/v1/projects', ['name' => 'Fresh app 2'], $winMine)['status'] === 409 && http('POST', '/api/v1/projects', ['name' => ''], $winMine)['status'] === 422 && http('POST', '/api/v1/projects', ['name' => 'Nope'])['status'] === 401);
$winUp = http('POST', '/api/v1/uploads', ['filename' => 'Fresh-2.0.0-linux-arm64.zip', 'size' => 3], $winMine)['json'];
check('an upload says which platform its name means', $winUp['os'] === 'linux' && $winUp['arch'] === 'arm64');
http('PUT', "/api/v1/uploads/{$winUp['id']}?offset=0", 'abc', [...$winMine, 'Content-Type: application/octet-stream']);
http('POST', '/api/v1/projects/fresh-app-2/releases', ['version' => '2.0.0'], $winMine);
http('POST', '/api/v1/projects/fresh-app-2/releases/2.0.0/assets', ['upload_id' => $winUp['id'], 'os' => 'any', 'arch' => 'any'], $winMine);
http('PATCH', '/api/v1/projects/fresh-app-2/releases/2.0.0', ['status' => 'live', 'rollout' => 100], $winMine);
$winFresh = fn () => Releases::find((int) Releases::project('fresh-app-2')['id'], '2.0.0');
check('published from the window', $winFresh()['status'] === 'live' && $winFresh()['assets'][0]['os'] === 'any');
$winAt = '/manage/projects/fresh-app-2/releases/2.0.0';
$form("$winAt/asset-platform", ['filename' => $winUp['filename'] ?? 'Fresh-2.0.0-linux-arm64.zip', 'os' => 'windows', 'arch' => 'x64'], $winAt);
check('its platform can be corrected later', $winFresh()['assets'][0]['os'] === 'windows' && $winFresh()['assets'][0]['arch'] === 'x64');
$form("$winAt/asset-platform", ['filename' => 'Fresh-2.0.0-linux-arm64.zip', 'os' => 'beos', 'arch' => 'x64'], $winAt);
Db::run("UPDATE projects SET public_key = 'x' WHERE slug = 'fresh-app-2'");
$form("$winAt/asset-platform", ['filename' => 'Fresh-2.0.0-linux-arm64.zip', 'os' => 'macos', 'arch' => 'x64'], $winAt);
check('not to nonsense, and not under a signature', $winFresh()['assets'][0]['os'] === 'windows');
Db::run("UPDATE projects SET public_key = '' WHERE slug = 'fresh-app-2'");
Db::run("UPDATE releases SET channel = 'beta' WHERE version = '2.0.0' AND project_id = ?", [Releases::project('fresh-app-2')['id']]);
$winHome = http('GET', '/')['body'];
$winPage = http('GET', '/fresh-app-2')['body'];
check('a project with only a beta shows it', str_contains($winHome, '<span class="tag">Beta</span> 2.0.0') && str_contains($winPage, 'Version 2.0.0 <span class="tag">Beta</span>') && !str_contains($winPage, '?channel=stable'));
check('so do its button, links and update checks', http('GET', '/api/v1/projects/fresh-app-2')['json']['releases'][0]['version'] === '2.0.0'
    && http('GET', '/api/v1/projects/fresh-app-2/latest?current=1.0.0&os=windows&arch=x64')['json']['action'] === 'update'
    && str_contains(http('GET', '/dl/fresh-app-2/latest/windows', null, [], false)['headers']['location'] ?? '', '/dl/fresh-app-2/2.0.0/'));
check('but apps that ask for stable are not offered it', http('GET', '/api/v1/projects/fresh-app-2/latest?channel=stable')['json']['latest'] === null && http('GET', '/dl/fresh-app-2/latest/windows?channel=stable')['status'] === 404);
$winConnect = http('GET', '/manage/projects/fresh-app-2/connect', null, $cookie)['body'];
check('Connect lists the platforms that are out', str_contains($winConnect, '/dl/fresh-app-2/latest/windows-x64') && !str_contains($winConnect, '/latest/macos'));
Releases::deleteProject(Releases::project('fresh-app-2'));
$form('/manage/projects/made/settings', ['name' => 'Made', 'accent' => '#ff8800', 'homepage' => 'javascript:alert(1)']);
check('bad website refused', Releases::project('made')['homepage'] === '' && Releases::project('made')['accent'] === '');
$form('/manage/projects/made/settings', ['name' => 'Made', 'accent' => '#ff8800', 'homepage' => 'https://e.com', 'github_repo' => 'https://github.com/a/b.git', 'listed' => '1']);
check('settings saved', Releases::project('made')['github_repo'] === 'a/b' && Releases::project('made')['accent'] === '');
$form('/manage/projects/made/settings', ['name' => 'Made', 'own_accent' => '1', 'accent' => '#FF8800', 'listed' => '1']);
check('a project can have its own color', Releases::project('made')['accent'] === '#ff8800' && str_contains(http('GET', '/made')['body'], ':root{--accent:#ff8800;--on-accent:#111111}'));
check('delete needs the name', $form('/manage/projects/made/delete', ['confirm' => 'no'], '/manage/projects/made') === "$url/manage/projects/made" && Releases::project('made')['slug'] === 'made');
$form('/manage/projects/made/delete', ['confirm' => 'made']);
check('project deleted', !Db::value("SELECT 1 FROM projects WHERE slug = 'made'"));
$form('/manage/projects/app/releases/1.0.0/delete', ['confirm' => '1.0.0']);
clearstatcache();
check('release deleted with its blob', http('GET', $dl)['status'] === 404 && !is_file(Storage::blobPath(hash('sha256', $big))));
check('errors return to the form, never to another site', $form('/manage/projects/new', ['slug' => 'admin'], '@evil.example/x') === "$url/manage");
$log = array_column(Activity::latest(), 'who', 'what');
check('activity names who did it', ($log['Pulled App 1.1.0'] ?? '') === 'test' && ($log['Published Mirror 1.0.0'] ?? '') === 'GitHub mirror' && ($log['Deleted the project Made'] ?? '') === 'Manager' && isset($log['Published App 1.1.0 to 30%'], $log['Set App 1.1.0 to 60%'], $log['Added web/copy.svg']), $log);
check('update check', $form('/manage/update', []) === "$url/manage/update" && Updates::newer() === '99.0.0' && str_contains(http('GET', '/manage', null, $cookie)['body'], 'Update to <span>99.0.0</span>'));
check('open pages can ask for the new version', http('GET', '/manage/update/newer', null, $cookie)['json'] === ['version' => '99.0.0'] && http('GET', '/manage/update/newer')['status'] === 303);
Meta::set('latest_version', '');
Meta::set('latest_tried_at', gmdate('Y-m-d\TH:i:s\Z', time() - 540));
Updates::checkWhenDue();
$early = Updates::newer();
Meta::set('latest_tried_at', gmdate('Y-m-d\TH:i:s\Z', time() - 600));
Updates::checkWhenDue();
check('looks for a new version every ten minutes', $early === null && Updates::newer() === '99.0.0');

// Downloads per day
$before = Downloads::perDay();
$appId = (int) Releases::project('app')['id'];
$perApp = array_sum(Downloads::perDay($appId));
$asset = Db::one("SELECT r.version, a.filename FROM assets a JOIN releases r ON r.id = a.release_id WHERE r.project_id = ? AND r.status = 'live' LIMIT 1", [$appId]);
$file = '/dl/app/' . rawurlencode($asset['version']) . '/' . rawurlencode($asset['filename']);
http('GET', $file);
http('GET', $file, null, ['Range: bytes=5-']);
$after = Downloads::perDay();
check('downloads count by day', count($after) === 30 && array_key_last($after) === gmdate('Y-m-d') && end($after) === end($before) + 1 && array_sum(Downloads::perDay($appId)) === $perApp + 1, [end($before), end($after)]);
Db::insert('download_days', ['project_id' => $appId, 'day' => gmdate('Y-m-d', time() - 86400 * 40), 'n' => 500]);
check('older days stay out of the chart', Downloads::perDay() === $after && str_contains(http('GET', '/manage', null, $cookie)['body'], 'class="mark"'));
preg_match('/class="ticks"[^>]*><span>([\d,]+)</', Admin::chart(['2026-01-01' => 0, '2026-01-02' => 64]), $m);
check('chart tops out at a round number', $m[1] === '80');

// The Look tab
$look = fn (array $f) => $form('/manage/look', $f + ['layout' => 'split', 'name' => 'Shop <b>', 'visitor_themes' => '1'], '/manage/look');
$upload = function (string $path, string $file, array $f) use ($csrf, $cookie, $url): array {
    return http('POST', $path, $f + ['csrf' => $csrf, 'layout' => 'split', 'name' => 'Shop <b>', 'logo' => new CURLFile($file, 'image/png', 'logo.png')], [...$cookie, "Referer: $url/manage/look"], false);
};
check('page look', http('GET', '/manage/look', null, $cookie)['status'] === 200);
$look(['light_accent' => '#FFCC33', 'dark_accent' => '#112233', 'light_top' => '#000000', 'heading' => 'serif', 'text' => 'code', 'radius' => '7', 'width' => '900', 'size' => '18', 'scheme' => 'light', 'description' => 'Ours & yours', 'home' => 'https://www.shop.example/x', 'footer' => '<i>Bye</i>', 'manage_link' => '1', 'css' => '.box { color: red }']);
$home = http('GET', '/');
check('look shows on the front page', str_contains($home['body'], 'Shop &lt;b&gt;') && str_contains($home['body'], 'Ours &amp; yours') && str_contains($home['body'], '>shop.example<') && str_contains($home['body'], '&lt;i&gt;Bye') && str_contains($home['body'], "href=\"$url/manage\"") && str_contains($home['body'], '/layout-split.css') && str_contains($home['body'], '>.box { color: red }</style>'));
check('every choice reaches the page', !array_filter([':root{color-scheme:light;', '--accent:light-dark(#ffcc33, #112233);', '--on-accent:light-dark(#111111, #ffffff);', '--font:"SunUP Code"', '--heading-font:"SunUP Serif"', '--radius:7px;', '--width:900px;', '--size:18px;'], fn (string $part) => !str_contains($home['body'], $part)));
check('and the text on top of a color stays readable', str_contains($home['body'], '--on-top:light-dark(#ffffff, '));
check('the credit always shows', str_contains($home['body'], 'Powered by SunUP') && str_contains(http('GET', '/app')['body'], 'Powered by SunUP'));
check('the button on other websites follows', preg_match('/^#[0-9a-f]{6}$/D', http('GET', '/api/v1/projects/mirror')['json']['project']['accent'] ?? '') === 1 && Look::buttonColor(['accent' => '']) === '#ffcc33' && Look::buttonColor(['accent' => '#123456']) === '#123456');
foreach (['no such layout' => ['layout' => '../style'], 'no such font' => ['heading' => 'x;}'], 'an impossible size' => ['width' => '99999'], 'light or dark that is neither' => ['scheme' => 'x;}'], 'no name' => ['name' => ''], 'a script as the website' => ['home' => 'javascript:alert(1)'], 'a color that is not one' => ['dark_accent' => 'red;}'], 'CSS that ends the style tag' => ['css' => 'a{}</STYLE><script>'], 'too much CSS' => ['css' => str_repeat('a', 20001)]] as $what => $bad) {
    $look($bad);
    check("look refuses $what", Look::saved()['layout'] === 'split' && Look::saved()['heading'] === 'serif' && Look::saved()['width'] === 900 && Look::saved()['scheme'] === 'light' && Look::saved()['name'] === 'Shop <b>' && Look::saved()['home'] === 'https://www.shop.example/x' && Look::saved()['colors']['dark']['accent'] === '#112233' && Look::saved()['css'] === '.box { color: red }');
}
check('a refused form keeps what was typed', str_contains(http('GET', '/manage/look', null, $cookie)['body'], str_repeat('a', 20001)) && !str_contains(http('GET', '/manage/look', null, $cookie)['body'], str_repeat('a', 20001)));
$png = "$dir/logo.png";
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
$r = $upload('/manage/look/preview', $png, ['name' => 'Not yet']);
$seen = http('GET', '/manage/look/preview?page=app', null, $cookie);
check('live view shows changes before they are saved', $r['json']['problem'] === '' && str_starts_with($r['json']['css'], ':root{') && str_contains($seen['body'], 'Not yet') && str_contains($seen['body'], 'src="data:image/png;base64,') && str_contains($seen['headers']['content-security-policy'], "frame-ancestors 'self'"));
check('visitors do not see them', !str_contains(http('GET', '/app')['body'], 'Not yet') && str_contains(http('GET', '/app')['headers']['content-security-policy'], "frame-ancestors 'none'") && http('GET', '/manage/look/preview')['status'] === 303);
check('live view names a problem', http('POST', '/manage/look/preview', ['csrf' => $csrf, 'layout' => 'split'], $cookie, false)['json'] === ['problem' => 'Enter a name.']);
check('live view has an example', str_contains(http('GET', '/manage/look/preview?page=_example', null, $cookie)['body'], 'Example app'));
$upload('/manage/look', $png, ['visitor_themes' => '1']);
$logo = http('GET', '/_logo');
$inManager = http('GET', '/manage/look', null, $cookie)['body'];
check('the manager carries the logo', preg_match('#<link rel="icon" href="/_logo\?v=\d+">#', $inManager) === 1 && preg_match('#class="brand" href="/manage"><img src="/_logo\?v=\d+"#', $inManager) === 1 && str_contains(http('GET', '/manage/login')['body'], 'src="/_logo?v='));
check('logo saved', $logo['headers']['content-type'] === 'image/png' && $logo['body'] === file_get_contents($png) && str_contains(http('GET', '/')['body'], '/_logo?v='));
file_put_contents("$dir/fake.png", '<html><script>alert(1)</script>');
$upload('/manage/look', "$dir/fake.png", []);
file_put_contents("$dir/huge.png", file_get_contents($png) . str_repeat('x', 200 * 1024));
$upload('/manage/look', "$dir/huge.png", []);
check('bad logos refused', http('GET', '/_logo')['body'] === file_get_contents($png));
file_put_contents("$dir/logo.svg", '<?xml version="1.0"?><!-- hi --><svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
$upload('/manage/look', "$dir/logo.svg", ['visitor_themes' => '1']);
$logo = http('GET', '/_logo');
check('an SVG logo cannot run scripts', $logo['headers']['content-type'] === 'image/svg+xml' && str_contains($logo['headers']['content-security-policy'], "default-src 'none'") && str_contains($logo['headers']['content-security-policy'], 'sandbox'));
$look(['remove_logo' => '1']);
check('logo removed', http('GET', '/_logo')['status'] === 404 && !str_contains(http('GET', '/')['body'], '/_logo'));
$mine = ['Cookie: sunup_theme=ink; sunup_mode=dark'];
check('visitors can pick their own', str_contains(http('GET', '/', null, $mine)['body'], '/layout-journal.css') && str_contains(http('GET', '/', null, $mine)['body'], 'data-mode="dark"') && str_contains(http('GET', '/', null, ['Cookie: sunup_theme=../x; sunup_mode=}'])['body'], '/layout-split.css'));
$r = http('POST', '/_settings', ['theme' => 'ink', 'mode' => 'dark', 'back' => '//evil.example'], [], false);
check('their choice is a cookie, and never leads off this site', $r['headers']['location'] === "$url/" && str_contains($r['headers']['set-cookie'], 'sunup_mode=dark'), $r['headers']);
$look(['visitor_themes' => '0']);
$inManager = http('GET', '/manage', null, $cookie)['body'];
check('the manager carries the name', str_contains($inManager, 'alt=""> Shop &lt;b&gt;</a>') && str_contains($inManager, ' - Shop &lt;b&gt;</title>'));
check('unless that is turned off', str_contains(http('GET', '/', null, $mine)['body'], '/layout-split.css') && !str_contains(http('GET', '/')['body'], '/_settings'));
check('look changes are in the activity', in_array('Changed the look: visitor settings', array_column(Activity::latest(), 'what'), true));
foreach (Look::looks() as $id => $l) {
    $c = $l['design']['colors'];
    $readable = fn (array $set) => contrast($set['ink'], $set['bg']) >= 7 && contrast($set['ink'], $set['card']) >= 7 && contrast($set['accent'], $set['top']) >= 2;
    check("look $id is complete and easy to read", Look::problem($l['design'] + Look::saved()) === null && $readable($c['light']) && $readable($c['dark']));
}
foreach (array_keys(Look::PALETTES) as $id) {
    $sets = Look::palette($id);
    check("colors $id: text on buttons and the top area is readable", !array_filter($sets, fn (array $set) => contrast(on_accent($set['accent']), $set['accent']) < 4 || contrast(on_accent($set['top']), $set['top']) < 4.5));
}
foreach (array_keys(Look::LAYOUTS) as $id) {
    check("layout $id has its stylesheet", http('GET', "/assets/layout-$id.css")['status'] === 200);
}
check('the CSS list names every variable', array_keys(Look::VARIABLES) === array_keys(Look::variables(Look::saved())));
$before = Meta::get('look');
Meta::set('look', '{"theme":"banner","name":"Old","accent":"#aa0000","logo":0}');
$old = Look::saved();
check('a look from before 0.11 carries over', $old['layout'] === 'banner' && $old['name'] === 'Old' && $old['colors']['light']['accent'] === '#aa0000' && $old['colors']['dark']['accent'] === '#aa0000' && !isset($old['theme'], $old['accent']) && Look::problem($old) === null);
Meta::set('look', $before);
file_put_contents("$dir/settings.env", "# comment\nSUNUP_TEST_A='x \$y #z'\nSUNUP_TEST_B=plain\nAPP_URL=ignored\n");
load_settings("$dir/settings.env");
check('settings file', env('SUNUP_TEST_A') === 'x $y #z' && env('SUNUP_TEST_B') === 'plain' && env('APP_URL') === $url);
// Only files that could act as a page are locked down. The lock stops browsers from playing a video.
foreach (['mp4' => false, 'mp3' => false, 'pdf' => false, 'png' => false, 'svg' => true, 'html' => true, 'xml' => true, 'txt' => true, 'unknown' => true] as $type => $locked) {
    http('POST', '/api/v1/buckets/web/files', ['upload_id' => $up("kind.$type", "kind $type"), 'path' => "kind.$type"], $auth);
    $r = http('GET', "/cdn/web/kind.$type");
    check("a hosted $type file is " . ($locked ? 'locked down' : 'free to play'), $r['status'] === 200 && isset($r['headers']['content-security-policy']) === $locked && $r['headers']['x-content-type-options'] === 'nosniff', $r['headers']);
}

// Private buckets
$form('/manage/buckets/new', ['name' => 'secret', 'private' => '1']);
foreach (['a.txt', 'dir/b c.txt'] as $path) {
    $made = http('POST', '/api/v1/buckets/secret/files', ['upload_id' => $up("body of $path", 'x.txt'), 'path' => $path], $auth)['json'];
}
check('an upload to a private bucket gives a link that opens', str_contains($made['url'], '/cdn/secret/dir/b%20c.txt?token=') && http('GET', $made['url'])['body'] === 'body of dir/b c.txt', $made);
$link = fn (array $f) => http('POST', '/manage/buckets/secret/link', $f + ['csrf' => $csrf, 'path' => 'a.txt', 'label' => '', 'new_label' => 'Discord', 'days' => '0'], $cookie, false);
$discord = $link([])['json'];
$r = http('GET', $discord['url']);
check('a labeled link opens the file', $r['status'] === 200 && $r['body'] === 'body of a.txt' && $r['headers']['cache-control'] === 'private, no-cache' && $r['headers']['x-robots-tag'] === 'noindex', $r['headers']);
check('the link does not give away its label', stripos(http('GET', $discord['url'])['body'] . json_encode($r['headers']) . $discord['url'], 'discord') === false);
$token = explode('?token=', $discord['url'])[1];
$missing = http('GET', '/cdn/secret/nothing.txt');
// Each page has a random code for its style tags.
$plain = fn (string $html) => preg_replace('/nonce="[^"]+"/', '', $html);
$flipped = ($token[0] === 'A' ? 'B' : 'A') . substr($token, 1);
foreach (['no token' => '/cdn/secret/a.txt', 'an empty one' => '/cdn/secret/a.txt?token=', 'a wrong one' => "/cdn/secret/a.txt?token=$flipped", 'an array' => '/cdn/secret/a.txt?token[]=x', 'a made-up end date' => "/cdn/secret/a.txt?token=$token.zzzzzz", 'a missing bucket' => '/cdn/not-a-bucket/a.txt'] as $what => $path) {
    $r = http('GET', $path);
    check("private: $what looks like a missing file", $r['status'] === 404 && $plain($r['body']) === str_replace('/cdn/secret/nothing.txt', explode('?', $path)[0], $plain($missing['body'])) && $r['headers']['cache-control'] === $missing['headers']['cache-control'], $r['status']);
}
check('a token opens only its own file', http('GET', "/cdn/secret/dir/b%20c.txt?token=$token")['status'] === 404);
$soon = Links::url(Buckets::find('secret'), 'a.txt', 'Discord', 1);
$works = http('GET', $soon)['status'];
[$base36, $sig] = [base_convert((string) (time() + 9999), 10, 36), explode('.', explode('?token=', $soon)[1])[0]];
sleep(2);
check('a link ends on time, and nobody can extend it', $works === 200 && http('GET', $soon)['status'] === 404 && http('GET', "/cdn/secret/a.txt?token=$sig.$base36")['status'] === 404 && http('GET', "/cdn/secret/a.txt?token=$sig")['status'] === 404);
check('labels ignore case', $link(['new_label' => ' discord '])['json'] === $discord);
check('bad link requests', $link(['new_label' => ''])['status'] === 422 && $link(['new_label' => str_repeat('x', 41)])['status'] === 422 && $link(['days' => '5'])['status'] === 422 && $link(['path' => 'gone.txt'])['status'] === 404 && http('POST', '/manage/buckets/secret/link', ['path' => 'a.txt'], $cookie, false)['status'] === 403);
$page = http('GET', '/manage/buckets/secret', null, $cookie)['body'];
check('the manager offers the labels', str_contains($page, '<option>Default</option><option>Discord</option>') && str_contains(http('GET', '/manage/buckets/secret?folder=dir', null, $cookie)['body'], 'data-link="dir/b c.txt"'));
$r = http('GET', '/manage/buckets/secret/open?path=dir/b%20c.txt', null, $cookie);
check('the manager can open private files', $r['status'] === 302 && http('GET', $r['headers']['location'])['status'] === 200 && http('GET', '/manage/buckets/secret/open?path=a.txt')['headers']['location'] === "$url/manage/login");
$id = Db::value("SELECT id FROM link_keys WHERE label = 'Discord'");
check('opening a link is noted', Db::value('SELECT last_used_at FROM link_keys WHERE id = ?', [$id]) !== null && str_contains(http('GET', '/manage/buckets', null, $cookie)['body'], '<td>Discord</td>'));
$form('/manage/links', ['id' => (string) $id]);
check('turning a label off ends its links, and only those', http('GET', $discord['url'])['status'] === 404 && http('GET', $made['url'])['status'] === 200);
$again = $link([])['json'];
check('the label can be used again, with new links', $again['url'] !== $discord['url'] && http('GET', $again['url'])['status'] === 200 && http('GET', $discord['url'])['status'] === 404);
check('other buckets stay public', http('GET', '/cdn/web/kind.mp4')['status'] === 200 && http('GET', '/cdn/web/kind.mp4')['headers']['cache-control'] === 'public, max-age=3600' && !isset(http('GET', '/cdn/web/kind.mp4')['headers']['x-robots-tag']));
$form('/manage/buckets/secret', ['max_age' => '3600', 'private' => '0']);
check('a private bucket can be made public', http('GET', '/cdn/secret/a.txt')['status'] === 200 && http('GET', $again['url'])['status'] === 200);
$form('/manage/buckets/secret', ['max_age' => '3600', 'private' => '1']);
check('and private again', http('GET', '/cdn/secret/a.txt')['status'] === 404);

// The Files tab
$form('/manage/buckets/new', ['name' => 'tidy']);
foreach (['one.txt', 'two.txt', 'pics/a.png', 'pics/deep/b.png', 'pics/deep/two.txt'] as $path) {
    http('POST', '/api/v1/buckets/tidy/files', ['upload_id' => $up("tidy $path", 'x'), 'path' => $path], $auth);
}
$paths = fn () => array_column(Db::all("SELECT path FROM bucket_files WHERE bucket_id = (SELECT id FROM buckets WHERE name = 'tidy') ORDER BY path"), 'path');
$list = fn (string $q) => http('GET', "/manage/buckets/tidy$q", null, $cookie)['body'];
check('folders open one at a time', str_contains($list(''), '?folder=pics"') && str_contains($list(''), '>one.txt<') && !str_contains($list(''), 'data-path="pics') && str_contains($list('?folder=pics'), '?folder=pics%2Fdeep"') && str_contains($list('?folder=pics/deep'), '>b.png<'));
check('search looks in every folder', str_contains($list('?search=TWO'), '>two.txt<') && str_contains($list('?search=TWO'), '>pics/deep/two.txt<') && !str_contains($list('?search=TWO'), '>one.txt<') && str_contains($list('?search=%3Cb%3E'), '&lt;b&gt;'));
$do = fn (string $action, array $f, string $q = '') => $form("/manage/buckets/tidy/$action", $f, "/manage/buckets/tidy$q");
check('move several, and return to the same folder', $do('files', ['do' => 'move', 'to' => '/new place/', 'paths' => ['one.txt', 'pics/a.png']], '?folder=pics&x=1') === "$url/manage/buckets/tidy?folder=pics" && $paths() === ['new place/a.png', 'new place/one.txt', 'pics/deep/b.png', 'pics/deep/two.txt', 'two.txt']);
$do('files', ['do' => 'move', 'to' => 'same', 'paths' => ['two.txt', 'pics/deep/two.txt']]);
$do('files', ['do' => 'move', 'to' => 'pics/deep', 'paths' => ['new place/one.txt', 'two.txt']]);
$do('files', ['do' => 'move', 'to' => '../..', 'paths' => ['two.txt']]);
$do('files', ['do' => 'move', 'to' => 'x', 'paths' => ['two.txt', 'nope.txt']]);
$do('files', ['do' => 'delete', 'paths' => ['two.txt', 'nope.txt']]);
$do('files', ['do' => 'delete']);
check('a clash or a mistake changes nothing', $paths() === ['new place/a.png', 'new place/one.txt', 'pics/deep/b.png', 'pics/deep/two.txt', 'two.txt'], $paths());
$do('rename', ['path' => 'two.txt', 'to' => 'page.svg']);
$r = http('GET', '/cdn/tidy/page.svg');
check('rename keeps the file and follows its new kind', $r['body'] === 'tidy two.txt' && $r['headers']['content-type'] === 'image/svg+xml' && isset($r['headers']['content-security-policy']) && http('GET', '/cdn/tidy/two.txt')['status'] === 404);
$do('files', ['do' => 'delete', 'paths' => ['page.svg', 'pics/deep/two.txt']]);
clearstatcache();
check('delete several', $paths() === ['new place/a.png', 'new place/one.txt', 'pics/deep/b.png'] && !is_file(Storage::blobPath(hash('sha256', 'tidy two.txt'))) && is_file(Storage::blobPath(hash('sha256', 'tidy one.txt'))));
$form('/manage/buckets/tidy', ['max_age' => '60', 'private' => '1']);
preg_match('#class="thumb"><img src="([^"]+)"#', $list('?folder=pics/deep'), $m);
$keys = Db::value('SELECT COUNT(*) FROM link_keys');
check('small pictures show in the list, private ones too', http('GET', html_entity_decode($m[1] ?? '/x'))['body'] === 'tidy pics/deep/b.png' && http('GET', explode('?', $m[1] ?? '/x')[0])['status'] === 404 && Db::value('SELECT COUNT(*) FROM link_keys') === $keys);
$r = http('GET', '/api/v1/buckets/tidy/files?search=one', null, $auth);
check('the API lists files, for tokens only', array_column($r['json']['files'], 'path') === ['new place/one.txt'] && http('GET', '/api/v1/buckets/tidy/files')['status'] === 401);

// A second address that's only for files
if (!$external) {
    putenv('FILES_URL=http://127.0.0.1:18082');
    $serve('127.0.0.1:18082', ['-t', 'public', 'public/index.php']);
    putenv('FILES_URL=');
    usleep(700000);
    $files = 'http://127.0.0.1:18082';
    $look([]);
    $r = http('GET', "$files/");
    check('the files address by itself leads to the download pages', $r['status'] === 302 && $r['headers']['location'] === "$url/", $r['headers']);
    check('it still serves files', http('GET', $files . $file)['status'] === 200 && http('GET', "$files/healthz")['json'] === ['ok' => true]);
    $r = http('GET', "$files/manage");
    check('its error page has no settings, which could not be saved there', str_contains($r['body'], 'Powered by SunUP') && !str_contains($r['body'], '/_settings') && str_contains(http('GET', '/no-such-page')['body'], '/_settings'));
    check('but no pages, and never the manager', $r['status'] === 404 && str_contains($r['body'], "href=\"$url/\"") && http('GET', "$files/app")['status'] === 404 && http('GET', "$files/api/v1/projects/app")['status'] === 404);
}
// Cloudflare Access as the only sign-in
$rsa = openssl_pkey_new(['private_key_bits' => 2048]);
$stranger = openssl_pkey_new(['private_key_bits' => 2048]);
file_put_contents(getenv('TEST_CERTS'), json_encode(['public_certs' => [['kid' => 'k1', 'cert' => openssl_pkey_get_details($rsa)['key']]]]));
$b64 = fn (string $x) => rtrim(strtr(base64_encode($x), '+/', '-_'), '=');
$jwt = function (array $claims = [], array $head = [], $key = null) use ($rsa, $b64): string {
    $claims += ['iss' => 'https://team.cloudflareaccess.com', 'aud' => ['app-aud'], 'email' => 'me@example.com', 'type' => 'app', 'iat' => time(), 'nbf' => time(), 'exp' => time() + 600];
    $body = $b64(json_encode($head + ['alg' => 'RS256', 'kid' => 'k1'])) . '.' . $b64(json_encode($claims));
    openssl_sign($body, $sig, $key ?? $rsa, OPENSSL_ALGO_SHA256);
    return $body . '.' . $b64($sig);
};
$cf = fn (string $token) => ["Cf-Access-Jwt-Assertion: $token"];
$sess = fn (array $r) => 'Cookie: ' . explode(';', $r['headers']['set-cookie'] ?? '')[0];
check('no Cloudflare, no offer', !str_contains(http('GET', '/manage/login')['body'], 'only_cloudflare'));
check('Cloudflare alone does not skip the password while off', http('GET', '/manage', null, $cf($jwt()))['headers']['location'] === "$url/manage/login");
check('offer names the visitor', str_contains(http('GET', '/manage/login', null, $cf($jwt()))['body'], 'me@example.com'));
check('wrong password switches nothing', http('POST', '/manage/login', ['password' => 'nope', 'only_cloudflare' => '1'], $cf($jwt()), false)['status'] === 403 && !CloudflareAccess::isOn());
http('POST', '/manage/login', ['password' => 'correct horse battery', 'only_cloudflare' => '1'], $cf($jwt()), false);
check('switched on', CloudflareAccess::isOn());
$r = http('GET', '/manage', null, $cf($jwt()));
check('no password any more', $r['status'] === 200 && str_contains($r['body'], 'Signed in with Cloudflare') && str_contains($r['body'], 'me@example.com'), $r['status']);
check('sign-in page is skipped', http('GET', '/manage/login', null, $cf($jwt()))['headers']['location'] === "$url/manage");
check('cookie works too', http('GET', '/manage', null, ['Cookie: CF_Authorization=' . $jwt()])['status'] === 200);
check('old password session is out', http('GET', '/manage', null, $cookie)['status'] === 403 && http('POST', '/api/v1/uploads', ['filename' => 'a', 'size' => 1], [...$cookie, "X-CSRF: $csrf"])['status'] === 401);
check('password is not accepted', http('POST', '/manage/login', ['password' => 'correct horse battery'], [], false)['status'] === 403);
foreach ([
    'nothing' => '', 'garbage' => 'a.b.c', 'expired' => $jwt(['exp' => time() - 1]), 'not valid yet' => $jwt(['nbf' => time() + 600]),
    'another application' => $jwt(['aud' => ['other-aud']]), 'another team' => $jwt(['iss' => 'https://evil.cloudflareaccess.com']),
    'a made-up issuer' => $jwt(['iss' => 'https://team.cloudflareaccess.com.evil.example']), 'a service token' => $jwt(['email' => '', 'common_name' => 'bot']),
    'signed by a stranger' => $jwt([], [], $stranger), 'unknown key' => $jwt([], ['kid' => 'k9']), 'no signature' => preg_replace('/[^.]+$/', '', $jwt([], ['alg' => 'none'])),
    'HMAC with the public key' => (function () use ($b64, $rsa) {
        $t = $b64('{"alg":"HS256","kid":"k1"}') . '.' . $b64(json_encode(['iss' => 'https://team.cloudflareaccess.com', 'aud' => ['app-aud'], 'email' => 'me@example.com', 'exp' => time() + 600]));
        return $t . '.' . $b64(hash_hmac('sha256', $t, openssl_pkey_get_details($rsa)['key'], true));
    })(),
    'edited' => (function () use ($jwt, $b64) {
        [$h, $c, $sig] = explode('.', $jwt());
        return "$h." . $b64(str_replace('me@example.com', 'you@example.com', base64_decode(strtr($c, '-_', '+/')))) . ".$sig";
    })(),
] as $why => $token) {
    check("refused: $why", http('GET', '/manage', null, $token === '' ? [] : $cf($token))['status'] === 403);
}
$r = http('GET', '/manage', null, $cf($jwt(['exp' => time() + 3])));
preg_match('/data-csrf="([a-f0-9]+)"/', $r['body'], $m);
$api = fn () => http('POST', '/api/v1/uploads', ['filename' => 'a', 'size' => 1], [$sess($r), "X-CSRF: {$m[1]}"])['status'];
check('uploads work in the same session', $api() === 201);
sleep(4);
check('and end with the Cloudflare sign-in', $api() === 401);
$token = $jwt();
$r = http('GET', '/manage', null, $cf($token));
preg_match('/data-csrf="([a-f0-9]+)"/', $r['body'], $m);
$as = [$sess($r), ...$cf($token)];
check('changes still need the form token', http('POST', '/manage/projects/new', ['slug' => 'viacf', 'name' => 'Via CF'], $as, false)['status'] === 403);
http('POST', '/manage/projects/new', ['slug' => 'viacf', 'name' => 'Via CF', 'csrf' => $m[1]], $as, false);
check('activity shows the email', (array_column(Activity::latest(), 'who', 'what')['Added the project Via CF'] ?? '') === 'me@example.com');
$out = http('POST', '/manage/logout', ['csrf' => $m[1]], $as, false);
check('signs out of Cloudflare too', $out['status'] === 200 && str_contains($out['headers']['refresh'] ?? '', '/cdn-cgi/access/logout'));

// Sign-in settings
$cfForm = function (array $f, string $token) use ($cf, $sess): array {
    $r = http('GET', '/manage', null, $cf($token));
    preg_match('/data-csrf="([a-f0-9]+)"/', $r['body'], $m);
    return http('POST', '/manage/sign-in', $f + ['csrf' => $m[1], 'team' => 'team', 'aud' => 'app-aud'], [$sess($r), ...$cf($token)], false);
};
$state = fn () => Auth::ways() + ['iss' => CloudflareAccess::trusted()['iss'] ?? '', 'aud' => CloudflareAccess::trusted()['aud'] ?? ''];
$only = $state();
foreach ([
    'no way in' => [], 'another application' => ['cloudflare' => '1', 'aud' => 'other-aud'], 'another team' => ['cloudflare' => '1', 'team' => 'evil'],
    'a team that is not one' => ['cloudflare' => '1', 'team' => 'evil.example/x'], 'an empty tag' => ['cloudflare' => '1', 'aud' => ''],
    'a password they do not know' => ['password' => '1', 'current' => 'nope'], 'the same, next to Cloudflare' => ['cloudflare' => '1', 'password' => '1'],
] as $what => $f) {
    $cfForm($f, $jwt());
    check("sign-in settings refuse $what", $state() === $only, $state());
}
$cfForm(['cloudflare' => '1', 'password' => '1', 'team' => 'https://Team.cloudflareaccess.com/', 'current' => 'correct horse battery'], $jwt());
$in = http('POST', '/manage/login', ['password' => 'correct horse battery'], [], false);
$pw = [$sess($in)];
check('both ways can be on', Auth::ways() === ['cloudflare' => true, 'password' => true] && http('GET', '/manage', null, $cf($jwt()))['status'] === 200 && http('GET', '/manage')['headers']['location'] === "$url/manage/login" && str_contains(http('GET', '/manage', null, $pw)['body'], 'Signed in with the password'));
check('a bad Cloudflare token still gets nobody in', http('GET', '/manage', null, $cf($jwt(['aud' => ['other-aud']])))['status'] === 303 && http('GET', '/manage', null, $cf($jwt([], [], $stranger)))['status'] === 303);
preg_match('/data-csrf="([a-f0-9]+)"/', http('GET', '/manage', null, $pw)['body'], $m);
http('POST', '/manage/sign-in', ['csrf' => $m[1], 'cloudflare' => '1', 'team' => 'team', 'aud' => 'app-aud'], $pw, false);
check('the password can only go when Cloudflare works for you', Auth::ways()['password']);
$r = http('POST', '/manage/logout', ['csrf' => $m[1]], $pw, false);
check('signing out of a password session stays here', $r['headers']['location'] === "$url/manage/login");
$cfForm(['cloudflare' => '1'], $jwt());
check('back to only Cloudflare', $state() === $only && http('GET', '/manage', null, $cf($jwt()))['status'] === 200);
$r = $cfForm(['password' => '1', 'current' => 'correct horse battery'], $jwt());
check('or only the password, still signed in', Auth::ways() === ['cloudflare' => false, 'password' => true] && http('GET', '/manage', null, [$sess($r)])['status'] === 200 && http('GET', '/manage', null, $cf($jwt()))['status'] === 303);
check('the activity says so', in_array('Changed sign-in to Cloudflare or the password', array_column(Activity::latest(), 'what'), true));
check('back to the password', http('GET', '/manage', null, $cf($jwt()))['headers']['location'] === "$url/manage/login" && http('POST', '/manage/login', ['password' => 'correct horse battery'], [], false)['status'] === 303);
unlink(getenv('TEST_CERTS'));
for ($i = 0; $i < 10; $i++) {
    $r = http('POST', '/manage/login', ['password' => 'nope'], [], false);
}
check('sign-in is rate limited', $r['status'] === 429, $r['status']);

echo "$passed passed, $failed failed\n";
if (!getenv('DATA_DIR') || !$external) {
    exec('rm -rf ' . escapeshellarg($data));
}
exit($failed ? 1 : 0);
