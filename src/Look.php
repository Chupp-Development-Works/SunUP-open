<?php
declare(strict_types=1);

/** How the public pages look: theme, name, logo, colors and custom CSS. Set on the manager's Look tab. */
final class Look
{
    public const THEMES = [
        'standard' => 'A clear page, with a card for each part',
        'split' => 'The download fills one side of the screen',
        'banner' => 'The download in a full-width band',
        'compact' => 'Small and quick, for long lists',
        'panels' => 'A dark dashboard, side by side',
        'journal' => 'The changes first, with files alongside',
    ];
    public const VARIABLES = [
        '--bg' => 'Page background',
        '--card' => 'Background of cards and code',
        '--ink' => 'Main text',
        '--soft' => 'Secondary text',
        '--line' => 'Borders and dividers',
        '--accent' => 'Buttons and bands. Your color sets this',
        '--on-accent' => 'Text on buttons and bands',
        '--font' => 'Text font',
        '--heading-font' => 'Heading font',
        '--radius' => 'Corner rounding',
        '--width' => 'Widest the content gets',
    ];
    private const MAX_CSS = 20000;
    private const MAX_LOGO = 200 * 1024;

    /** Unsaved values, shown in the manager's live view. */
    private static ?array $draft = null;

    public static function saved(): array
    {
        return (json_decode(Meta::get('look'), true) ?: []) + [
            'theme' => 'standard', 'name' => env('SITE_NAME', 'Downloads'), 'description' => '', 'home' => '', 'accent' => '',
            'footer' => '', 'manage_link' => false, 'visitor_themes' => true, 'css' => '', 'logo' => 0,
        ];
    }

    public static function isCustom(): bool
    {
        return Meta::get('look') !== '';
    }

    /** What the manager calls itself: the owner's name once there is one. */
    public static function brand(array $look): string
    {
        return $look['name'] === 'Downloads' ? 'SunUP' : $look['name'];
    }

    public static function showDraft(array $values): void
    {
        self::$draft = $values;
    }

    /** What to draw a page with: the saved look, plus what this visitor picked for themselves. */
    public static function current(): array
    {
        if (self::$draft) {
            return self::$draft + ['mode' => ''];
        }
        $look = self::saved() + ['mode' => ''];
        if ($look['visitor_themes']) {
            $theme = input($_COOKIE, 'sunup_theme');
            $mode = input($_COOKIE, 'sunup_mode');
            $look['theme'] = isset(self::THEMES[$theme]) ? $theme : $look['theme'];
            $look['mode'] = in_array($mode, ['light', 'dark'], true) ? $mode : '';
        }
        return $look;
    }

    /** The color for a project: its own, or the site's. Empty means the theme decides. */
    public static function accent(array $look, ?array $project = null): string
    {
        return ($project['accent'] ?? '') ?: $look['accent'];
    }

    /** Same, for the download button on other websites, which always needs a real color. */
    public static function buttonColor(array $project): string
    {
        $look = self::saved();
        return self::accent($look, $project) ?: self::colors($look['theme'])['--accent'];
    }

    /** The variables a theme sets, read from its stylesheet so there's only one place to change them. */
    public static function values(string $theme): array
    {
        $css = (string) file_get_contents(self::file($theme));
        preg_match('/:root\s*\{(.*?)\}/s', $css, $block);
        preg_match_all('/(--[a-z-]+):\s*([^;]+);/', $block[1] ?? '', $m);
        return array_combine($m[1], array_map('trim', $m[2]));
    }

    /** The same, with each light and dark pair cut down to the one the theme shows by itself. */
    private static function colors(string $theme): array
    {
        $css = (string) file_get_contents(self::file($theme));
        $side = str_contains($css, 'color-scheme: dark;') ? 2 : 1;
        return array_map(fn (string $value) => preg_match('/^light-dark\(([^,]+),([^)]+)\)$/', $value, $m) ? trim($m[$side]) : $value, self::values($theme));
    }

    private static function file(string $theme): string
    {
        return dirname(__DIR__) . "/public/assets/theme-$theme.css";
    }

