<?php
declare(strict_types=1);

final class Releases
{
    /** Ordered. A client on one channel also sees every channel before it. */
    public const CHANNELS = ['stable', 'beta', 'nightly'];

    public static function project(string $slug): array
    {
        return Db::one('SELECT * FROM projects WHERE slug = ?', [$slug]) ?? throw new HttpError(404, 'No such project.');
    }

    /** Without an address, it gets one from its name. */
    public static function createProject(string $name, string $slug): array
    {
        $name = mb_substr($name ?: $slug, 0, 80);
        $slug = strtolower($slug) ?: trim(substr((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), 0, 64), '-');
        if (!valid_slug($slug) || in_array($slug, ['manage', 'admin', 'api', 'dl', 'cdn', 'feeds', 'assets', 'healthz'], true)) {
            throw new HttpError(422, 'The address can use a-z, 0-9 and dashes, and can\'t be a reserved word.');
        }
        if (Db::one('SELECT 1 FROM projects WHERE slug = ?', [$slug])) {
            throw new HttpError(409, "The address $slug is taken.");
        }
        Db::insert('projects', ['slug' => $slug, 'name' => $name, 'accent' => '', 'created_at' => now()]);
        Activity::add("Added the project $name");
        return self::project($slug);
    }

    public static function channel(string $name): string
    {
        return in_array($name, self::CHANNELS, true) ? $name : throw new HttpError(422, 'Unknown channel. Use one of: ' . implode(', ', self::CHANNELS));
    }

    public static function version(string $raw): string
    {
        return Version::normalize($raw) ?? throw new HttpError(422, 'Not a valid version. Use something like 1.4.0 or 1.4.0-beta.2.');
    }

    public static function find(int $projectId, string $version): array
    {
        $release = Db::one('SELECT * FROM releases WHERE project_id = ? AND version = ?', [$projectId, $version]);
        return $release ? self::withAssets([$release])[0] : throw new HttpError(404, 'No such release.');
    }

    public static function withAssets(array $releases): array
    {
        if (!$releases) {
            return [];
        }
        $ids = array_column($releases, 'id');
        $byRelease = [];
        foreach (Db::all('SELECT * FROM assets WHERE release_id IN (' . implode(',', array_map('intval', $ids)) . ') ORDER BY os, arch, filename') as $asset) {
            $byRelease[$asset['release_id']][] = $asset;
        }
        return array_map(fn (array $r) => $r + ['assets' => $byRelease[$r['id']] ?? []], $releases);
    }

    /** Newest version first, with assets. */
    public static function visible(int $projectId, string $channel, array $statuses = ['live']): array
    {
        $channels = array_slice(self::CHANNELS, 0, array_search($channel, self::CHANNELS, true) + 1);
        $marks = fn (array $a) => implode(',', array_fill(0, count($a), '?'));
        $rows = Db::all(
            'SELECT * FROM releases WHERE project_id = ? AND channel IN (' . $marks($channels) . ') AND status IN (' . $marks($statuses) . ')',
            [$projectId, ...$channels, ...$statuses]
        );
        return self::withAssets(self::sort($rows));
    }

    public static function sort(array $rows): array
    {
        usort($rows, fn (array $a, array $b) => Version::compare($b['version'], $a['version']));
        return $rows;
    }

    /** The same install always lands in the same bucket for a version, so raising the rollout only ever adds installs. */
    public static function inRollout(array $release, string $slug, string $installId): bool
    {
        if ((int) $release['rollout'] >= 100) {
            return true;
        }
        if ($installId === '') {
            return false;
        }
        return hexdec(substr(hash('sha256', "$slug|{$release['version']}|$installId"), 0, 8)) % 100 < (int) $release['rollout'];
    }

    /**
     * Newest release this client may have. Releases with no file for the client's platform are
     * skipped, so a Windows-only hotfix never makes Linux clients think an update is waiting.
     *
     * @return array{0: array, 1: ?array}|null release and matching asset
     */
    public static function pick(array $project, string $channel, string $os = '', string $arch = '', string $installId = ''): ?array
    {
        foreach (self::visible((int) $project['id'], $channel) as $release) {
            if (!self::inRollout($release, $project['slug'], $installId)) {
                continue;
            }
            $asset = $os === '' ? null : Platform::bestAsset($release['assets'], $os, $arch);
            if ($os !== '' && !$asset) {
                continue;
            }
            return [$release, $asset];
        }
        return null;
    }

