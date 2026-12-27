<?php
declare(strict_types=1);

/** The small part of Markdown that release notes use. Everything is escaped before any tag is added. */
final class Markdown
{
    public static function render(string $text): string
    {
        $html = '';
        $list = '';
        $para = [];
        $code = null;
        $flush = function () use (&$html, &$list, &$para): void {
            if ($para) {
                $html .= '<p>' . implode('<br>', $para) . '</p>';
                $para = [];
            }
            if ($list !== '') {
                $html .= "</$list>";
                $list = '';
            }
        };
        foreach (explode("\n", str_replace("\r", '', $text)) as $line) {
            if (str_starts_with(trim($line), '```')) {
                if ($code === null) {
                    $flush();
                    $code = '';
                } else {
                    $html .= '<pre><code>' . e($code) . '</code></pre>';
                    $code = null;
                }
            } elseif ($code !== null) {
                $code .= $line . "\n";
            } elseif (trim($line) === '') {
                $flush();
            } elseif (preg_match('/^#{1,6}\s+(.+)$/', $line, $m)) {
                $flush();
                $html .= '<h4>' . self::inline($m[1]) . '</h4>';
            } elseif (preg_match('/^\s*(?:([-*+])|\d+[.)])\s+(.+)$/', $line, $m)) {
                $tag = $m[1] !== '' ? 'ul' : 'ol';
                if ($list !== $tag) {
                    $flush();
                    $html .= "<$tag>";
                    $list = $tag;
                }
                $html .= '<li>' . self::inline($m[2]) . '</li>';
            } else {
                if ($list !== '') {
                    $flush();
                }
                $para[] = self::inline($line);
            }
        }
        $flush();
        return $code === null ? $html : $html . '<pre><code>' . e($code) . '</code></pre>';
    }

    private static function inline(string $text): string
    {
        // Splitting on code spans first keeps their contents literal.
        $out = '';
        foreach (preg_split('/(`[^`]+`)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $part) {
            if (strlen($part) > 2 && $part[0] === '`') {
                $out .= '<code>' . e(substr($part, 1, -1)) . '</code>';
                continue;
            }
            $part = e($part);
            $part = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $part);
            $part = preg_replace('/(?<![\w*])\*([^*\s][^*]*)\*(?![\w*])/', '<em>$1</em>', $part);
            $out .= preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', '<a href="$2" rel="noopener nofollow">$1</a>', $part);
        }
        return $out;
    }
}
