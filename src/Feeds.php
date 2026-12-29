<?php
declare(strict_types=1);

/** Speaks the update formats that existing app updaters already read. */
final class Feeds
{
    public static function handle(string $slug, array $rest): never
    {
        $project = Releases::project($slug);
        header('Access-Control-Allow-Origin: *');
        header('Cache-Control: public, max-age=60');
        match (true) {
            ($rest[0] ?? '') === 'electron' && count($rest) === 2 => self::electron($project, $rest[1]),
            ($rest[0] ?? '') === 'tauri' && count($rest) === 4 => self::tauri($project, $rest[1], $rest[2], $rest[3]),
            $rest === ['appcast.xml'] => self::sparkle($project),
            default => throw new HttpError(404, 'No such feed.'),
        };
    }

    /**
     * electron-updater "generic" provider: latest.yml, latest-mac.yml, latest-linux.yml,
     * latest-linux-arm64.yml. "latest" is the stable channel, or beta until something stable is out; beta.yml and nightly.yml also work.
     */
    private static function electron(array $project, string $file): never
    {
        // electron-updater also probes for .blockmap files next to the feed and handles the 404.
        if (!preg_match('/^(latest|beta|nightly)(-mac|-linux(?:-(arm64|arm|ia32))?)?\.yml$/D', $file, $m)) {
            throw new HttpError(404, 'No such feed.');
        }
        $suffix = $m[2] ?? '';
        [$os, $exts] = match (true) {
            $suffix === '' => ['windows', ['exe']],
            $suffix === '-mac' => ['macos', ['zip', 'dmg']],
            default => ['linux', ['appimage', 'deb', 'rpm']],
        };
        $arches = $os !== 'linux' ? null : match ($m[3] ?? '') {
            '' => ['x64', 'any', 'universal'],
            'arm64' => ['arm64'],
            'arm' => ['armv7'],
            'ia32' => ['x86'],
        };
        foreach (Releases::visible((int) $project['id'], $m[1] === 'latest' ? Releases::firstChannel($project) : $m[1]) as $release) {
            $files = array_filter($release['assets'], fn (array $a) => $a['os'] === $os
                && in_array(strtolower(pathinfo($a['filename'], PATHINFO_EXTENSION)), $exts, true)
                && ($arches === null || in_array($a['arch'], $arches, true)));
            if (!$files) {
                continue;
            }
            $rank = fn (array $a) => array_search(strtolower(pathinfo($a['filename'], PATHINFO_EXTENSION)), $exts, true);
            usort($files, fn (array $a, array $b) => $rank($a) <=> $rank($b));
            // JSON strings are valid YAML double-quoted scalars.
            $q = fn (string $s) => json_encode($s, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $url = fn (array $a) => Releases::assetUrl($project['slug'], $release['version'], $a['filename']);
            $yaml = 'version: ' . $q($release['version']) . "\nfiles:\n";
            foreach ($files as $a) {
                $yaml .= '  - url: ' . $q($url($a)) . "\n    sha512: " . $q($a['sha512']) . "\n    size: {$a['size']}\n";
            }
            $yaml .= 'path: ' . $q($url($files[0])) . "\nsha512: " . $q($files[0]['sha512']) . "\n";
            // electron-updater does its own staged rollouts from this number.
            if ((int) $release['rollout'] < 100) {
                $yaml .= "stagingPercentage: {$release['rollout']}\n";
            }
            $yaml .= 'releaseNotes: ' . $q($release['notes']) . "\nreleaseDate: " . $q((string) $release['published_at']) . "\n";
            header('Content-Type: text/yaml; charset=utf-8');
            echo $yaml;
            exit;
        }
        throw new HttpError(404, 'No release for this platform yet.');
    }

    /** Tauri v2 dynamic endpoint: /tauri/{{target}}/{{arch}}/{{current_version}} */
    private static function tauri(array $project, string $target, string $arch, string $current): never
    {
        $current = Releases::version($current);
        $channel = Releases::channel(input($_GET, 'channel') ?: Releases::firstChannel($project));
        $id = input($_GET, 'id');
        $id = Fleet::validId($id) ? $id : '';
        $os = Platform::os($target);
        $arch = Platform::arch($arch);
        header('Cache-Control: no-store');
        foreach (Releases::visible((int) $project['id'], $channel) as $release) {
            if (Version::compare($release['version'], $current) <= 0) {
                break;
            }
            // Tauri refuses unsigned updates, so files without its signature are not offered.
            $asset = Platform::bestAsset(array_filter($release['assets'], fn (array $a) => $a['tauri_signature'] !== ''), $os, $arch);
            if ($asset && Releases::inRollout($release, $project['slug'], $id)) {
                json_out([
                    'version' => $release['version'],
                    'pub_date' => $release['published_at'],
                    'url' => Releases::assetUrl($project['slug'], $release['version'], $asset['filename']),
                    'signature' => $asset['tauri_signature'],
                    'notes' => $release['notes'],
                ]);
            }
        }
        http_response_code(204);
        exit;
    }

    /** Sparkle can't report who is asking, so releases still rolling out are left out. */
    private static function sparkle(array $project): never
    {
        $x = fn (string $s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $items = '';
        $count = 0;
        foreach (Releases::visible((int) $project['id'], 'nightly') as $release) {
            $asset = Platform::bestAsset(array_filter($release['assets'], fn (array $a) => $a['sparkle_signature'] !== ''), 'macos');
            if (!$asset || (int) $release['rollout'] < 100 || $count++ >= 10) {
                continue;
            }
            $items .= '<item><title>' . $x($release['version']) . '</title>'
                . '<pubDate>' . gmdate(DATE_RSS, (int) strtotime((string) $release['published_at'])) . '</pubDate>'
                . '<sparkle:version>' . $x($release['version']) . '</sparkle:version>'
                . '<sparkle:shortVersionString>' . $x($release['version']) . '</sparkle:shortVersionString>'
                . ($release['channel'] === 'stable' ? '' : '<sparkle:channel>' . $x($release['channel']) . '</sparkle:channel>')
                . '<description>' . $x(Markdown::render($release['notes'])) . '</description>'
                . '<enclosure url="' . $x(Releases::assetUrl($project['slug'], $release['version'], $asset['filename'])) . '" length="' . $asset['size']
                . '" type="application/octet-stream" sparkle:edSignature="' . $x($asset['sparkle_signature']) . '"/></item>';
        }
        header('Content-Type: application/rss+xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="utf-8"?>'
            . '<rss version="2.0" xmlns:sparkle="http://www.andymatuschak.org/xml-namespaces/sparkle"><channel><title>' . $x($project['name']) . '</title>'
            . $items . '</channel></rss>';
        exit;
    }
}