    /** A small drawing of a theme, in its own colors. */
    public static function thumbnail(string $theme): string
    {
        $v = self::colors($theme);
        [$ink, $soft, $card, $line, $accent, $on] = [$v['--ink'], $v['--soft'], $v['--card'], $v['--line'], $v['--accent'], $v['--on-accent']];
        $b = fn (float $x, float $y, float $w, float $h, string $fill, float $r = 1) => "<rect x=\"$x\" y=\"$y\" width=\"$w\" height=\"$h\" rx=\"$r\" fill=\"$fill\"/>";
        $lines = fn (float $x, float $y, float $w, int $n, float $step = 8) => implode('', array_map(fn (int $i) => $b($x, $y + $i * $step, $w * ($i % 2 ? .7 : 1), 2.5, $soft), range(0, $n - 1)));
        $art = match ($theme) {
            'split' => $b(0, 0, 66, 96, $accent, 0) . $b(8, 56, 40, 8, $on) . $b(8, 72, 32, 11, $on, 2) . $b(78, 14, 26, 4, $ink) . $lines(78, 25, 70, 3) . $b(78, 54, 26, 4, $ink) . $lines(78, 65, 70, 3),
            'banner' => $b(0, 0, 160, 46, $accent, 0) . $b(16, 13, 50, 8, $on) . $b(16, 27, 34, 10, $on, 2) . $b(118, 15, 26, 7, $on) . $b(16, 56, 26, 4, $ink) . $lines(16, 67, 128, 3),
            'compact' => $b(14, 12, 34, 5, $ink) . $b(118, 10, 28, 9, $accent, 2) . implode('', array_map(fn (int $y) => $b(14, $y, 26, 3, $ink) . $b(50, $y, 60, 3, $soft) . $b(132, $y, 14, 3, $soft) . $b(14, $y + 7, 132, .8, $line, 0), [30, 43, 56, 69, 82])),
            'panels' => $b(12, 10, 40, 7, $ink) . $b(116, 9, 32, 10, $accent, 2) . $b(12, 28, 65, 58, $card, 3) . $b(83, 28, 65, 58, $card, 3) . $b(18, 35, 22, 4, $ink) . $lines(18, 46, 50, 4) . $b(89, 35, 22, 4, $ink) . $lines(89, 46, 50, 4),
            'journal' => $b(14, 12, 70, 10, $ink, 0) . $b(14, 30, 132, .8, $line, 0) . $b(14, 40, 30, 4, $ink) . $lines(14, 51, 72, 4) . $b(104, 40, 22, 4, $ink) . $lines(104, 51, 42, 4),
            default => $b(24, 12, 48, 9, $ink) . $b(24, 27, 36, 9, $accent, 2) . $b(24, 44, 112, 20, $card, 3) . $lines(30, 50, 92, 2, 6) . $b(24, 69, 112, 20, $card, 3) . $lines(30, 75, 92, 2, 6),
        };
        return '<svg viewBox="0 0 160 96" aria-hidden="true">' . $b(0, 0, 160, 96, $v['--bg'], 0) . $art . '</svg>';
    }

    /** Reads the Look form. The result may still have mistakes in it: see problem(). */
    public static function read(array $form): array
    {
        return [
            'theme' => input($form, 'theme'),
            'name' => input($form, 'name'),
            'description' => input($form, 'description'),
            'home' => input($form, 'home'),
            'accent' => input($form, 'use_accent') === '1' ? strtolower(input($form, 'accent')) : '',
            'footer' => input($form, 'footer'),
            'manage_link' => input($form, 'manage_link') === '1',
            'visitor_themes' => input($form, 'visitor_themes') === '1',
            'css' => str_replace("\r\n", "\n", input($form, 'css')),
            'logo' => input($form, 'remove_logo') === '1' ? 0 : self::saved()['logo'],
        ];
    }

    /** What's wrong with these values, for the person fixing it, or null. */
    public static function problem(array $v): ?string
    {
        return match (true) {
            !isset(self::THEMES[$v['theme']]) => 'Pick a theme.',
            $v['name'] === '' => 'Enter a name.',
            mb_strlen($v['name']) > 80 => 'Keep the name under 80 characters.',
            mb_strlen($v['description']) > 300 => 'Keep the description under 300 characters.',
            $v['home'] !== '' && !is_web_address($v['home']) => 'Your website must start with https:// or http://.',
            $v['accent'] !== '' && !preg_match('/^#[0-9a-f]{6}$/D', $v['accent']) => 'The color must look like #1f5fbf.',
            mb_strlen($v['footer']) > 300 => 'Keep the footer text under 300 characters.',
            strlen($v['css']) > self::MAX_CSS => 'Keep the custom CSS under ' . number_format(self::MAX_CSS) . ' characters.',
            // Would end the style tag early and turn the rest into HTML.
            stripos($v['css'], '</style') !== false => "Custom CSS can't contain </style>.",
            default => null,
        };
    }

