<?php
declare(strict_types=1);

/** What was changed, when, and by whom: a Cloudflare email address, "Manager" for the password, an API token by name, or the GitHub mirror. */
final class Activity
{
    public static string $who = 'Manager';

    public static function add(string $what): void
    {
        Db::insert('activity', ['at' => now(), 'who' => self::$who, 'what' => mb_substr($what, 0, 300)]);
    }

    public static function latest(): array
    {
        return Db::all('SELECT * FROM activity ORDER BY id DESC LIMIT 50');
    }

    public static function prune(): void
    {
        Db::run('DELETE FROM activity WHERE id <= (SELECT MAX(id) FROM activity) - 500');
    }
}
