<?php
declare(strict_types=1);

/**
 * Files are stored once per content hash under data/blobs. Uploads arrive in chunks so they fit
 * through proxies with a request size cap (Cloudflare allows 100 MB on Free and Pro).
 */
final class Storage
{
    public const CHUNK_BYTES = 16 * 1024 * 1024;

    public static function relativePath(string $sha256): string
    {
        return substr($sha256, 0, 2) . '/' . $sha256;
    }

    public static function blobPath(string $sha256): string
    {
        return data_dir('/blobs/' . self::relativePath($sha256));
    }

    private static function partPath(string $id): string
    {
        return data_dir("/tmp/$id.part");
    }

    public static function begin(string $filename, int $size): string
    {
        if ($size < 1) {
            throw new HttpError(422, 'The file is empty.');
        }
        if ($size > max_upload_bytes()) {
            throw new HttpError(413, 'File is larger than the ' . human_size(max_upload_bytes()) . ' limit (MAX_UPLOAD_MB).');
        }
        if (disk_free_space(data_dir()) < $size) {
            throw new HttpError(507, 'Not enough disk space on the server.');
        }
        $id = bin2hex(random_bytes(16));
        Db::insert('uploads', ['id' => $id, 'filename' => clean_filename($filename), 'size' => $size, 'created_at' => now()]);
        touch(self::partPath($id));
        return $id;
    }

    public static function upload(string $id): array
    {
        $row = preg_match('/^[a-f0-9]{32}$/D', $id) ? Db::one('SELECT * FROM uploads WHERE id = ?', [$id]) : null;
        if (!$row || !is_file(self::partPath($id))) {
            throw new HttpError(404, 'No such upload. It may have expired.');
        }
        clearstatcache(true, self::partPath($id));
        return $row + ['received' => (int) filesize(self::partPath($id))];
    }

    /** @param resource $body */
    public static function append(string $id, int $offset, $body): int
    {
        $upload = self::upload($id);
        $fh = fopen(self::partPath($id), 'r+b');
        try {
            if (!flock($fh, LOCK_EX | LOCK_NB)) {
                throw new HttpError(409, 'Another chunk is still being written.');
            }
            $have = fstat($fh)['size'];
            if ($offset !== $have) {
                throw new HttpError(409, "Expected offset $have, got $offset.");
            }
            fseek($fh, $offset);
            $room = $upload['size'] - $have;
            $written = stream_copy_to_stream($body, $fh, $room + 1);
            if ($written === false || $written > $room) {
                ftruncate($fh, $have);
                throw new HttpError(413, 'More data was sent than the declared size.');
            }
            fflush($fh);
            return $have + $written;
        } finally {
            fclose($fh);
        }
    }

    /** Hashes a finished upload. Call store() afterwards, inside the transaction that references it. */
    public static function finish(string $id, string $expectedSha256 = ''): array
    {
        $upload = self::upload($id);
        if ($upload['received'] !== (int) $upload['size']) {
            throw new HttpError(409, "Upload is incomplete: {$upload['received']} of {$upload['size']} bytes.");
        }
        $file = self::hashFile(self::partPath($id)) + ['filename' => $upload['filename'], 'upload_id' => $id];
        if ($expectedSha256 !== '' && !hash_equals(strtolower($expectedSha256), $file['sha256'])) {
            throw new HttpError(422, 'SHA-256 mismatch: the file was damaged in transit.');
        }
        return $file;
    }

    public static function hashFile(string $path): array
    {
        $h256 = hash_init('sha256');
        $h512 = hash_init('sha512');
        $fh = fopen($path, 'rb');
        while (!feof($fh)) {
            $buf = fread($fh, 1 << 20);
            hash_update($h256, $buf);
            hash_update($h512, $buf);
        }
        fclose($fh);
        return [
            'tmp' => $path,
            'size' => (int) filesize($path),
            'sha256' => hash_final($h256),
            'sha512' => base64_encode(hash_final($h512, true)),
        ];
    }

    /** Must run inside Db::tx(), so release() can't delete the blob before the new row exists. */
    public static function store(array $file): void
    {
        $dest = self::blobPath($file['sha256']);
        if (is_file($dest)) {
            unlink($file['tmp']);
        } else {
            if (!is_dir(dirname($dest))) {
                mkdir(dirname($dest), 0750, true);
            }
            chmod($file['tmp'], 0640);
            rename($file['tmp'], $dest);
        }
        if (isset($file['upload_id'])) {
            Db::run('DELETE FROM uploads WHERE id = ?', [$file['upload_id']]);
        }
    }

    /** Deletes blobs nothing points to any more. Must run inside Db::tx(). */
    public static function release(array $hashes): void
    {
        foreach (array_unique($hashes) as $sha) {
            $used = Db::value('SELECT EXISTS (SELECT 1 FROM assets WHERE sha256 = ?) OR EXISTS (SELECT 1 FROM bucket_files WHERE sha256 = ?)', [$sha, $sha]);
            if (!$used && is_file(self::blobPath($sha))) {
                unlink(self::blobPath($sha));
            }
        }
    }

    public static function dropStaleUploads(): void
    {
        $cutoff = time() - 86400;
        Db::run('DELETE FROM uploads WHERE created_at < ?', [gmdate('Y-m-d\TH:i:s\Z', $cutoff)]);
        foreach (glob(data_dir('/tmp/*')) ?: [] as $path) {
            if (is_file($path) && filemtime($path) < $cutoff) {
                unlink($path);
            }
        }
    }

    /** Hands the transfer to nginx when it is in front, which also covers Range requests. */
    public static function send(string $sha256, string $mime, string $cacheControl, ?string $downloadAs = null): never
    {
        $path = self::blobPath($sha256);
        if (!is_file($path)) {
            error_log("sunup: missing blob $sha256");
            throw new HttpError(404, 'File not found.');
        }
        header("Content-Type: $mime");
        header("Cache-Control: $cacheControl");
        header('X-Content-Type-Options: nosniff');
        header('Access-Control-Allow-Origin: *');
        header('Cross-Origin-Resource-Policy: cross-origin');
        // Hosted HTML and SVG must never run as this site's own pages. Pictures, sound, video and PDFs
        // can't, and this would stop the browser's own player from opening them.
        if (!preg_match('#^(?:audio/|video/|image/(?!svg)|application/pdf$)#', $mime)) {
            header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
        }
        if ($downloadAs !== null) {
            header('Content-Disposition: attachment; filename="' . $downloadAs . '"');
        }
        if (env('ACCEL_REDIRECT') === '1') {
            header('X-Accel-Redirect: /_blobs/' . self::relativePath($sha256));
            exit;
        }
        header('Content-Length: ' . filesize($path));
        if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
            readfile($path);
        }
        exit;
    }
}
