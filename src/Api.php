<?php
declare(strict_types=1);

final class Api
{
    /** @param string[] $p path segments after /api/v1/ */
    public static function handle(string $method, array $p): never
    {
        $n = count($p);
        if ($method === 'OPTIONS') {
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: GET');
            http_response_code(204);
            exit;
        }
        if ($p === ['projects'] && $method === 'POST') {
            Auth::requireWrite();
            $body = self::body();
            $project = Releases::createProject(input($body, 'name'), input($body, 'slug'));
            json_out(['slug' => $project['slug'], 'name' => $project['name']], 201);
        }
        if ($p[0] === 'projects' && $n >= 2) {
            $project = Releases::project($p[1]);
            if ($method === 'GET') {
                header('Access-Control-Allow-Origin: *');
                match (true) {
                    $n === 2 => self::showProject($project),
                    $n === 3 && $p[2] === 'latest' => self::latest($project),
                    default => throw new HttpError(404, 'Not found.'),
                };
            }
            Auth::requireWrite((int) $project['id']);
            if (($p[2] ?? '') === 'releases') {
                self::writeRelease($method, $project, array_slice($p, 3));
            }
        }
        if ($p[0] === 'uploads') {
            Auth::requireWrite(anyToken: true);
            self::uploads($method, $p[1] ?? '');
        }
        if ($p[0] === 'buckets' && $n === 3 && $p[2] === 'files') {
            Auth::requireWrite();
            $bucket = Buckets::find($p[1]);
            if ($method === 'POST') {
                set_time_limit(0); // hashing a multi-gigabyte upload takes a while
                $body = self::body();
                $file = Storage::finish(input($body, 'upload_id'), input($body, 'sha256'));
                $path = Buckets::cleanPath(input($body, 'path', $file['filename']));
                $url = Buckets::put($bucket, $path, $file);
                json_out(['url' => $bucket['private'] ? Links::url($bucket, $path) : $url, 'sha256' => $file['sha256']], 201);
            }
            if ($method === 'GET') {
                json_out(['files' => array_map(fn (array $f) => [
                    'path' => $f['path'], 'size' => (int) $f['size'], 'sha256' => $f['sha256'], 'mime' => $f['mime'], 'updated_at' => $f['updated_at'], 'url' => Buckets::url($bucket['name'], $f['path']),
                ], Buckets::look($bucket, '', input($_GET, 'search'))['files'])]);
            }
            if ($method === 'DELETE') {
                Buckets::deleteFiles($bucket, [input($_GET, 'path')]);
                json_out(['deleted' => true]);
            }
        }
        throw new HttpError(404, 'Not found.');
    }

    private static function body(): array
    {
        $data = json_decode((string) file_get_contents('php://input', false, null, 0, 1 << 20), true);
        return is_array($data) ? $data : throw new HttpError(400, 'Send a JSON object.');
    }

    public static function assetJson(array $project, array $release, array $a): array
    {
        return [
            'filename' => $a['filename'], 'os' => $a['os'], 'arch' => $a['arch'], 'size' => (int) $a['size'],
            'sha256' => $a['sha256'], 'signature' => $a['signature'] ?: null,
            'url' => Releases::assetUrl($project['slug'], $release['version'], $a['filename']),
        ];
    }

    public static function releaseJson(array $project, array $r): array
    {
        return [
            'version' => $r['version'], 'channel' => $r['channel'], 'published_at' => $r['published_at'], 'notes' => $r['notes'],
            'page' => app_url("/{$project['slug']}#v{$r['version']}"),
            'assets' => array_map(fn (array $a) => self::assetJson($project, $r, $a), $r['assets']),
        ];
    }

    private static function showProject(array $project): never
    {
        header('Cache-Control: public, max-age=60');
        $limit = max(1, min(50, (int) input($_GET, 'limit', '5')));
        $releases = array_filter(
            Releases::visible((int) $project['id'], Releases::channel(input($_GET, 'channel') ?: Releases::firstChannel($project))),
            fn (array $r) => (int) $r['rollout'] >= 100
        );
        json_out([
            'project' => ['slug' => $project['slug'], 'name' => $project['name'], 'tagline' => $project['tagline'], 'accent' => Look::buttonColor($project), 'page' => app_url('/' . $project['slug'])],
            'releases' => array_map(
                fn (array $r) => self::releaseJson($project, $r) + ['notes_html' => Markdown::render($r['notes'])],
                array_slice(array_values($releases), 0, $limit)
            ),
        ]);
    }

