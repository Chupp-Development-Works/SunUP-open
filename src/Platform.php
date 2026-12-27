<?php
declare(strict_types=1);

final class Platform
{
    public const OS = ['windows' => 'Windows', 'macos' => 'macOS', 'linux' => 'Linux', 'android' => 'Android', 'any' => 'Any platform'];
    public const ARCH = ['x64' => '64-bit', 'arm64' => 'ARM64', 'x86' => '32-bit', 'armv7' => 'ARMv7', 'universal' => 'Universal', 'any' => 'Any'];

    private const OS_ALIASES = ['win' => 'windows', 'win32' => 'windows', 'mac' => 'macos', 'darwin' => 'macos', 'osx' => 'macos'];
    private const ARCH_ALIASES = ['x86_64' => 'x64', 'amd64' => 'x64', 'aarch64' => 'arm64', 'i686' => 'x86', 'i386' => 'x86', 'ia32' => 'x86', 'armhf' => 'armv7', 'armv7l' => 'armv7'];

    /** Best installer first when a release has several files for one platform. */
    private const PREFERRED = [
        'windows' => ['exe', 'msi', 'zip'],
        'macos' => ['dmg', 'pkg', 'zip'],
        'linux' => ['appimage', 'deb', 'rpm', 'gz', 'zip'],
        'android' => ['apk'],
    ];

    public static function os(string $raw): string
    {
        $raw = strtolower($raw);
        $os = self::OS_ALIASES[$raw] ?? $raw;
        return isset(self::OS[$os]) ? $os : throw new HttpError(422, 'Unknown os. Use one of: ' . implode(', ', array_keys(self::OS)));
    }

    public static function arch(string $raw): string
    {
        $raw = strtolower($raw);
        $arch = self::ARCH_ALIASES[$raw] ?? $raw;
        return isset(self::ARCH[$arch]) ? $arch : throw new HttpError(422, 'Unknown arch. Use one of: ' . implode(', ', array_keys(self::ARCH)));
    }

    /** @return array{0: string, 1: string} */
    public static function guess(string $filename): array
    {
        $n = strtolower($filename);
        $os = match (true) {
            (bool) preg_match('/\.(dmg|pkg)$|darwin|mac(os)?([^a-z]|$)|osx/', $n) => 'macos',
            (bool) preg_match('/\.(exe|msi|msix)$|win(dows|32|64)?([^a-z]|$)/', $n) => 'windows',
            (bool) preg_match('/\.(appimage|deb|rpm|flatpak|snap)$|linux/', $n) => 'linux',
            (bool) preg_match('/\.(apk|aab)$|android/', $n) => 'android',
            default => 'any',
        };
        $arch = match (true) {
            str_contains($n, 'universal') => 'universal',
            (bool) preg_match('/arm64|aarch64/', $n) => 'arm64',
            (bool) preg_match('/armv7|armhf/', $n) => 'armv7',
            (bool) preg_match('/x86_64|amd64|x64|win64/', $n) => 'x64',
            (bool) preg_match('/i[36]86|ia32|x86|win32/', $n) => 'x86',
            default => 'any',
        };
        return [$os, $arch];
    }

    /** Picks the file a client should get, or null when the release has nothing for that platform. */
    public static function bestAsset(array $assets, string $os, string $arch = ''): ?array
    {
        $order = self::PREFERRED[$os] ?? [];
        $best = null;
        $bestScore = PHP_INT_MAX;
        foreach ($assets as $asset) {
            if (!in_array($asset['os'], [$os, 'any'], true)) {
                continue;
            }
            if ($arch !== '' && !in_array($asset['arch'], [$arch, 'universal', 'any'], true)) {
                continue;
            }
            $rank = array_search(strtolower(pathinfo($asset['filename'], PATHINFO_EXTENSION)), $order, true);
            $score = ($asset['os'] === 'any' ? 1000 : 0)
                + ($arch !== '' && $asset['arch'] !== $arch ? 100 : 0)
                + ($rank === false ? 50 : $rank);
            if ($score < $bestScore) {
                [$best, $bestScore] = [$asset, $score];
            }
        }
        return $best;
    }
}
