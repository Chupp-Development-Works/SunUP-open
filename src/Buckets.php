<?php
declare(strict_types=1);

final class Buckets
{
    /** Extension based on purpose: content sniffing gets CSS, JS and SVG wrong. */
    private const MIME = [
        'css' => 'text/css; charset=utf-8', 'js' => 'text/javascript; charset=utf-8', 'mjs' => 'text/javascript; charset=utf-8',
        'json' => 'application/json', 'map' => 'application/json', 'xml' => 'application/xml', 'txt' => 'text/plain; charset=utf-8',
        'md' => 'text/plain; charset=utf-8', 'csv' => 'text/csv; charset=utf-8', 'html' => 'text/html; charset=utf-8', 'htm' => 'text/html; charset=utf-8',
        'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp',
        'avif' => 'image/avif', 'ico' => 'image/x-icon', 'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf',
        'mp3' => 'audio/mpeg', 'ogg' => 'audio/ogg', 'wav' => 'audio/wav', 'mp4' => 'video/mp4', 'webm' => 'video/webm',
        'm4v' => 'video/mp4', 'mov' => 'video/quicktime', 'm4a' => 'audio/mp4', 'flac' => 'audio/flac',
        'pdf' => 'application/pdf', 'zip' => 'application/zip', 'gz' => 'application/gzip', 'wasm' => 'application/wasm',
    ];

    public static function find(string $name): array
    {
        return Db::one('SELECT * FROM buckets WHERE name = ?', [$name]) ?? throw new HttpError(404, 'No such bucket.');
    }

    public static function cleanPath(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path), '/');
        if ($path === '' || strlen($path) > 400 || !preg_match('#^[A-Za-z0-9._+() @/-]+$#D', $path)) {
            throw new HttpError(422, 'Paths can use letters, digits, spaces and . _ - + ( ) @ /');
        }
        foreach (explode('/', $path) as $segment) {
            if (trim($segment, ' .') === '') {
                throw new HttpError(422, 'That path has an empty or dot-only part.');
            }
        }
        return $path;
    }

    public static function url(string $bucket, string $path): string
    {
        return files_url("/cdn/$bucket/" . implode('/', array_map('rawurlencode', explode('/', $path))));
    }

    public static function put(array $bucket, string $path, array $file): string
    {
        $path = self::cleanPath($path);
        Db::tx(function () use ($bucket, $path, $file): void {
            $old = Db::one('SELECT * FROM bucket_files WHERE bucket_id = ? AND path = ?', [$bucket['id'], $path]);
            Storage::store($file);
            if ($old) {
                Db::run('DELETE FROM bucket_files WHERE id = ?', [$old['id']]);
            }
            Db::insert('bucket_files', [
                'bucket_id' => $bucket['id'], 'path' => $path, 'size' => $file['size'], 'sha256' => $file['sha256'],
                'mime' => self::mime($path),
                'updated_at' => now(),
            ]);
            if ($old) {
                Storage::release([$old['sha256']]);
            }
            Activity::add(($old ? 'Replaced ' : 'Added ') . "{$bucket['name']}/$path");
        });
        return self::url($bucket['name'], $path);
    }

    /** What's inside a folder: its own folders with their totals, and its files. A search looks through everything. */
    public static function look(array $bucket, string $folder, string $search): array
    {
        $prefix = $folder === '' ? '' : "$folder/";
        $folders = $files = [];
        foreach (Db::all('SELECT * FROM bucket_files WHERE bucket_id = ? ORDER BY path COLLATE NOCASE', [$bucket['id']]) as $file) {
            if ($search !== '') {
                if (mb_stripos($file['path'], $search) !== false) {
                    $files[] = $file;
                }
                continue;
            }
            if (!str_starts_with($file['path'], $prefix)) {
                continue;
            }
            $rest = substr($file['path'], strlen($prefix));
            if (!str_contains($rest, '/')) {
                $files[] = $file;
                continue;
            }
            $name = strstr($rest, '/', true);
            $folders[$name] ??= ['name' => $name, 'path' => $prefix . $name, 'files' => 0, 'size' => 0];
            $folders[$name]['files']++;
            $folders[$name]['size'] += $file['size'];
        }
        return ['folders' => array_values($folders), 'files' => $files];
    }

    /** Every folder in the bucket, for picking where to move something. */
    public static function folders(array $bucket): array
    {
        $folders = [];
        foreach (Db::all('SELECT path FROM bucket_files WHERE bucket_id = ?', [$bucket['id']]) as $row) {
            for ($dir = dirname($row['path']); $dir !== '.'; $dir = dirname($dir)) {
                $folders[$dir] = true;
            }
        }
        ksort($folders);
        return array_map('strval', array_keys($folders));
    }

    /** @param array<string, string> $moves new path by old path. Either all of them happen or none. */
    public static function move(array $bucket, array $moves): void
    {
        $moves = array_filter(array_map(self::cleanPath(...), $moves), fn (string $to, string|int $from) => $to !== (string) $from, ARRAY_FILTER_USE_BOTH);
        if (count(array_unique($moves)) !== count($moves)) {
            throw new HttpError(409, 'Two of those files have the same name, so they can\'t share a folder.');
        }
        Db::tx(function () use ($bucket, $moves): void {
            foreach ($moves as $from => $to) {
                if (Db::one('SELECT 1 FROM bucket_files WHERE bucket_id = ? AND path = ?', [$bucket['id'], $to])) {
                    throw new HttpError(409, "There's already a file at $to.");
                }
                $done = Db::run('UPDATE bucket_files SET path = ?, mime = ? WHERE bucket_id = ? AND path = ?', [$to, self::mime($to), $bucket['id'], (string) $from]);
                if ($done->rowCount() === 0) {
                    throw new HttpError(404, "$from is gone.");
                }
            }
            if ($moves) {
                Activity::add(count($moves) === 1 ? "Moved {$bucket['name']}/" . array_key_first($moves) . ' to ' . current($moves) : 'Moved ' . count($moves) . " files in {$bucket['name']}");
            }
        });
    }

    /** @param string[] $paths */
    public static function deleteFiles(array $bucket, array $paths): void
    {
        Db::tx(function () use ($bucket, $paths): void {
            $hashes = [];
            foreach ($paths as $path) {
                $hashes[] = Db::value('SELECT sha256 FROM bucket_files WHERE bucket_id = ? AND path = ?', [$bucket['id'], $path])
                    ?: throw new HttpError(404, 'No such file.');
                Db::run('DELETE FROM bucket_files WHERE bucket_id = ? AND path = ?', [$bucket['id'], $path]);
            }
            Storage::release($hashes);
            Activity::add(count($paths) === 1 ? "Deleted {$bucket['name']}/{$paths[0]}" : 'Deleted ' . count($paths) . " files from {$bucket['name']}");
        });
    }

    private static function mime(string $path): string
    {
        return self::MIME[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
    }

    public static function delete(array $bucket): void
    {
        Db::tx(function () use ($bucket): void {
            $hashes = array_column(Db::all('SELECT sha256 FROM bucket_files WHERE bucket_id = ?', [$bucket['id']]), 'sha256');
            Db::run('DELETE FROM buckets WHERE id = ?', [$bucket['id']]);
            Activity::add("Deleted the bucket {$bucket['name']}");
            Storage::release($hashes);
        });
    }
}
