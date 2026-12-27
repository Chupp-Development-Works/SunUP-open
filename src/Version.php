<?php
declare(strict_types=1);

/**
 * Semantic version ordering. PHP's version_compare() is not used because it ranks unknown
 * pre-release names oddly: anything starting with "p" ("1.0.0-preview") sorts above 1.0.0.
 */
final class Version
{
    private const PATTERN = '\d{1,18}(?:\.\d{1,18}){0,3}(?:-[0-9A-Za-z-]+(?:\.[0-9A-Za-z-]+)*)?(?:\+[0-9A-Za-z.-]+)?';

    public static function normalize(string $raw): ?string
    {
        return strlen($raw) <= 80 && preg_match('/^v?(' . self::PATTERN . ')$/D', trim($raw), $m) ? $m[1] : null;
    }

    /** Accepts tags such as "v1.2.0" and "kiosk-v1.2.0". */
    public static function fromTag(string $tag): ?string
    {
        return self::normalize($tag)
            ?? (preg_match('/^[A-Za-z][A-Za-z0-9_.-]*?[-_\/@]v?(\d+\.\d.*)$/D', $tag, $m) ? self::normalize($m[1]) : null);
    }

    public static function isPrerelease(string $version): bool
    {
        return str_contains(explode('+', $version)[0], '-');
    }

    public static function compare(string $a, string $b): int
    {
        [$coreA, $preA] = self::split($a);
        [$coreB, $preB] = self::split($b);
        for ($i = 0; $i < 4; $i++) {
            if ($c = (int) ($coreA[$i] ?? 0) <=> (int) ($coreB[$i] ?? 0)) {
                return $c;
            }
        }
        if (!$preA || !$preB) {
            return count($preB) === 0 ? (count($preA) === 0 ? 0 : -1) : 1;
        }
        foreach ($preA as $i => $x) {
            if (!isset($preB[$i])) {
                return 1;
            }
            $y = $preB[$i];
            $numX = ctype_digit($x);
            $numY = ctype_digit($y);
            $c = $numX && $numY
                ? (strlen(ltrim($x, '0')) <=> strlen(ltrim($y, '0'))) ?: strcmp(ltrim($x, '0'), ltrim($y, '0')) <=> 0
                : ($numX !== $numY ? ($numX ? -1 : 1) : strcmp($x, $y) <=> 0);
            if ($c) {
                return $c;
            }
        }
        return count($preA) <=> count($preB);
    }

    private static function split(string $version): array
    {
        $parts = explode('-', explode('+', $version)[0], 2);
        return [explode('.', $parts[0]), isset($parts[1]) ? explode('.', $parts[1]) : []];
    }
}
