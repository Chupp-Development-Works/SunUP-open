<?php
declare(strict_types=1);

final class Site
{
    /** @param string[] $p */
    public static function handle(array $p): never
    {
        match (true) {
            !$p => self::home(),
            $p[0] === 'dl' && count($p) === 4 => self::download($p[1], $p[2], $p[3]),
            $p[0] === 'cdn' && count($p) >= 3 => self::bucketFile($p[1], implode('/', array_slice($p, 2))),
            $p === ['_logo'] => Look::sendLogo(),
            $p === ['healthz'] => json_out(['ok' => (bool) Db::value('SELECT 1')]),
            count($p) === 1 && valid_slug($p[0]) => self::project($p[0]),
            default => throw new HttpError(404, 'There is nothing at this address.'),
        };
    }

    /** True while drawing a page for the manager's live view. */
    private static bool $inManager = false;

    public static function render(string $template, array $vars, int $status = 200): never
    {
        $isAdmin = str_starts_with($template, 'admin/');
        $nonce = base64_encode(random_bytes(12));
        $csp = [
            "default-src 'none'", "connect-src 'self'", "script-src 'self'", "style-src 'self' 'nonce-$nonce'", "font-src 'self'", "form-action 'self'", "base-uri 'none'",
            // Custom CSS may use pictures from this server's own buckets.
            "img-src 'self' data:" . (has_separate_files_host() ? ' ' . files_url() : ''),
            'frame-ancestors ' . (self::$inManager ? "'self'" : "'none'"),
        ];
        if ($isAdmin) {
            $csp[] = "frame-src 'self'";
            // The preview on the Files tab plays sound and video from the files address.
            $csp[] = "media-src 'self'" . (has_separate_files_host() ? ' ' . files_url() : '');
        }
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('Content-Security-Policy: ' . implode('; ', $csp));
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        $vars += ['title' => '', 'look' => $isAdmin ? Look::saved() : Look::current()];
        extract($vars, EXTR_SKIP);
        ob_start();
        require dirname(__DIR__) . "/templates/$template.php";
        $content = ob_get_clean();
        require dirname(__DIR__) . '/templates/' . ($isAdmin ? 'admin/layout.php' : 'layout.php');
        exit;
    }

    /** A public page for the manager's live view: the front page, a project, or an example when there's nothing to show yet. */
    public static function preview(string $page): never
    {
        self::$inManager = true;
        match ($page) {
            '' => self::home(),
            '_example' => self::example(),
            default => self::project($page),
        };
    }

    private static function example(): never
    {
        $file = fn (string $name, string $os, string $arch, int $size) => ['filename' => $name, 'os' => $os, 'arch' => $arch, 'size' => $size, 'sha256' => hash('sha256', $name)];
        $release = fn (string $version, int $daysAgo, string $notes) => [
            'version' => $version, 'channel' => 'stable', 'status' => 'live', 'notes' => $notes, 'yank_message' => '', 'published_at' => gmdate('Y-m-d\TH:i:s\Z', time() - $daysAgo * 86400),
            'assets' => [
                $file("example-$version-setup.exe", 'windows', 'x64', 48_300_000), $file("example-$version.dmg", 'macos', 'arm64', 52_100_000),
                $file("example-$version-x86_64.AppImage", 'linux', 'x64', 57_800_000),
            ],
        ];
        $releases = [
            $release('1.2.0', 3, "- Opens large files twice as fast\n- Adds a dark mode\n- Fixes a crash when the network drops"),
            $release('1.1.0', 31, "- Adds search\n- Remembers the size of the window"),
            $release('1.0.0', 74, 'The first release.'),
        ];
        self::render('project', [
            'title' => 'Example app', 'project' => ['slug' => '_example', 'name' => 'Example app', 'tagline' => 'What a project looks like once it has a release.', 'homepage' => '', 'accent' => '', 'public_key' => ''],
            'channel' => 'stable', 'channels' => ['stable'], 'releases' => $releases, 'latest' => $releases[0], 'os' => 'windows', 'primary' => $releases[0]['assets'][0],
        ]);
    }

    public static function error(int $status, string $message): never
    {
        self::render('error', ['title' => 'Error', 'status' => $status, 'message' => $message], $status);
    }

    private static function home(): never
    {
        $projects = Db::all('SELECT * FROM projects WHERE listed = 1 ORDER BY name COLLATE NOCASE');
        foreach ($projects as &$project) {
            $project['latest'] = Releases::pick($project, Releases::firstChannel($project))[0] ?? null;
        }
        header('Vary: Cookie');
        header('Cache-Control: private, max-age=0, must-revalidate');
        self::render('home', ['projects' => $projects]);
    }

