#!/usr/bin/env php
<?php
declare(strict_types=1);

/*
 * SunUP publishing CLI. One file, no dependencies beyond PHP 8.1+ with curl and sodium,
 * so it can be copied into any repository or build pipeline.
 */

const USAGE = <<<'TXT'
Usage: php sunup.php <command> [options]

  keygen [file]                      create a signing key (default: sunup.key)
  publish <project> <version> <file[=os/arch]>...
      --channel=stable|beta|nightly  --notes=TEXT  --notes-file=PATH
      --rollout=0-100  --draft  --sparkle
  rollout <project> <version> <0-100>
  pull    <project> <version> [message]
  restore <project> <version>
  sign    <project> <version> <file>...   sign files the server already has [--sparkle]
  upload  <bucket> <file>... [--folder=PATH]

Environment:
  SUNUP_URL    https://downloads.example.com
  SUNUP_TOKEN  API token from the admin area
  SUNUP_KEY    path to the signing key, or the key itself (for CI secrets)

The platform is read from the file name. Set it yourself with app.bin=linux/arm64.
A Tauri signature is picked up when <file>.sig sits next to the file.

TXT;

function stop(string $message): never
{
    fwrite(STDERR, "Error: $message\n");
    exit(1);
}

function api(string $method, string $path, array|string|null $body = null): array
{
    $url = rtrim((string) getenv('SUNUP_URL'), '/') ?: stop('Set SUNUP_URL.');
    $token = getenv('SUNUP_TOKEN') ?: stop('Set SUNUP_TOKEN.');
    $host = parse_url($url, PHP_URL_HOST);
    if (!str_starts_with($url, 'https://') && !in_array($host, ['localhost', '127.0.0.1'], true)) {
        fwrite(STDERR, "Warning: $url is not HTTPS, so your token is sent unencrypted.\n");
    }
    $ch = curl_init($url . '/api/v1' . $path);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_HTTPHEADER => ["Authorization: Bearer $token", 'Content-Type: ' . (is_string($body) ? 'application/octet-stream' : 'application/json'), 'Expect:'],
    ] + ($body === null ? [] : [CURLOPT_POSTFIELDS => is_string($body) ? $body : json_encode($body, JSON_THROW_ON_ERROR)]));
    $text = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);
    // Only chunk uploads are safe to repeat: the caller asks the server how far it got.
    if (($text === false || $status >= 502) && is_string($body)) {
        return ['retry' => $error ?: "server answered $status"];
    }
    if ($text === false) {
        stop($error);
    }
    $data = json_decode($text, true);
    if ($status >= 300 || !is_array($data)) {
        stop(($data['error'] ?? 'unexpected answer') . " (HTTP $status)");
    }
    return $data;
}

function send_file(string $path): string
{
    $size = filesize($path);
    $name = basename($path);
    ['id' => $id, 'chunk_size' => $chunk] = api('POST', '/uploads', ['filename' => $name, 'size' => $size]);
    $fh = fopen($path, 'rb');
    $offset = 0;
    $failures = 0;
    while ($offset < $size) {
        fseek($fh, $offset);
        $data = '';
        while (strlen($data) < $chunk && !feof($fh)) {
            $data .= fread($fh, $chunk - strlen($data));
        }
        $result = api('PUT', "/uploads/$id?offset=$offset", $data);
        if (isset($result['retry'])) {
            if (++$failures > 5) {
                stop("$name: gave up after 5 retries ({$result['retry']})");
            }
            sleep(2 ** $failures);
            $result = api('GET', "/uploads/$id");
        } else {
            $failures = 0;
        }
        $offset = $result['received'];
        fwrite(STDERR, sprintf("\r%s %d%%", $name, $offset * 100 / $size));
    }
    fwrite(STDERR, "\n");
    fclose($fh);
    return $id;
}

function signing_key(): ?string
{
    $value = trim((string) getenv('SUNUP_KEY'));
    if ($value === '') {
        return null;
    }
    $key = base64_decode(is_file($value) ? trim((string) file_get_contents($value)) : $value, true);
    return $key !== false && strlen($key) === SODIUM_CRYPTO_SIGN_SECRETKEYBYTES ? $key : stop('SUNUP_KEY is not a valid key or key file.');
}

