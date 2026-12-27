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
                'mime' => self::MIME[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? 'application/octet-stream',
                'updated_at' => now(),
            ]);
            if ($old) {
                Storage::release([$old['sha256']]);
            }
            Activity::add(($old ? 'Replaced ' : 'Added ') . "{$bucket['name']}/$path");
        });
        return self::url($bucket['name'], $path);
    }

    public static function deleteFile(array $bucket, string $path): void
    {
        Db::tx(function () use ($bucket, $path): void {
            $row = Db::one('SELECT * FROM bucket_files WHERE bucket_id = ? AND path = ?', [$bucket['id'], $path])
                ?? throw new HttpError(404, 'No such file.');
            Db::run('DELETE FROM bucket_files WHERE id = ?', [$row['id']]);
            Storage::release([$row['sha256']]);
            Activity::add("Deleted {$bucket['name']}/$path");
        });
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