    private static function project(string $slug): never
    {
        $project = Releases::project($slug);
        $channel = input($_GET, 'channel');
        $channel = in_array($channel, Releases::CHANNELS, true) ? $channel : Releases::firstChannel($project);
        // Releases still rolling out stay off the page until they reach everyone.
        $everyone = fn (array $r) => $r['status'] === 'yanked' || (int) $r['rollout'] >= 100;
        $releases = array_values(array_filter(Releases::visible((int) $project['id'], $channel, ['live', 'yanked']), $everyone));
        $latest = array_values(array_filter($releases, fn (array $r) => $r['status'] === 'live'))[0] ?? null;
        [$os, $arch] = self::visitorPlatform();
        header('Vary: User-Agent, Cookie');
        header('Cache-Control: private, max-age=0, must-revalidate');
        self::render('project', [
            'title' => $project['name'], 'project' => $project, 'channel' => $channel,
            'releases' => $releases, 'latest' => $latest, 'os' => $os,
            'primary' => $latest && $os !== '' ? (Platform::bestAsset($latest['assets'], $os, $arch) ?? Platform::bestAsset($latest['assets'], $os)) : null,
            'channels' => array_column(Db::all("SELECT DISTINCT channel FROM releases WHERE project_id = ? AND status = 'live' AND rollout = 100", [$project['id']]), 'channel'),
        ]);
    }

    /** @return array{0: string, 1: string} */
    private static function visitorPlatform(): array
    {
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $arch = match (true) {
            (bool) preg_match('/aarch64|arm64/i', $ua) => 'arm64',
            // Every Mac reports Intel, so claiming x64 there would be a guess.
            (bool) preg_match('/x86_64|x64|Win64|WOW64/i', $ua) => 'x64',
            default => '',
        };
        return match (true) {
            (bool) preg_match('/iPhone|iPad/', $ua) => ['', ''],
            str_contains($ua, 'Android') => ['android', ''],
            str_contains($ua, 'Windows') => ['windows', $arch],
            str_contains($ua, 'Mac OS X') => ['macos', ''],
            str_contains($ua, 'Linux') => ['linux', $arch],
            default => ['', ''],
        };
    }

    private static function download(string $slug, string $version, string $file): never
    {
        $project = Releases::project($slug);
        if ($version === 'latest') {
            // /dl/kiosk/latest/linux or /dl/kiosk/latest/linux-arm64: a stable link for docs and scripts
            [$os, $arch] = explode('-', $file, 2) + [1 => ''];
            $os = Platform::os($os);
            $pick = Releases::pick($project, Releases::channel(input($_GET, 'channel') ?: Releases::firstChannel($project)), $os, $arch === '' ? '' : Platform::arch($arch))
                ?? throw new HttpError(404, 'No release for that platform yet.');
            header('Cache-Control: no-store');
            redirect(Releases::assetUrl($slug, $pick[0]['version'], $pick[1]['filename']), 302);
        }
        $release = Releases::find((int) $project['id'], Releases::version($version));
        $asset = array_column($release['assets'], null, 'filename')[$file] ?? null;
        if (!$asset || $release['status'] === 'draft') {
            throw new HttpError(404, 'File not found.');
        }
        if ($release['status'] === 'yanked') {
            throw new HttpError(410, "Version $version was pulled. " . $release['yank_message']);
        }
        // Resumed transfers send further Range requests; only the first one is a download.
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && preg_match('/^(bytes=0-.*)?$/D', $_SERVER['HTTP_RANGE'] ?? '')) {
            Downloads::count((int) $project['id'], (int) $asset['id']);
        }
        // Five minutes, so a pulled release stops being served from caches quickly.
        Storage::send($asset['sha256'], 'application/octet-stream', 'public, max-age=300', $asset['filename']);
    }

    private static function bucketFile(string $bucketName, string $path): never
    {
        $bucket = Db::one('SELECT * FROM buckets WHERE name = ?', [$bucketName]);
        $file = $bucket ? Db::one('SELECT * FROM bucket_files WHERE bucket_id = ? AND path = ?', [$bucket['id'], $path]) : null;
        // A private file without a good token looks exactly like one that isn't there.
        if (!$file || ($bucket['private'] && !Links::allows($bucket, $path, input($_GET, 'token')))) {
            throw new HttpError(404, 'File not found.');
        }
        if ($bucket['private']) {
            header('X-Robots-Tag: noindex');
        }
        // Private files are checked again every time, so a link that's turned off stops right away.
        Storage::send($file['sha256'], $file['mime'], $bucket['private'] ? 'private, no-cache' : 'public, max-age=' . (int) $bucket['max_age']);
    }
}