    /** @param array|null $file an entry of $_FILES */
    public static function save(array $values, ?array $file): void
    {
        if ($problem = self::problem($values)) {
            throw new HttpError(422, $problem);
        }
        if ($logo = self::uploadedLogo($file)) {
            $values['logo'] = time();
        }
        $before = self::saved();
        Db::tx(function () use ($values, $logo): void {
            if ($logo) {
                Meta::set('logo', json_encode($logo, JSON_THROW_ON_ERROR));
            } elseif (!$values['logo']) {
                Meta::delete('logo');
            }
            Meta::set('look', json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        });
        $labels = ['theme' => 'theme', 'name' => 'name', 'description' => 'description', 'home' => 'website', 'accent' => 'color', 'footer' => 'footer', 'manage_link' => 'Manage link', 'visitor_themes' => 'visitor settings', 'css' => 'custom CSS', 'logo' => 'logo'];
        $changed = array_filter($labels, fn (string $label, string $key) => $values[$key] !== $before[$key], ARRAY_FILTER_USE_BOTH);
        if ($changed) {
            Activity::add('Changed the look: ' . implode(', ', $changed));
        }
    }

    /** The same values, with a logo that isn't saved yet inside them. */
    public static function draft(array $values, ?array $file): array
    {
        if ($problem = self::problem($values)) {
            throw new HttpError(422, $problem);
        }
        $logo = self::uploadedLogo($file);
        return $values + ['new_logo' => $logo ? "data:{$logo['type']};base64,{$logo['data']}" : ''];
    }

    /** @return array{type: string, data: string}|null */
    private static function uploadedLogo(?array $file): ?array
    {
        if (!$file || !is_int($file['error'] ?? null) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $data = $file['error'] === UPLOAD_ERR_OK ? (string) file_get_contents($file['tmp_name']) : '';
        if ($data === '' || strlen($data) > self::MAX_LOGO) {
            throw new HttpError(422, 'The logo must be a file up to 200 KB.');
        }
        $type = self::imageType($data) ?? throw new HttpError(422, 'The logo must be a PNG, JPEG, WebP or SVG.');
        return ['type' => $type, 'data' => base64_encode($data)];
    }

    /** Goes by what's in the file. Its name and the browser's word for it prove nothing. */
    private static function imageType(string $data): ?string
    {
        return match (true) {
            str_starts_with($data, "\x89PNG\r\n\x1a\n") => 'image/png',
            str_starts_with($data, "\xff\xd8\xff") => 'image/jpeg',
            str_starts_with($data, 'RIFF') && substr($data, 8, 4) === 'WEBP' => 'image/webp',
            preg_match('/^\s*(?:<\?xml[^>]*>\s*)?(?:<!--.*?-->\s*|<!DOCTYPE[^>]*>\s*)*<svg[\s>]/s', substr($data, 0, 4096)) === 1 => 'image/svg+xml',
            default => null,
        };
    }

    public static function logoUrl(array $look): string
    {
        return ($look['new_logo'] ?? '') ?: ($look['logo'] ? '/_logo?v=' . (int) $look['logo'] : '');
    }

    public static function sendLogo(): never
    {
        $logo = json_decode(Meta::get('logo'), true) ?? throw new HttpError(404, 'No logo.');
        header('Content-Type: ' . $logo['type']);
        header('Cache-Control: public, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        // An SVG opened by itself must not run as this site's own page.
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
        echo base64_decode($logo['data']);
        exit;
    }

    /** Remembers what a visitor picked for themselves, in their own browser. */
    public static function saveVisitorChoice(): never
    {
        foreach (['theme' => array_keys(self::THEMES), 'mode' => ['light', 'dark']] as $key => $allowed) {
            $value = input($_POST, $key);
            $keep = self::saved()['visitor_themes'] && in_array($value, $allowed, true);
            setcookie("sunup_$key", $keep ? $value : '', [
                'expires' => $keep ? time() + 31536000 : 1, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true,
                'secure' => str_starts_with(app_url(), 'https://'),
            ]);
        }
        $back = input($_POST, 'back', '/');
        redirect(app_url(preg_match('#^/[a-z0-9-]*$#D', $back) ? $back : '/'));
    }
}