    /**
     * The update check. "action" is what the client should do:
     *   none      nothing to do
     *   update    a newer release is available
     *   rollback  the running version was pulled and the best release left is older
     */
    private static function latest(array $project): never
    {
        $channel = Releases::channel(input($_GET, 'channel') ?: Releases::firstChannel($project));
        $os = input($_GET, 'os');
        $os = $os === '' ? '' : Platform::os($os);
        $arch = input($_GET, 'arch');
        $arch = $arch === '' ? '' : Platform::arch($arch);
        $current = input($_GET, 'current');
        $current = $current === '' ? null : Releases::version($current);
        $id = input($_GET, 'id');
        if ($id !== '' && !Fleet::validId($id)) {
            throw new HttpError(422, 'id must be 16 to 64 letters, digits, - or _. A random UUID works.');
        }
        header('Cache-Control: ' . ($id === '' && $current === null ? 'public, max-age=60' : 'no-store'));

        $pulled = $current === null ? null
            : Db::one("SELECT yank_message FROM releases WHERE project_id = ? AND version = ? AND status = 'yanked'", [$project['id'], $current]);
        $pick = Releases::pick($project, $channel, $os, $arch, $id);
        $action = 'none';
        if ($pick && $current !== null) {
            $order = Version::compare($pick[0]['version'], $current);
            $action = $order > 0 ? 'update' : ($order < 0 && $pulled ? 'rollback' : 'none');
        }
        if ($id !== '' && $current !== null) {
            Fleet::seen($project, $id, $current, $os, $arch, $channel);
        }
        json_out([
            'project' => $project['slug'],
            'channel' => $channel,
            'action' => $action,
            'current' => $current === null ? null : ['version' => $current, 'pulled' => $pulled !== null, 'message' => $pulled['yank_message'] ?? null],
            'latest' => $pick ? self::releaseJson($project, $pick[0]) + ['asset' => $pick[1] ? self::assetJson($project, $pick[0], $pick[1]) : null] : null,
        ]);
    }

    private static function uploads(string $method, string $id): never
    {
        if ($method === 'POST' && $id === '') {
            $body = self::body();
            $id = Storage::begin(input($body, 'filename'), (int) input($body, 'size'));
            [$os, $arch] = Platform::guess(input($body, 'filename'));
            json_out(['id' => $id, 'chunk_size' => Storage::CHUNK_BYTES, 'os' => $os, 'arch' => $arch], 201);
        }
        if ($method === 'GET') {
            $u = Storage::upload($id);
            json_out(['received' => $u['received'], 'size' => (int) $u['size']]);
        }
        if ($method === 'PUT') {
            json_out(['received' => Storage::append($id, (int) input($_GET, 'offset', '-1'), fopen('php://input', 'rb'))]);
        }
        throw new HttpError(405, 'Method not allowed.');
    }

    /** @param string[] $p path segments after /releases/ */
    private static function writeRelease(string $method, array $project, array $p): never
    {
        set_time_limit(0); // hashing a multi-gigabyte upload takes a while
        $pid = (int) $project['id'];
        if ($method === 'POST' && !$p) {
            $body = self::body();
            $version = Releases::version(input($body, 'version'));
            $channel = Releases::channel(input($body, 'channel', 'stable'));
            // Reusing a draft lets a publish that failed halfway simply be run again.
            if (Db::one("SELECT 1 FROM releases WHERE project_id = ? AND version = ? AND status = 'draft'", [$pid, $version])) {
                Releases::update(Releases::find($pid, $version), ['channel' => $channel, 'notes' => input($body, 'notes')]);
            } else {
                Releases::create($project, $version, $channel, input($body, 'notes'));
            }
            json_out(['version' => $version, 'status' => 'draft'], 201);
        }
        if (!$p) {
            throw new HttpError(405, 'Method not allowed.');
        }
        $release = Releases::find($pid, Releases::version($p[0]));
        if (count($p) === 1 && $method === 'PATCH') {
            Releases::update($release, array_intersect_key(self::body(), array_flip(['channel', 'notes', 'rollout', 'status', 'yank_message'])));
            $r = Releases::find($pid, $release['version']);
            json_out(['version' => $r['version'], 'status' => $r['status'], 'channel' => $r['channel'], 'rollout' => (int) $r['rollout']]);
        }
        if (count($p) === 2 && $p[1] === 'assets' && $method === 'POST') {
            $body = self::body();
            $file = Storage::finish(input($body, 'upload_id'), input($body, 'sha256'));
            $meta = [];
            foreach (['os', 'arch', 'signature', 'sparkle_signature', 'tauri_signature'] as $k) {
                $meta[$k] = input($body, $k);
            }
            Releases::addAsset($project, $release, $file, $meta);
            json_out(['filename' => $file['filename'], 'sha256' => $file['sha256'], 'size' => $file['size']], 201);
        }
        if (count($p) === 3 && $p[1] === 'assets' && $method === 'DELETE') {
            Releases::deleteAsset($release, $p[2]);
            json_out(['deleted' => true]);
        }
        if (count($p) === 4 && $p[1] === 'assets' && $p[3] === 'signature' && $method === 'PUT') {
            $body = self::body();
            Releases::signAsset($project, $release, $p[2], input($body, 'signature'), input($body, 'sparkle_signature'));
            json_out(['signed' => true]);
        }
        throw new HttpError(404, 'Not found.');
    }
}
