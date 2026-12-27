<?php
declare(strict_types=1);

/** Copies GitHub Releases into a project. Runs from bin/console, never inside a web request. */
final class GithubMirror
{
    public static function runDue(): void
    {
        $cutoff = gmdate('Y-m-d\TH:i:s\Z', time() - max(1, (int) env('SYNC_MINUTES', '15')) * 60);
        $due = Db::all("SELECT * FROM projects WHERE github_repo <> '' AND (sync_requested = 1 OR last_sync_at IS NULL OR last_sync_at < ?)", [$cutoff]);
        Activity::$who = 'GitHub mirror';
        foreach ($due as $project) {
            try {
                $result = self::sync($project);
            } catch (Throwable $e) {
                $result = 'Failed: ' . $e->getMessage();
            }
            Db::run('UPDATE projects SET sync_requested = 0, last_sync_at = ?, last_sync_result = ? WHERE id = ?', [now(), mb_substr($result, 0, 1000), $project['id']]);
            echo now() . " {$project['slug']}: $result\n";
        }
    }

    private static function sync(array $project): string
    {
        $limit = max(1, min(100, (int) env('MIRROR_LIMIT', '10')));
        $releases = self::getJson(env('GITHUB_API', 'https://api.github.com') . "/repos/{$project['github_repo']}/releases?per_page=$limit");
        $added = 0;
        $problems = [];
        foreach ($releases as $gh) {
            if (!empty($gh['draft'])) {
                continue;
            }
            $version = Version::fromTag((string) $gh['tag_name']);
            if ($version === null) {
                $problems[] = "skipped tag {$gh['tag_name']} (not a version)";
                continue;
            }
            $release = Db::one('SELECT * FROM releases WHERE project_id = ? AND version = ?', [$project['id'], $version]);
            // A mirrored draft is an import that stopped halfway, so pick it up again.
            if ($release && ($release['source'] !== 'github' || $release['status'] !== 'draft')) {
                continue;
            }
            $channel = !empty($gh['prerelease']) || Version::isPrerelease($version) ? 'beta' : 'stable';
            $release = $release ? Releases::find((int) $project['id'], $version) : Releases::create($project, $version, $channel, (string) ($gh['body'] ?? ''), 'github');
            try {
                if (self::importAssets($project, $release, $gh['assets'] ?? [])) {
                    Releases::update(Releases::find((int) $project['id'], $version), ['status' => 'live']);
                    Db::run('UPDATE releases SET published_at = ? WHERE id = ?', [$gh['published_at'] ?? now(), $release['id']]);
                    $added++;
                } else {
                    $problems[] = "$version has no files";
                }
            } catch (Throwable $e) {
                $problems[] = "$version: " . $e->getMessage();
            }
        }
        return "$added new" . ($problems ? '; ' . implode('; ', $problems) : '');
    }

    private static function importAssets(array $project, array $release, array $assets): bool
    {
        $have = array_column($release['assets'], null, 'filename');
        $sigs = [];
        $count = 0;
        foreach ($assets as $a) {
            if (str_ends_with($a['name'], '.sig') && $a['size'] < 4096) {
                $sigs[substr($a['name'], 0, -4)] = $a;
            }
        }
        foreach ($assets as $a) {
            // Updater metadata from the original host would point clients at the wrong place.
            if (preg_match('/\.(sig|blockmap)$|^(latest|beta|alpha)(-[a-z0-9-]+)?\.(yml|json)$/D', $a['name'])) {
                continue;
            }
            $name = clean_filename($a['name']);
            $count++;
            if (isset($have[$name]) && (int) $have[$name]['size'] === (int) $a['size']) {
                continue;
            }
            if ($a['size'] > max_upload_bytes()) {
                throw new RuntimeException("$name is larger than MAX_UPLOAD_MB");
            }
            $tmp = data_dir('/tmp/' . bin2hex(random_bytes(16)) . '.part');
            try {
                self::download($a['url'], $tmp);
                $file = Storage::hashFile($tmp) + ['filename' => $name];
                if ($file['size'] !== (int) $a['size'] || (str_starts_with($a['digest'] ?? '', 'sha256:') && $a['digest'] !== 'sha256:' . $file['sha256'])) {
                    throw new RuntimeException("$name arrived damaged");
                }
                $meta = [];
                if (isset($sigs[$a['name']])) {
                    $sigTmp = "$tmp.sig";
                    self::download($sigs[$a['name']]['url'], $sigTmp);
                    $sig = trim((string) file_get_contents($sigTmp));
                    unlink($sigTmp);
                    // Tauri signatures are base64-wrapped minisign text. GPG .sig files are not.
                    if (str_starts_with((string) base64_decode($sig, true), 'untrusted comment:')) {
                        $meta['tauri_signature'] = $sig;
                    }
                }
                Releases::addAsset($project, $release, $file, $meta, requireSignature: false);
            } finally {
                @unlink($tmp);
                @unlink("$tmp.sig");
            }
        }
        return $count > 0;
    }

    private static function curl(string $url, string $accept): CurlHandle
    {
        $headers = ["Accept: $accept", 'User-Agent: sunup/' . SUNUP_VERSION, 'X-GitHub-Api-Version: 2022-11-28'];
        if (env('GITHUB_TOKEN') !== '') {
            // curl drops this header when GitHub redirects the download to its storage host.
            $headers[] = 'Authorization: Bearer ' . env('GITHUB_TOKEN');
        }
        $plain = str_starts_with(env('GITHUB_API'), 'http://');
        $protocols = CURLPROTO_HTTPS | ($plain ? CURLPROTO_HTTP : 0);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            // The newer *_STR options need PHP 8.3, and Debian 12 has 8.2.
            CURLOPT_PROTOCOLS => $protocols,
            CURLOPT_REDIR_PROTOCOLS => $protocols,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_LOW_SPEED_LIMIT => 1024,
            CURLOPT_LOW_SPEED_TIME => 60,
        ]);
        return $ch;
    }

    private static function getJson(string $url): array
    {
        $ch = self::curl($url, 'application/vnd.github+json');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60]);
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($body === false || $status !== 200) {
            throw new RuntimeException($body === false ? curl_error($ch) : "GitHub answered $status" . (in_array($status, [403, 429], true) ? ' (rate limit; set GITHUB_TOKEN)' : ''));
        }
        return json_decode($body, true, 64, JSON_THROW_ON_ERROR);
    }

    private static function download(string $url, string $dest): void
    {
        $fh = fopen($dest, 'wb');
        $limit = max_upload_bytes();
        $ch = self::curl($url, 'application/octet-stream');
        curl_setopt_array($ch, [
            CURLOPT_FILE => $fh,
            CURLOPT_FAILONERROR => true,
            CURLOPT_NOPROGRESS => false,
            CURLOPT_XFERINFOFUNCTION => fn ($c, $total, $got) => $got > $limit ? 1 : 0,
        ]);
        $ok = curl_exec($ch);
        fclose($fh);
        if (!$ok) {
            throw new RuntimeException('Download failed: ' . curl_error($ch));
        }
    }
}
