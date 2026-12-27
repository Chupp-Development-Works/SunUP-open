<?php
declare(strict_types=1);

/** Small values the server remembers by itself, as opposed to settings the owner writes. */
final class Meta
{
    public static function get(string $key): string
    {
        return (string) (Db::value('SELECT value FROM meta WHERE key = ?', [$key]) ?: '');
    }

    public static function set(string $key, string $value): void
    {
        Db::run('INSERT INTO meta (key, value) VALUES (?, ?) ON CONFLICT (key) DO UPDATE SET value = excluded.value', [$key, $value]);
    }

    public static function delete(string $key): void
    {
        Db::run('DELETE FROM meta WHERE key = ?', [$key]);
    }
}
