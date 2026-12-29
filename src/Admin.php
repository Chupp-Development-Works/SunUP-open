<?php
declare(strict_types=1);

final class Admin
{
    /** @param string[] $p path segments after /manage/ */
    public static function handle(string $method, array $p): never
    {
        header('Cache-Control: no-store');
        $visitor = CloudflareAccess::visitor();
        $ways = Auth::ways();
        if ($ways['cloudflare'] && $visitor) {
            Auth::continueAs($visitor);
            if ($p === ['login']) {
                redirect(app_url('/manage'));
            }
        } elseif (!$ways['password']) {
            Site::render('admin/blocked', ['title' => 'Sign in through Cloudflare'], 403);
        } elseif ($p === ['login']) {
            self::login($method, $visitor);
        } elseif (!Auth::isAdmin()) {
            redirect(app_url('/manage/login'));
        }
        Activity::$who = $_SESSION['who'] ?? 'Manager';
        if ($method === 'POST') {
            Auth::checkCsrf(input($_POST, 'csrf'));
            try {
                $back = self::post($p);
            } catch (HttpError $e) {
                self::flash($e->getMessage(), 'error');
                $back = self::cameFrom();
            }
            redirect(app_url($back));
        }
        self::get($p);
    }

    private static function login(string $method, ?array $visitor): never
    {
        $error = '';
        $status = 200;
        if ($method === 'POST') {
            // Login has no CSRF token yet; SameSite=Strict and this header check cover it.
            if (!in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['same-origin', 'none'], true)) {
                throw new HttpError(403, 'Sign in from this site.');
            }
            try {
                Auth::login(input($_POST, 'password'));
                if ($visitor && input($_POST, 'only_cloudflare') === '1') {
                    self::trustCloudflare($visitor);
                }
                redirect(app_url('/manage'));
            } catch (HttpError $e) {
                [$error, $status] = [$e->getMessage(), $e->status];
            }
        }
        Site::render('admin/login', ['title' => 'Sign in', 'error' => $error, 'visitor' => $visitor], $status);
    }

    private static function trustCloudflare(array $visitor): void
    {
        CloudflareAccess::turnOn($visitor);
        Activity::$who = $visitor['email'];
        Activity::add('Made Cloudflare the only sign-in');
    }

    /** The manager page a form was sent from. */
    private static function cameFrom(): string
    {
        $path = (string) parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH);
        if (!preg_match('#^/manage(/[A-Za-z0-9%._+-]+)*$#D', $path)) {
            return '/manage';
        }
        // The folder or search they were looking at on the Files tab.
        parse_str((string) parse_url($_SERVER['HTTP_REFERER'], PHP_URL_QUERY), $query);
        $query = http_build_query(array_filter(['folder' => input($query, 'folder'), 'search' => input($query, 'search')], 'strlen'));
        return $path . ($query === '' ? '' : "?$query");
    }

    /** A release's status, as colored text. */
    public static function state(array $release): string
    {
        [$class, $text] = match (true) {
            $release['status'] === 'draft' => ['soft', 'Draft'],
            $release['status'] === 'yanked' => ['bad', 'Pulled'],
            (int) $release['rollout'] < 100 => ['warn', "Rolling out, {$release['rollout']}%"],
            default => ['good', 'Live'],
        };
        return "<span class=\"state $class\">$text</span>";
    }

    /** Downloads per day as bars, with the numbers as a table underneath. $days comes from Downloads::perDay(). */
    public static function chart(array $days): string
    {
        // The next round number up: 1 to 5, 6, 8, 10, 20 and so on.
        $size = 10 ** max(0, strlen((string) max($days)) - 1);
        $top = min(array_filter(array_map(fn (int $n) => $n * $size, [1, 2, 3, 4, 5, 6, 8, 10]), fn (int $n) => $n >= max($days)));
        $band = 100 / count($days);
        $label = fn (string $day) => gmdate('M j', (int) strtotime($day));
        $dates = array_keys($days);
        $bars = $rows = '';
        foreach (array_values($days) as $i => $n) {
            [$x, $height] = [$i * $band, $n * 100 / $top];
            // Runs past the bottom edge, so only its top corners look round.
            $bars .= $n ? sprintf('<rect class="mark" x="%.2f%%" y="%.2f%%" width="%.2f%%" height="%.2f%%" rx="4"/>', $x + $band * .2, 100 - $height, $band * .6, $height + 10) : '';
            $bars .= sprintf('<rect class="hit" x="%.2f%%" width="%.2f%%" height="100%%" data-label="%s" data-n="%s"/>', $x, $band, $label($dates[$i]), number_format($n));
            $rows .= $n ? "<tr><td>{$label($dates[$i])}</td><td class=\"num\">" . number_format($n) . '</td></tr>' : '';
        }
        $total = number_format(array_sum($days));
        return '<div class="chart"><div class="ticks" aria-hidden="true"><span>' . number_format($top) . '</span><span>0</span></div>'
            . "<svg role=\"img\" aria-label=\"Downloads per day, $total in the last " . count($days) . " days\"><line x2=\"100%\" y1=\".5\" y2=\".5\"/>$bars</svg>"
            . '<div class="axis" aria-hidden="true"><span>' . implode('</span><span>', array_map($label, [$dates[0], $dates[intdiv(count($dates), 2)], end($dates)])) . '</span></div></div>'
            . "<details class=\"as-table\"><summary>Show the numbers</summary><table><thead><tr><th>Day</th><th class=\"num\">Downloads</th></tr></thead><tbody>$rows</tbody></table></details>";
    }

    /** Just the bars, small, for a project's card. */
    public static function smallChart(array $days): string
    {
        [$top, $band, $bars] = [max(1, ...array_values($days)), 100 / count($days), ''];
        foreach (array_values($days) as $i => $n) {
            // A quiet day still gets a sliver, so the row reads as days.
            $height = max(3, $n * 100 / $top);
            $bars .= sprintf('<rect class="%s" x="%.2f%%" y="%.2f%%" width="%.2f%%" height="%.2f%%" rx="2"/>', $n ? 'mark' : 'none', $i * $band + $band * .15, 100 - $height, $band * .7, $height + 10);
        }
        return '<svg class="small-chart" role="img" aria-label="Downloads per day, last ' . count($days) . " days\">$bars</svg>";
    }

    private static function flash(string $message, string $kind = 'ok'): void
    {
        $_SESSION['flash'] = [$kind, $message];
    }

    private static function page(string $template, array $vars): never
    {
        $toasts = isset($_SESSION['flash']) ? [[$_SESSION['flash'][0], e($_SESSION['flash'][1])]] : [];
        unset($_SESSION['flash']);
        foreach ($vars['syncProblems'] ?? [] as $p) {
            $toasts[] = ['error', 'GitHub sync for <a href="/manage/projects/' . e($p['slug']) . '/settings">' . e($p['name']) . '</a>: ' . e($p['last_sync_result'])];
        }
        $visitor = CloudflareAccess::visitor();
        Site::render("admin/$template", $vars + [
            'admin' => true, 'toasts' => $toasts, 'csrf' => '<input type="hidden" name="csrf" value="' . e(Auth::csrf()) . '">',
            'cloudflare' => CloudflareAccess::isOn() && $visitor, 'who' => $_SESSION['who'] ?? 'Manager', 'visitor' => $visitor,
            'counts' => ['projects' => (int) Db::value('SELECT COUNT(*) FROM projects'), 'buckets' => (int) Db::value('SELECT COUNT(*) FROM buckets')],
            'section' => '', 'activity' => Activity::latest(), 'newer' => Updates::newer(),
        ]);
    }

    private static function get(array $p): never
    {
        $activeSince = gmdate('Y-m-d\TH:i:s\Z', time() - Fleet::ACTIVE_DAYS * 86400);
        if (!$p) {
            self::page('overview', [
                'title' => 'Overview', 'section' => 'overview',
                'days' => Downloads::perDay(), 'platforms' => Downloads::byPlatform(),
                'firstProject' => Db::value('SELECT slug FROM projects ORDER BY id LIMIT 1'),
                'hasRelease' => (bool) Db::value("SELECT 1 FROM releases WHERE status = 'live'"),
                'facts' => [
                    'projects' => (int) Db::value('SELECT COUNT(*) FROM projects'),
                    'downloads' => (int) Db::value('SELECT COALESCE(SUM(downloads), 0) FROM assets'),
                    'installs' => (int) Db::value('SELECT COUNT(*) FROM installs WHERE last_seen >= ?', [$activeSince]),
                    'free' => (int) disk_free_space(data_dir()),
                ],
                'syncProblems' => Db::all("SELECT slug, name, last_sync_result FROM projects WHERE github_repo <> '' AND last_sync_result LIKE 'Failed:%'"),
                'releases' => Db::all(
                    "SELECT r.*, p.slug, p.name, (SELECT COALESCE(SUM(downloads), 0) FROM assets WHERE release_id = r.id) AS downloads
                     FROM releases r JOIN projects p ON p.id = r.project_id WHERE r.published_at IS NOT NULL ORDER BY r.published_at DESC LIMIT 10"
                ),
            ]);
        }
        if ($p === ['update']) {
            self::page('update', ['title' => 'Update']);
        }
        // Open manager pages ask for this now and then, so the Update button shows up without a reload.
        if ($p === ['update', 'newer']) {
            json_out(['version' => Updates::newer()]);
        }
        if ($p === ['look']) {
            $typed = $_SESSION['look_typed'] ?? [];
            unset($_SESSION['look_typed'], $_SESSION['look_draft']);
            $pages = array_column(Db::all("SELECT slug, name FROM projects p WHERE EXISTS (SELECT 1 FROM releases WHERE project_id = p.id AND status = 'live') ORDER BY name COLLATE NOCASE"), 'name', 'slug');
            self::page('look', ['title' => 'Look', 'section' => 'look', 'values' => $typed + Look::saved(), 'pages' => ($pages ?: ['_example' => 'Example project']) + ['' => 'Front page']]);
        }
        if ($p === ['look', 'preview']) {
            Look::showDraft((isset($_GET['saved']) ? null : $_SESSION['look_draft'] ?? null) ?? Look::saved());
            Site::preview(input($_GET, 'page'));
        }
        if ($p === ['projects']) {
            $projects = Db::all(
                "SELECT p.*, (SELECT COALESCE(SUM(a.downloads), 0) FROM assets a JOIN releases r ON r.id = a.release_id WHERE r.project_id = p.id) AS downloads,
                    (SELECT COUNT(*) FROM installs i WHERE i.project_id = p.id AND i.last_seen >= ?) AS installs
                 FROM projects p ORDER BY p.name COLLATE NOCASE",
                [$activeSince]
            );
            foreach ($projects as &$project) {
                $project['latest'] = Releases::pick($project, 'nightly')[0] ?? null;
                $project['days'] = Downloads::perDay((int) $project['id']);
            }
            self::page('projects', ['title' => 'Projects', 'section' => 'projects', 'projects' => $projects]);
        }
        if ($p[0] === 'projects' && (count($p) === 2 || (count($p) === 3 && in_array($p[2], ['installs', 'connect', 'settings'], true)))) {
            $project = Releases::project($p[1]);
            $tab = $p[2] ?? '';
            $vars = ['title' => $project['name'], 'section' => 'projects', 'project' => $project, 'tab' => $tab];
            if ($tab === '') {
                $vars['days'] = Downloads::perDay((int) $project['id']);
                $vars['releases'] = Releases::withAssets(Releases::sort(Db::all('SELECT * FROM releases WHERE project_id = ?', [$project['id']])));
            } elseif ($tab === 'installs') {
                $vars['byVersion'] = Fleet::counts((int) $project['id'], 'version');
                $vars['byOs'] = Fleet::counts((int) $project['id'], 'os');
            }
            self::page('project-' . ($tab ?: 'releases'), $vars);
        }
        if ($p[0] === 'projects' && count($p) === 4 && $p[2] === 'releases') {
            $project = Releases::project($p[1]);
            self::page('release', ['title' => "{$project['name']} $p[3]", 'section' => 'projects', 'project' => $project, 'release' => Releases::find((int) $project['id'], $p[3])]);
        }
        if ($p === ['buckets']) {
            self::page('buckets', ['title' => 'Files', 'section' => 'buckets', 'keys' => Links::all(), 'buckets' => Db::all(
                'SELECT b.*, COUNT(f.id) AS files, COALESCE(SUM(f.size), 0) AS size FROM buckets b LEFT JOIN bucket_files f ON f.bucket_id = b.id GROUP BY b.id ORDER BY b.name'
            )]);
        }
        // Where a private file's name leads.
        if ($p[0] === 'buckets' && count($p) === 3 && $p[2] === 'open') {
            redirect(Links::forManager(Buckets::find($p[1]), Buckets::cleanPath(input($_GET, 'path'))), 302);
        }
        if ($p[0] === 'buckets' && count($p) === 2) {
            $bucket = Buckets::find($p[1]);
            $folder = trim(input($_GET, 'folder'), '/');
            $search = input($_GET, 'search');
            self::page('bucket', [
                'title' => $bucket['name'], 'section' => 'buckets', 'bucket' => $bucket, 'labels' => Links::labels(),
                'folder' => $folder, 'search' => $search, 'allFolders' => Buckets::folders($bucket), ...Buckets::look($bucket, $folder, $search),
            ]);
        }
        if ($p === ['tokens']) {
            $new = $_SESSION['new_token'] ?? null;
            unset($_SESSION['new_token']);
            self::page('tokens', [
                'title' => 'API tokens', 'section' => 'tokens', 'newToken' => $new,
                'tokens' => Db::all('SELECT t.*, p.name AS project FROM tokens t LEFT JOIN projects p ON p.id = t.project_id ORDER BY t.created_at DESC'),
                'projects' => Db::all('SELECT id, name FROM projects ORDER BY name COLLATE NOCASE'),
                'firstProject' => Db::value('SELECT slug FROM projects ORDER BY id LIMIT 1'),
            ]);
        }
        throw new HttpError(404, 'No such admin page.');
    }

    /** Handles a form and returns the path to go to next. */
    private static function post(array $p): string
    {
        switch ($p[0] ?? '') {
            case 'logout':
                $visitor = CloudflareAccess::isOn() ? CloudflareAccess::visitor() : null;
                Auth::logout();
                if ($visitor) {
                    // A page of its own, because the browser won't let a form redirect on to Cloudflare's site.
                    header('Refresh: 0; url=/cdn-cgi/access/logout');
                    Site::render('admin/signed-out', ['title' => 'Signing out']);
                }
                return '/manage/login';
            case 'sign-in':
                return self::postSignIn();
            case 'projects':
                return ($p[1] ?? '') === 'new' ? self::createProject() : self::postProject(Releases::project($p[1] ?? ''), array_slice($p, 2));
            case 'links':
                self::flash('Every link for ' . Links::turnOff((int) input($_POST, 'id')) . ' stopped working.');
                return '/manage/buckets';
            case 'buckets':
                return self::postBucket(array_slice($p, 1));
            case 'look':
                return self::postLook(array_slice($p, 1));
            case 'update':
                Updates::check() ? self::flash('Checked just now.') : self::flash("GitHub didn't answer. Try again later.", 'error');
                return '/manage/update';
            case 'tokens':
                if (($p[1] ?? '') === 'new') {
                    $projectId = (int) input($_POST, 'project_id');
                    $name = input($_POST, 'name');
                    if ($name === '') {
                        throw new HttpError(422, 'Give the token a name.');
                    }
                    if ($projectId && !Db::one('SELECT 1 FROM projects WHERE id = ?', [$projectId])) {
                        throw new HttpError(422, 'No such project.');
                    }
                    Activity::add("Created the API token $name");
                    $_SESSION['new_token'] = Auth::createToken(mb_substr($name, 0, 80), $projectId ?: null);
                } elseif (($p[1] ?? '') === 'delete') {
                    $id = (int) input($_POST, 'id');
                    Activity::add('Revoked the API token ' . Db::value('SELECT name FROM tokens WHERE id = ?', [$id]));
                    Db::run('DELETE FROM tokens WHERE id = ?', [$id]);
                    self::flash('Token revoked.');
                }
                return '/manage/tokens';
        }
        throw new HttpError(404, 'Unknown action.');
    }

    private static function postSignIn(): string
    {
        $before = Auth::ways();
        $cloudflare = input($_POST, 'cloudflare') === '1';
        $password = input($_POST, 'password') === '1';
        if (!$cloudflare && !$password) {
            throw new HttpError(422, 'Keep at least one way to sign in.');
        }
        $trust = $cloudflare ? CloudflareAccess::read(input($_POST, 'team'), input($_POST, 'aud')) : null;
        $visitor = $trust ? CloudflareAccess::from($trust) : null;
        // Two mistakes would lock the owner out: trusting an application that isn't in front of
        // this page, and going back to a password they no longer have.
        if ($cloudflare && !$password && !$visitor) {
            throw new HttpError(409, "This visit didn't come through that Cloudflare application, so you'd be locked out. Check the team and AUD tag, or keep the password on.");
        }
        if ($password && !$before['password']) {
            Auth::checkPassword(input($_POST, 'current'));
        }
        $trust ? CloudflareAccess::turnOn($trust, $password) : CloudflareAccess::turnOff();
        if (Auth::ways() !== $before) {
            Activity::add('Changed sign-in to ' . implode(' or ', array_filter([$cloudflare ? 'Cloudflare' : '', $password ? 'the password' : ''])));
        }
        Auth::stay($visitor);
        self::flash('Saved.');
        return self::cameFrom();
    }

    private static function postLook(array $p): string
    {
        $values = Look::read($_POST);
        $logo = $_FILES['logo'] ?? null;
        if ($p === ['preview']) {
            try {
                $_SESSION['look_draft'] = Look::draft($values, $logo);
            } catch (HttpError $e) {
                json_out(['problem' => $e->getMessage()]);
            }
            json_out(['problem' => '', 'css' => Look::css($values)]);
        }
        try {
            Look::save($values, $logo);
        } catch (HttpError $e) {
            $_SESSION['look_typed'] = $values;
            throw $e;
        }
        self::flash('Saved.');
        return '/manage/look';
    }

    private static function createProject(): string
    {
        $slug = strtolower(input($_POST, 'slug'));
        if (!valid_slug($slug) || in_array($slug, ['manage', 'admin', 'api', 'dl', 'cdn', 'feeds', 'assets', 'healthz'], true)) {
            throw new HttpError(422, 'The address can use a-z, 0-9 and dashes, and can\'t be a reserved word.');
        }
        if (Db::one('SELECT 1 FROM projects WHERE slug = ?', [$slug])) {
            throw new HttpError(409, 'That address is taken.');
        }
        Db::insert('projects', ['slug' => $slug, 'name' => mb_substr(input($_POST, 'name') ?: $slug, 0, 80), 'accent' => '', 'created_at' => now()]);
        Activity::add('Added the project ' . (input($_POST, 'name') ?: $slug));
        return "/manage/projects/$slug";
    }

    private static function postProject(array $project, array $p): string
    {
        $home = "/manage/projects/{$project['slug']}";
        if ($p === ['settings']) {
            self::saveProject($project);
            Activity::add("Changed the settings of {$project['name']}");
            self::flash('Settings saved.');
            return "$home/settings";
        }
        if ($p === ['sync']) {
            Db::run('UPDATE projects SET sync_requested = 1 WHERE id = ?', [$project['id']]);
            self::flash('SunUP checks GitHub within a minute.');
            return "$home/settings";
        }
        if ($p === ['delete']) {
            self::confirm($project['slug']);
            Releases::deleteProject($project);
            self::flash("{$project['name']} was deleted.");
            return '/manage/projects';
        }
        if ($p === ['releases', 'new']) {
            $r = Releases::create($project, Releases::version(input($_POST, 'version')), Releases::channel(input($_POST, 'channel', 'stable')), '');
            return "$home/releases/{$r['version']}";
        }
        if ($p[0] === 'releases' && isset($p[1])) {
            $release = Releases::find((int) $project['id'], $p[1]);
            $page = "$home/releases/{$release['version']}";
            switch ($p[2] ?? '') {
                case '':
                    $changes = ['notes' => (string) ($_POST['notes'] ?? '')];
                    foreach (['channel', 'rollout'] as $key) {
                        $changes[$key] = input($_POST, $key);
                    }
                    if (input($_POST, 'publish') === '1') {
                        $changes['status'] = 'live';
                    }
                    Releases::update($release, $changes);
                    self::flash(isset($changes['status']) ? 'Published.' : 'Release saved.');
                    return $page;
                case 'pull':
                    Releases::update($release, ['status' => 'yanked', 'yank_message' => input($_POST, 'message')]);
                    self::flash('Pulled. Its downloads are off.');
                    return $page;
                case 'restore':
                    Releases::update($release, ['status' => 'live']);
                    self::flash('Restored.');
                    return $page;
                case 'asset-delete':
                    Releases::deleteAsset($release, input($_POST, 'filename'));
                    self::flash('File removed.');
                    return $page;
                case 'delete':
                    self::confirm($release['version']);
                    Releases::delete($release);
                    self::flash("{$release['version']} was deleted.");
                    return $home;
            }
        }
        throw new HttpError(404, 'Unknown action.');
    }

    private static function confirm(string $expected): void
    {
        if (input($_POST, 'confirm') !== $expected) {
            throw new HttpError(422, "Nothing was deleted. Type \"$expected\" to confirm.");
        }
    }

    private static function saveProject(array $project): void
    {
        $row = [
            'name' => mb_substr(input($_POST, 'name') ?: $project['slug'], 0, 80),
            'tagline' => mb_substr(input($_POST, 'tagline'), 0, 200),
            'homepage' => input($_POST, 'homepage'),
            'accent' => input($_POST, 'own_accent') === '1' ? strtolower(input($_POST, 'accent')) : '',
            'public_key' => input($_POST, 'public_key'),
            'github_repo' => preg_replace('#^https://github\.com/|(\.git)?/?$#', '', input($_POST, 'github_repo')),
            'listed' => input($_POST, 'listed') === '1' ? 1 : 0,
        ];
        if ($row['homepage'] !== '' && !is_web_address($row['homepage'])) {
            throw new HttpError(422, 'The website must start with http:// or https://.');
        }
        if ($row['accent'] !== '' && !preg_match('/^#[0-9a-f]{6}$/D', $row['accent'])) {
            throw new HttpError(422, 'The color must look like #1f5fbf.');
        }
        if ($row['public_key'] !== '' && strlen((string) base64_decode($row['public_key'], true)) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new HttpError(422, 'That is not a SunUP public key. Create one with: php cli/sunup.php keygen');
        }
        if ($row['github_repo'] !== '' && !preg_match('#^[A-Za-z0-9-]+/(?!\.\.?$)[A-Za-z0-9._-]+$#D', $row['github_repo'])) {
            throw new HttpError(422, 'The GitHub repository must look like owner/name.');
        }
        Db::run('UPDATE projects SET ' . implode(' = ?, ', array_keys($row)) . ' = ? WHERE id = ?', [...array_values($row), $project['id']]);
    }

    private static function postBucket(array $p): string
    {
        if ($p === ['new']) {
            $name = strtolower(input($_POST, 'name'));
            if (!valid_slug($name)) {
                throw new HttpError(422, 'Bucket names can use a-z, 0-9 and dashes.');
            }
            if (Db::one('SELECT 1 FROM buckets WHERE name = ?', [$name])) {
                throw new HttpError(409, 'That bucket already exists.');
            }
            Db::insert('buckets', ['name' => $name, 'private' => input($_POST, 'private') === '1' ? 1 : 0, 'created_at' => now()]);
            Activity::add("Added the bucket $name");
            return "/manage/buckets/$name";
        }
        $bucket = Buckets::find($p[0] ?? '');
        $page = "/manage/buckets/{$bucket['name']}";
        switch ($p[1] ?? '') {
            case '':
                $private = input($_POST, 'private') === '1' ? 1 : 0;
                Db::run('UPDATE buckets SET max_age = ?, private = ? WHERE id = ?', [max(0, min(31536000, (int) input($_POST, 'max_age'))), $private, $bucket['id']]);
                if ($private !== (int) $bucket['private']) {
                    Activity::add("Made the bucket {$bucket['name']} " . ($private ? 'private' : 'public'));
                }
                self::flash('Saved.');
                return $page;
            case 'link':
                try {
                    $path = Buckets::cleanPath(input($_POST, 'path'));
                    $days = (int) input($_POST, 'days');
                    if (!isset(Links::DAYS[$days])) {
                        throw new HttpError(422, 'Pick when the link stops working.');
                    }
                    if (!Db::one('SELECT 1 FROM bucket_files WHERE bucket_id = ? AND path = ?', [$bucket['id'], $path])) {
                        throw new HttpError(404, 'That file is gone.');
                    }
                    $label = input($_POST, 'label') === '' ? input($_POST, 'new_label') : input($_POST, 'label');
                    $url = Links::url($bucket, $path, $label, $days * 86400);
                    // Typing "discord" uses the "Discord" that's already there.
                    $label = (string) Db::value('SELECT label FROM link_keys WHERE label = ?', [trim($label)]);
                    Activity::add("Made a link to {$bucket['name']}/$path for $label");
                    json_out(['url' => $url, 'label' => $label]);
                } catch (HttpError $e) {
                    json_out(['error' => $e->getMessage()], $e->status);
                }
            case 'files':
                $paths = array_values(array_filter((array) ($_POST['paths'] ?? []), 'is_string'));
                if (!$paths) {
                    throw new HttpError(422, 'Pick at least one file.');
                }
                $many = count($paths) === 1 ? 'File' : count($paths) . ' files';
                if (input($_POST, 'do') === 'delete') {
                    Buckets::deleteFiles($bucket, $paths);
                    self::flash("$many deleted.");
                    return self::cameFrom();
                }
                $folder = trim(input($_POST, 'to'), '/ ');
                Buckets::move($bucket, array_combine($paths, array_map(fn (string $path) => ($folder === '' ? '' : "$folder/") . basename($path), $paths)));
                self::flash("$many moved.");
                return self::cameFrom();
            case 'rename':
                Buckets::move($bucket, [input($_POST, 'path') => input($_POST, 'to')]);
                self::flash('Saved.');
                return self::cameFrom();
            case 'delete':
                self::confirm($bucket['name']);
                Buckets::delete($bucket);
                self::flash("{$bucket['name']} was deleted.");
                return '/manage/buckets';
        }
        throw new HttpError(404, 'Unknown action.');
    }
}
