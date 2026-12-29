<?php
declare(strict_types=1);

/**
 * How the public pages look. A layout, colors, fonts and shape are separate choices, and a
 * ready-made look is one of each. Set on the manager's Look tab.
 */
final class Look
{
    public const LAYOUTS = [
        'standard' => 'Cards',
        'center' => 'Centered',
        'banner' => 'Banner',
        'split' => 'Split',
        'panels' => 'Dashboard',
        'journal' => 'Editorial',
        'compact' => 'List',
    ];
    /** The colors people pick. The rest, such as borders and text on buttons, are worked out from these. */
    public const COLORS = ['bg' => 'Page', 'card' => 'Cards', 'top' => 'Top area', 'ink' => 'Text', 'accent' => 'Buttons'];
    /** Name, then the light and dark colors, in the order of COLORS. */
    public const PALETTES = [
        'sunrise' => ['Sunrise', '#ffffff #f4f5f8 #1b2330 #1b2330 #ff6b57', '#11161f #1a2230 #1d2737 #f2f4f8 #ff6b57'],
        'midnight' => ['Midnight', '#ffffff #f3f6fc #0c1c40 #111c33 #2f6bf0', '#0a0f1c #131b2e #11214a #eaf0fb #3f78f5'],
        'forest' => ['Forest', '#ffffff #f0f5f1 #12382b #14241d #c5ee6a', '#0d1512 #16211c #12382b #e9f2ec #c5ee6a'],
        'sky' => ['Sky', '#ffffff #f0f7fd #d7ebfc #0f2942 #0b62c4', '#0c1620 #14222f #143049 #e8f2fb #6bb8ff'],
        'sunny' => ['Sunny', '#ffffff #f6f6f4 #ffd02e #1d1b26 #1d1b26', '#17161c #222029 #26242e #f5f3ee #ffd02e'],
        'tangerine' => ['Tangerine', '#ffffff #f8f5f3 #ff8a1f #221509 #221509', '#17120e #231b15 #2c2018 #f7efe8 #ff8a1f'],
        'lagoon' => ['Lagoon', '#ffffff #eef6f5 #073b3f #0b2c2f #4fe0c8', '#081617 #102325 #073b3f #e4f4f3 #4fe0c8'],
        'berry' => ['Berry', '#ffffff #faf3f7 #3d1230 #2b1022 #ff8fb8', '#170c13 #23141e #3d1230 #f8ebf2 #ff8fb8'],
        'signal' => ['Signal', '#edf0f6 #ffffff #edf0f6 #121a2a #1f4fe0', '#0b0e15 #161b26 #0b0e15 #edf1f9 #8aa6ff'],
        'console' => ['Console', '#f5f7f9 #ffffff #f5f7f9 #1f2630 #1a7f37', '#0d1117 #161c24 #0d1117 #dbe4ee #3fb950'],
        'slate' => ['Slate', '#ffffff #f3f5f8 #e6eaf0 #1e293b #334155', '#12161d #1c222c #1c222c #e8ecf2 #cbd5e1'],
        'ink' => ['Ink', '#ffffff #f4f4f4 #ffffff #111111 #111111', '#101010 #1b1b1b #101010 #f3f3f3 #f3f3f3'],
    ];
    /** Name, the CSS font list, and how heavy headings are. */
    public const FONTS = [
        'sans' => ['Clean', '"SunUP Sans", system-ui, sans-serif', 700],
        'display' => ['Bold', '"SunUP Display", system-ui, sans-serif', 750],
        'round' => ['Rounded', '"SunUP Round", system-ui, sans-serif', 800],
        'serif' => ['Classic', '"SunUP Serif", Georgia, serif', 500],
        'code' => ['Code', '"SunUP Code", ui-monospace, Menlo, Consolas, monospace', 700],
        'system' => ['System', 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif', 700],
    ];
    public const SCHEMES = ['' => "Match each visitor's device", 'light' => 'Always light', 'dark' => 'Always dark'];
    /** Smallest, largest and step, in pixels. */
    public const SIZES = ['radius' => [0, 32, 1], 'width' => [680, 1440, 20], 'size' => [14, 20, 1]];
    /** Name, layout, colors, heading font, text font, corners, width, text size, light or dark. */
    private const LOOKS = [
        'sunrise' => ['Sunrise', 'standard', 'sunrise', 'sans', 'sans', 18, 1040, 16, ''],
        'midnight' => ['Midnight', 'banner', 'midnight', 'display', 'sans', 10, 1080, 16, ''],
        'forest' => ['Forest', 'split', 'forest', 'display', 'sans', 28, 820, 16, ''],
        'sky' => ['Sky', 'center', 'sky', 'round', 'round', 22, 860, 17, ''],
        'sunny' => ['Sunny', 'center', 'sunny', 'display', 'sans', 6, 900, 17, ''],
        'signal' => ['Signal', 'panels', 'signal', 'sans', 'sans', 12, 1320, 16, ''],
        'ink' => ['Ink', 'journal', 'ink', 'serif', 'sans', 0, 1080, 16, ''],
        'console' => ['Console', 'compact', 'console', 'code', 'code', 6, 960, 14, 'dark'],
    ];
    /** What looks were called before 0.11, when a theme was a layout with fixed colors. */
    private const OLD_THEMES = ['standard' => 'sunrise', 'split' => 'forest', 'banner' => 'midnight', 'compact' => 'console', 'panels' => 'signal', 'journal' => 'ink'];
    private const DESIGN = ['layout', 'colors', 'heading', 'text', 'radius', 'width', 'size', 'scheme'];
    public const VARIABLES = [
        '--bg' => 'Page background',
        '--card' => 'Background of cards and code',
        '--top' => 'Background of the top area',
        '--on-top' => 'Text in the top area',
        '--ink' => 'Main text',
        '--soft' => 'Secondary text',
        '--line' => 'Borders and dividers',
        '--accent' => 'Buttons',
        '--on-accent' => 'Text on buttons',
        '--font' => 'Text font',
        '--heading-font' => 'Heading font',
        '--heading-weight' => 'How heavy headings are',
        '--radius' => 'Corner rounding',
        '--width' => 'Widest the content gets',
        '--size' => 'Text size',
    ];
    private const MAX_CSS = 20000;
    private const MAX_LOGO = 200 * 1024;

    /** Unsaved values, shown in the manager's live view. */
    private static ?array $draft = null;

    public static function saved(): array
    {
        $look = json_decode(Meta::get('look'), true) ?: [];
        if (!isset($look['layout'])) {
            $look += self::looks()[self::OLD_THEMES[$look['theme'] ?? ''] ?? 'sunrise']['design'];
            if ($old = $look['accent'] ?? '') {
                $look['colors']['light']['accent'] = $look['colors']['dark']['accent'] = $old;
            }
        }
        unset($look['theme'], $look['accent']);
        return $look + [
            'name' => env('SITE_NAME', 'Downloads'), 'description' => '', 'home' => '',
            'footer' => '', 'manage_link' => false, 'visitor_themes' => true, 'css' => '', 'logo' => 0,
        ];
    }

    /** @return array<string, array{name: string, design: array}> the ready-made looks */
    public static function looks(): array
    {
        return array_map(fn (array $l) => ['name' => $l[0], 'design' => array_combine(self::DESIGN, [$l[1], self::palette($l[2]), ...array_slice($l, 3)])], self::LOOKS);
    }

    /** @return array{light: array<string, string>, dark: array<string, string>} */
    public static function palette(string $id): array
    {
        $set = fn (string $colors) => array_combine(array_keys(self::COLORS), explode(' ', $colors));
        return ['light' => $set(self::PALETTES[$id][1]), 'dark' => $set(self::PALETTES[$id][2])];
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
        $look = (self::$draft ?? self::saved()) + ['mode' => '', 'picked' => ''];
        if ($look['visitor_themes'] && !self::$draft) {
            $picked = input($_COOKIE, 'sunup_theme');
            $mode = input($_COOKIE, 'sunup_mode');
            if (isset(self::LOOKS[$picked])) {
                $look = ['picked' => $picked] + self::looks()[$picked]['design'] + $look;
            }
            $look['mode'] = in_array($mode, ['light', 'dark'], true) ? $mode : '';
        }
        return $look;
    }

    /** The color of the download button on other websites. */
    public static function buttonColor(array $project): string
    {
        return $project['accent'] ?: self::saved()['colors']['light']['accent'];
    }

    /** Every variable of a look, with its light and dark color in one value. */
    public static function variables(array $look): array
    {
        ['light' => $light, 'dark' => $dark] = $look['colors'];
        $both = fn (callable $pick) => $pick($light) === $pick($dark) ? $pick($light) : "light-dark({$pick($light)}, {$pick($dark)})";
        return [
            '--bg' => $both(fn (array $c) => $c['bg']),
            '--card' => $both(fn (array $c) => $c['card']),
            '--top' => $both(fn (array $c) => $c['top']),
            // The page's own text color where that's easy to read, or else white or black.
            '--on-top' => $both(fn (array $c) => contrast($c['ink'], $c['top']) >= 6 ? $c['ink'] : on_accent($c['top'])),
            '--ink' => $both(fn (array $c) => $c['ink']),
            '--soft' => 'color-mix(in srgb, var(--ink) 72%, var(--bg))',
            '--line' => 'color-mix(in srgb, var(--ink) 14%, var(--bg))',
            '--accent' => $both(fn (array $c) => $c['accent']),
            '--on-accent' => $both(fn (array $c) => on_accent($c['accent'])),
            '--font' => self::FONTS[$look['text']][1],
            '--heading-font' => self::FONTS[$look['heading']][1],
            '--heading-weight' => (string) self::FONTS[$look['heading']][2],
            '--radius' => $look['radius'] . 'px',
            '--width' => $look['width'] . 'px',
            '--size' => $look['size'] . 'px',
        ];
    }

    public static function css(array $look): string
    {
        $css = 'color-scheme:' . ($look['scheme'] ?: 'light dark') . ';';
        foreach (self::variables($look) as $name => $value) {
            $css .= "$name:$value;";
        }
        return ":root{{$css}}";
    }

    /** A small drawing of a look. */
    public static function thumbnail(array $design): string
    {
        $c = $design['colors'][$design['scheme'] ?: 'light'];
        ['bg' => $bg, 'card' => $card, 'top' => $top, 'ink' => $ink, 'accent' => $accent] = $c;
        $on = contrast($ink, $top) >= 6 ? $ink : on_accent($top);
        $r = min(5, $design['radius'] / 4);
        $b = fn (float $x, float $y, float $w, float $h, string $fill, float $round = 1.2, float $opacity = 1) => "<rect x=\"$x\" y=\"$y\" width=\"$w\" height=\"$h\" rx=\"$round\" fill=\"$fill\" opacity=\"$opacity\"/>";
        $lines = fn (float $x, float $y, float $w, int $n, float $step = 8) => implode('', array_map(fn (int $i) => $b($x, $y + $i * $step, $w * ($i % 2 ? .7 : 1), 2.5, $ink, 1.2, .4), range(0, $n - 1)));
        $edge = fn (float $x, float $y, float $w, float $h) => "<rect x=\"$x\" y=\"$y\" width=\"$w\" height=\"$h\" rx=\"$r\" fill=\"$card\" stroke=\"$ink\" stroke-opacity=\".14\"/>";
        $art = match ($design['layout']) {
            'center' => $b(0, 0, 160, 54, $top, 0) . $b(48, 12, 64, 9, $on, 1.5) . $b(56, 25, 48, 2.5, $on, 1.2, .6) . $b(62, 34, 36, 11, $accent, $r) . $edge(30, 62, 100, 40) . $lines(38, 71, 84, 3),
            'split' => $b(0, 0, 66, 96, $top, 0) . $b(8, 46, 44, 9, $on, 1.5) . $b(8, 59, 34, 2.5, $on, 1.2, .6) . $b(8, 70, 34, 11, $accent, $r) . $b(78, 14, 26, 4, $ink) . $lines(78, 25, 70, 3) . $b(78, 54, 26, 4, $ink) . $lines(78, 65, 70, 3),
            'banner' => $b(0, 0, 160, 52, $top, 0) . $b(16, 12, 56, 10, $on, 1.5) . $b(16, 27, 42, 2.5, $on, 1.2, .6) . $b(16, 34, 34, 10, $accent, $r) . $b(16, 60, 26, 4, $ink) . $lines(16, 70, 128, 3),
            'compact' => $b(0, 0, 160, 27, $top, 0) . $b(14, 11, 34, 6, $on) . $b(114, 8, 32, 11, $accent, $r) . implode('', array_map(fn (int $y) => $b(14, $y, 26, 3, $ink) . $b(50, $y, 60, 3, $ink, 1.2, .4) . $b(132, $y, 14, 3, $ink, 1.2, .4) . $b(14, $y + 7, 132, .8, $ink, 0, .15), [35, 48, 61, 74, 87])),
            'panels' => $b(0, 0, 160, 30, $top, 0) . $b(12, 11, 40, 8, $on) . $b(114, 9, 34, 12, $accent, $r) . $edge(12, 34, 65, 54) . $edge(83, 34, 65, 54) . $b(18, 41, 22, 4, $ink) . $lines(18, 52, 50, 4) . $b(89, 41, 22, 4, $ink) . $lines(89, 52, 50, 4),
            'journal' => $b(0, 0, 160, 44, $top, 0) . $b(14, 11, 76, 11, $on, 0) . $b(14, 28, 32, 9, $accent, $r) . $b(14, 44, 132, .8, $ink, 0) . $b(14, 52, 30, 4, $ink) . $lines(14, 63, 72, 4) . $b(104, 52, 22, 4, $ink) . $lines(104, 63, 42, 4),
            default => $b(14, 9, 132, 43, $top, $r + 1) . $b(24, 16, 52, 9, $on, 1.5) . $b(24, 29, 38, 2.5, $on, 1.2, .6) . $b(24, 36, 34, 10, $accent, $r) . $edge(14, 57, 132, 18) . $lines(24, 63, 100, 2, 6) . $edge(14, 80, 132, 18) . $lines(24, 86, 100, 1),
        };
        return '<svg viewBox="0 0 160 96" aria-hidden="true">' . $b(0, 0, 160, 96, $bg, 0) . $art . '</svg>';
    }

    /** Reads the Look form. The result may still have mistakes in it: see problem(). */
    public static function read(array $form): array
    {
        $old = self::saved();
        $colors = $old['colors'];
        foreach ($colors as $mode => $set) {
            foreach ($set as $key => $color) {
                $colors[$mode][$key] = strtolower(input($form, "{$mode}_$key", $color));
            }
        }
        return [
            'layout' => input($form, 'layout', $old['layout']),
            'colors' => $colors,
            'heading' => input($form, 'heading', $old['heading']),
            'text' => input($form, 'text', $old['text']),
            'radius' => (int) input($form, 'radius', (string) $old['radius']),
            'width' => (int) input($form, 'width', (string) $old['width']),
            'size' => (int) input($form, 'size', (string) $old['size']),
            'scheme' => input($form, 'scheme', $old['scheme']),
            'name' => input($form, 'name'),
            'description' => input($form, 'description'),
            'home' => input($form, 'home'),
            'footer' => input($form, 'footer'),
            'manage_link' => input($form, 'manage_link') === '1',
            'visitor_themes' => input($form, 'visitor_themes') === '1',
            'css' => str_replace("\r\n", "\n", input($form, 'css')),
            'logo' => input($form, 'remove_logo') === '1' ? 0 : $old['logo'],
        ];
    }

    /** What's wrong with these values, for the person fixing it, or null. */
    public static function problem(array $v): ?string
    {
        return match (true) {
            !isset(self::LAYOUTS[$v['layout']]) => 'Pick a layout.',
            !isset(self::FONTS[$v['heading']], self::FONTS[$v['text']]) => 'Pick a font.',
            !isset(self::SCHEMES[$v['scheme']]) => 'Pick light, dark or both.',
            (bool) array_filter(array_merge(...array_map('array_values', array_values($v['colors']))), fn (string $c) => !preg_match('/^#[0-9a-f]{6}$/D', $c)) => 'A color must look like #1f5fbf.',
            (bool) array_filter(self::SIZES, fn (array $limits, string $key) => $v[$key] < $limits[0] || $v[$key] > $limits[1], ARRAY_FILTER_USE_BOTH) => "That size is outside what the sliders allow.",
            $v['name'] === '' => 'Enter a name.',
            mb_strlen($v['name']) > 80 => 'Keep the name under 80 characters.',
            mb_strlen($v['description']) > 300 => 'Keep the description under 300 characters.',
            $v['home'] !== '' && !is_web_address($v['home']) => 'Your website must start with https:// or http://.',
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
        $labels = ['layout' => 'layout', 'colors' => 'colors', 'heading' => 'heading font', 'text' => 'text font', 'radius' => 'corners', 'width' => 'width', 'size' => 'text size', 'scheme' => 'light or dark', 'name' => 'name', 'description' => 'description', 'home' => 'website', 'footer' => 'footer', 'manage_link' => 'Manage link', 'visitor_themes' => 'visitor settings', 'css' => 'custom CSS', 'logo' => 'logo'];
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
        foreach (['theme' => array_keys(self::LOOKS), 'mode' => ['light', 'dark']] as $key => $allowed) {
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