/** Must match Releases::signedText() on the server. */
function sign_text(string $key, string $project, string $version, string $os, string $arch, string $name, int $size, string $sha256): string
{
    $text = implode("\n", ['sunup-v1', $project, $version, $os, $arch, $name, $size, $sha256]) . "\n";
    return base64_encode(sodium_crypto_sign_detached($text, $key));
}

function sparkle_signature(string $key, string $path): string
{
    // Ed25519 needs the whole file in memory.
    ini_set('memory_limit', '-1');
    return base64_encode(sodium_crypto_sign_detached((string) file_get_contents($path), $key));
}

/** Must match Platform::guess() on the server. The result is signed, so it is always sent along. */
function guess_platform(string $name): array
{
    $n = strtolower($name);
    $os = match (true) {
        (bool) preg_match('/\.(dmg|pkg)$|darwin|mac(os)?([^a-z]|$)|osx/', $n) => 'macos',
        (bool) preg_match('/\.(exe|msi|msix)$|win(dows|32|64)?([^a-z]|$)/', $n) => 'windows',
        (bool) preg_match('/\.(appimage|deb|rpm|flatpak|snap)$|linux/', $n) => 'linux',
        (bool) preg_match('/\.(apk|aab)$|android/', $n) => 'android',
        default => 'any',
    };
    $arch = match (true) {
        str_contains($n, 'universal') => 'universal',
        (bool) preg_match('/arm64|aarch64/', $n) => 'arm64',
        (bool) preg_match('/armv7|armhf/', $n) => 'armv7',
        (bool) preg_match('/x86_64|amd64|x64|win64/', $n) => 'x64',
        (bool) preg_match('/i[36]86|ia32|x86|win32/', $n) => 'x86',
        default => 'any',
    };
    return [$os, $arch];
}

$opts = [];
$args = [];
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/sD', $arg, $m)) {
        $opts[$m[1]] = $m[2] ?? true;
    } else {
        $args[] = $arg;
    }
}
if ($unknown = array_diff(array_keys($opts), ['channel', 'notes', 'notes-file', 'rollout', 'draft', 'sparkle', 'folder'])) {
    stop('Unknown option --' . reset($unknown));
}
$command = array_shift($args) ?? '';
$release = fn (): string => '/projects/' . rawurlencode($args[0]) . '/releases/' . rawurlencode($args[1]);
$need = fn (int $n) => count($args) >= $n || stop("Missing arguments.\n\n" . USAGE);