    /** What people get when nobody named a channel: stable, or the next channel along when nothing stable is out yet. */
    public static function firstChannel(array $project): string
    {
        foreach (self::CHANNELS as $channel) {
            if (self::pick($project, $channel)) {
                return $channel;
            }
        }
        return 'stable';
    }

    public static function assetUrl(string $slug, string $version, string $filename): string
    {
        return files_url('/dl/' . $slug . '/' . rawurlencode($version) . '/' . rawurlencode($filename));
    }

    public static function create(array $project, string $version, string $channel, string $notes, string $source = 'manual'): array
    {
        if (Db::one('SELECT 1 FROM releases WHERE project_id = ? AND version = ?', [$project['id'], $version])) {
            throw new HttpError(409, "Version $version already exists.");
        }
        Db::insert('releases', [
            'project_id' => $project['id'], 'version' => $version, 'channel' => $channel,
            'notes' => $notes, 'source' => $source, 'created_at' => now(),
        ]);
        return self::find((int) $project['id'], $version);
    }

    /** @param array $changes any of: channel, notes, rollout, status, yank_message */
    public static function update(array $release, array $changes): void
    {
        $set = [];
        if (isset($changes['channel'])) {
            $set['channel'] = self::channel((string) $changes['channel']);
        }
        if (isset($changes['notes'])) {
            $set['notes'] = str_replace("\r\n", "\n", (string) $changes['notes']);
        }
        if (isset($changes['yank_message'])) {
            $set['yank_message'] = mb_substr((string) $changes['yank_message'], 0, 500);
        }
        if (isset($changes['rollout'])) {
            $rollout = filter_var($changes['rollout'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
            $set['rollout'] = $rollout === false ? throw new HttpError(422, 'Rollout must be 0 to 100.') : $rollout;
        }
        if (isset($changes['status']) && $changes['status'] !== $release['status']) {
            $status = (string) $changes['status'];
            // No way back to draft: files of a published version must not change under the same name.
            if (!in_array($status, ['live', 'yanked'], true) || ($status === 'yanked' && $release['status'] === 'draft')) {
                throw new HttpError(409, "A {$release['status']} release can't become \"$status\".");
            }
            if ($status === 'live' && !$release['assets']) {
                throw new HttpError(409, 'Add at least one file before publishing.');
            }
            $set['status'] = $status;
            $set['published_at'] = $release['published_at'] ?? now();
        }
        if ($set) {
            Db::run('UPDATE releases SET ' . implode(' = ?, ', array_keys($set)) . ' = ? WHERE id = ?', [...array_values($set), $release['id']]);
            self::logUpdate($release, $set);
        }
    }

    private static function logUpdate(array $release, array $set): void
    {
        $name = Db::value('SELECT name FROM projects WHERE id = ?', [$release['project_id']]) . ' ' . $release['version'];
        $rollout = $set['rollout'] ?? (int) $release['rollout'];
        if (isset($set['status'])) {
            Activity::add(match (true) {
                $set['status'] === 'yanked' => "Pulled $name",
                $release['status'] === 'yanked' => "Restored $name",
                default => "Published $name" . ($rollout < 100 ? " to $rollout%" : ''),
            });
        } elseif ($release['status'] === 'live' && $rollout !== (int) $release['rollout']) {
            Activity::add("Set $name to $rollout%");
        }
    }

    public static function signedText(string $slug, string $version, array $asset): string
    {
        return implode("\n", ['sunup-v1', $slug, $version, $asset['os'], $asset['arch'], $asset['filename'], $asset['size'], $asset['sha256']]) . "\n";
    }

    public static function checkSignature(array $project, string $version, array $asset, string $signature): void
    {
        if ($project['public_key'] === '') {
            if ($signature !== '') {
                throw new HttpError(422, 'This project has no public key yet. Add it in the project settings first.');
            }
            return;
        }
        if ($signature === '') {
            throw new HttpError(422, 'This project only accepts signed files. Publish with the CLI and your signing key.');
        }
        $raw = base64_decode($signature, true);
        $key = base64_decode($project['public_key'], true);
        if ($raw === false || strlen($raw) !== SODIUM_CRYPTO_SIGN_BYTES
            || !sodium_crypto_sign_verify_detached($raw, self::signedText($project['slug'], $version, $asset), $key)) {
            throw new HttpError(422, "Signature check failed for {$asset['filename']}. Wrong key, or the file, os or arch differs from what was signed.");
        }
    }

    /**
     * @param array $file result of Storage::finish() or hashFile() plus filename
     * @param array $meta os, arch, signature, sparkle_signature, tauri_signature
     */
    public static function addAsset(array $project, array $release, array $file, array $meta, bool $requireSignature = true): void
    {
        [$os, $arch] = Platform::guess($file['filename']);
        $row = [
            'release_id' => $release['id'],
            'filename' => $file['filename'],
            'os' => ($meta['os'] ?? '') !== '' ? Platform::os($meta['os']) : $os,
            'arch' => ($meta['arch'] ?? '') !== '' ? Platform::arch($meta['arch']) : $arch,
            'size' => $file['size'],
            'sha256' => $file['sha256'],
            'sha512' => $file['sha512'],
            'signature' => $meta['signature'] ?? '',
            'sparkle_signature' => $meta['sparkle_signature'] ?? '',
            'tauri_signature' => $meta['tauri_signature'] ?? '',
        ];
        if ($requireSignature) {
            self::checkSignature($project, $release['version'], $row, $row['signature']);
        }
        Db::tx(function () use ($release, $file, $row): void {
            $old = Db::one('SELECT * FROM assets WHERE release_id = ? AND filename = ?', [$release['id'], $row['filename']]);
            $status = Db::value('SELECT status FROM releases WHERE id = ?', [$release['id']]);
            if ($old && $status !== 'draft') {
                throw new HttpError(409, "{$row['filename']} is already published. Release a new version instead of replacing it.");
            }
            Storage::store($file);
            if ($old) {
                Db::run('DELETE FROM assets WHERE id = ?', [$old['id']]);
            }
            Db::insert('assets', $row);
            if ($old) {
                Storage::release([$old['sha256']]);
            }
        });
    }

    /** Adds a signature to a file that is already here, such as one mirrored from GitHub. */
    public static function signAsset(array $project, array $release, string $filename, string $signature, string $sparkle): void
    {
        $asset = array_column($release['assets'], null, 'filename')[$filename] ?? throw new HttpError(404, 'No such file.');
        self::checkSignature($project, $release['version'], $asset, $signature);
        Db::run('UPDATE assets SET signature = ?, sparkle_signature = ? WHERE id = ?', [$signature, $sparkle ?: $asset['sparkle_signature'], $asset['id']]);
    }

    /** For a file whose name didn't say what it's for. */
    public static function setPlatform(array $project, array $release, string $filename, string $os, string $arch): void
    {
        $asset = array_column($release['assets'], null, 'filename')[$filename] ?? throw new HttpError(404, 'No such file.');
        if ($asset['signature'] !== '' || $project['public_key'] !== '') {
            throw new HttpError(409, 'The signature covers the platform. Publish the file again to change it.');
        }
        Db::run('UPDATE assets SET os = ?, arch = ? WHERE id = ?', [Platform::os($os), Platform::arch($arch), $asset['id']]);
    }

    public static function deleteAsset(array $release, string $filename): void
    {
        if ($release['status'] !== 'draft') {
            throw new HttpError(409, 'Files of a published release can\'t be removed. Pull the release instead.');
        }
        Db::tx(function () use ($release, $filename): void {
            $sha = Db::value('SELECT sha256 FROM assets WHERE release_id = ? AND filename = ?', [$release['id'], $filename]);
            if (!$sha) {
                throw new HttpError(404, 'No such file.');
            }
            Db::run('DELETE FROM assets WHERE release_id = ? AND filename = ?', [$release['id'], $filename]);
            Storage::release([$sha]);
        });
    }

    public static function delete(array $release): void
    {
        Db::tx(function () use ($release): void {
            $name = Db::value('SELECT name FROM projects WHERE id = ?', [$release['project_id']]);
            Db::run('DELETE FROM releases WHERE id = ?', [$release['id']]);
            Activity::add("Deleted $name {$release['version']}");
            Storage::release(array_column($release['assets'], 'sha256'));
        });
    }

    public static function deleteProject(array $project): void
    {
        Db::tx(function () use ($project): void {
            $hashes = array_column(Db::all('SELECT a.sha256 FROM assets a JOIN releases r ON r.id = a.release_id WHERE r.project_id = ?', [$project['id']]), 'sha256');
            Db::run('DELETE FROM projects WHERE id = ?', [$project['id']]);
            Activity::add("Deleted the project {$project['name']}");
            Storage::release($hashes);
        });
    }
}