switch ($command) {
    case 'keygen':
        $file = $args[0] ?? 'sunup.key';
        umask(0077);
        $fh = @fopen($file, 'x') ?: stop("$file already exists or can't be written.");
        $pair = sodium_crypto_sign_keypair();
        fwrite($fh, base64_encode(sodium_crypto_sign_secretkey($pair)) . "\n");
        fclose($fh);
        echo "Secret key saved to $file. Back it up, and never put it on the server.\n";
        echo "Public key, for the project settings and for your app:\n" . base64_encode(sodium_crypto_sign_publickey($pair)) . "\n";
        break;

    case 'publish':
        $need(3);
        $key = signing_key();
        if (isset($opts['sparkle']) && !$key) {
            stop('--sparkle needs SUNUP_KEY.');
        }
        if (isset($opts['notes-file']) && !is_file((string) $opts['notes-file'])) {
            stop("No such file: {$opts['notes-file']}");
        }
        // Check every file before creating anything on the server.
        $files = [];
        foreach (array_slice($args, 2) as $arg) {
            $platform = null;
            if (!is_file($arg) && preg_match('#^(.+)=([a-z0-9]+)/([a-z0-9]+)$#D', $arg, $m)) {
                [$arg, $platform] = [$m[1], [$m[2], $m[3]]];
            }
            if (!is_file($arg) || !filesize($arg)) {
                stop("No such file, or it is empty: $arg");
            }
            if (!preg_match('/^[A-Za-z0-9_+()-][A-Za-z0-9._+() -]*$/D', basename($arg))) {
                stop('Rename ' . basename($arg) . ': use letters, digits, spaces and . _ + - ( ) only.');
            }
            $files[$arg] = $platform ?? guess_platform(basename($arg));
        }
        $version = preg_replace('/^v/', '', $args[1]);
        $args[1] = $version;
        api('POST', '/projects/' . rawurlencode($args[0]) . '/releases', [
            'version' => $version,
            'channel' => $opts['channel'] ?? 'stable',
            'notes' => isset($opts['notes-file']) ? file_get_contents($opts['notes-file']) : ($opts['notes'] ?? ''),
        ]);
        foreach ($files as $path => [$os, $arch]) {
            $sha = hash_file('sha256', $path);
            $id = send_file($path);
            api('POST', $release() . '/assets', array_filter([
                'upload_id' => $id, 'sha256' => $sha, 'os' => $os, 'arch' => $arch,
                'signature' => $key ? sign_text($key, $args[0], $version, $os, $arch, basename($path), filesize($path), $sha) : '',
                'sparkle_signature' => isset($opts['sparkle']) && $os === 'macos' ? sparkle_signature($key, $path) : '',
                'tauri_signature' => is_file("$path.sig") ? trim((string) file_get_contents("$path.sig")) : '',
            ]));
        }
        $changes = ['rollout' => (int) ($opts['rollout'] ?? 100)];
        if (!isset($opts['draft'])) {
            $changes['status'] = 'live';
        }
        $r = api('PATCH', $release(), $changes);
        echo "$args[0] $version is " . ($r['status'] === 'draft' ? 'saved as a draft' : ($r['rollout'] < 100 ? "rolling out to {$r['rollout']}%" : 'live')) . ".\n";
        break;

    case 'rollout':
        $need(3);
        ctype_digit($args[2]) || stop('Rollout must be a number from 0 to 100.');
        $r = api('PATCH', $release(), ['rollout' => (int) $args[2]]);
        echo "$args[0] {$r['version']} is at {$r['rollout']}%.\n";
        break;

    case 'pull':
        $need(2);
        api('PATCH', $release(), ['status' => 'yanked', 'yank_message' => $args[2] ?? '']);
        echo "$args[0] $args[1] was pulled.\n";
        break;

    case 'restore':
        $need(2);
        api('PATCH', $release(), ['status' => 'live']);
        echo "$args[0] $args[1] is live again.\n";
        break;

    case 'sign':
        $need(3);
        $key = signing_key() ?? stop('Set SUNUP_KEY.');
        $info = api('GET', '/projects/' . rawurlencode($args[0]) . '?channel=nightly&limit=50');
        $assets = [];
        foreach ($info['releases'] as $r) {
            if ($r['version'] === $args[1]) {
                $assets = array_column($r['assets'], null, 'filename');
            }
        }
        foreach (array_slice($args, 2) as $path) {
            $a = $assets[basename($path)] ?? stop(basename($path) . " is not in a fully rolled out $args[1].");
            // Signing the server's word for the hash would defeat the purpose, so compare with the local file.
            if (!is_file($path) || hash_file('sha256', $path) !== $a['sha256']) {
                stop(basename($path) . ' on the server differs from your local file. Not signed.');
            }
            api('PUT', $release() . '/assets/' . rawurlencode($a['filename']) . '/signature', [
                'signature' => sign_text($key, $args[0], $args[1], $a['os'], $a['arch'], $a['filename'], $a['size'], $a['sha256']),
                'sparkle_signature' => isset($opts['sparkle']) && $a['os'] === 'macos' ? sparkle_signature($key, $path) : '',
            ]);
            echo "Signed {$a['filename']}.\n";
        }
        break;

    case 'upload':
        $need(2);
        $folder = trim((string) ($opts['folder'] ?? ''), '/');
        foreach (array_slice($args, 1) as $path) {
            is_file($path) || stop("No such file: $path");
            $id = send_file($path);
            $r = api('POST', '/buckets/' . rawurlencode($args[0]) . '/files', [
                'upload_id' => $id, 'sha256' => hash_file('sha256', $path), 'path' => ($folder === '' ? '' : "$folder/") . basename($path),
            ]);
            echo $r['url'] . "\n";
        }
        break;

    default:
        fwrite(STDERR, USAGE);
        exit(1);
}
