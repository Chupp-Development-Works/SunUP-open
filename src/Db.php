<?php
declare(strict_types=1);

final class Db
{
    private static ?PDO $pdo = null;

    /** Append only. Each entry runs once; PRAGMA user_version records how far a database has got. */
    private const MIGRATIONS = [
        <<<'SQL'
        CREATE TABLE projects (
            id INTEGER PRIMARY KEY,
            slug TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            tagline TEXT NOT NULL DEFAULT '',
            homepage TEXT NOT NULL DEFAULT '',
            accent TEXT NOT NULL DEFAULT '#2f6f5e',
            public_key TEXT NOT NULL DEFAULT '',
            listed INTEGER NOT NULL DEFAULT 1,
            github_repo TEXT NOT NULL DEFAULT '',
            sync_requested INTEGER NOT NULL DEFAULT 0,
            last_sync_at TEXT,
            last_sync_result TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL
        );
        CREATE TABLE releases (
            id INTEGER PRIMARY KEY,
            project_id INTEGER NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
            version TEXT NOT NULL,
            channel TEXT NOT NULL DEFAULT 'stable',
            notes TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'draft',
            rollout INTEGER NOT NULL DEFAULT 100,
            yank_message TEXT NOT NULL DEFAULT '',
            source TEXT NOT NULL DEFAULT 'manual',
            created_at TEXT NOT NULL,
            published_at TEXT,
            UNIQUE (project_id, version)
        );
        CREATE TABLE assets (
            id INTEGER PRIMARY KEY,
            release_id INTEGER NOT NULL REFERENCES releases(id) ON DELETE CASCADE,
            filename TEXT NOT NULL,
            os TEXT NOT NULL,
            arch TEXT NOT NULL,
            size INTEGER NOT NULL,
            sha256 TEXT NOT NULL,
            sha512 TEXT NOT NULL,
            signature TEXT NOT NULL DEFAULT '',
            sparkle_signature TEXT NOT NULL DEFAULT '',
            tauri_signature TEXT NOT NULL DEFAULT '',
            downloads INTEGER NOT NULL DEFAULT 0,
            UNIQUE (release_id, filename)
        );
        CREATE INDEX assets_sha ON assets(sha256);
        CREATE TABLE buckets (
            id INTEGER PRIMARY KEY,
            name TEXT NOT NULL UNIQUE,
            max_age INTEGER NOT NULL DEFAULT 3600,
            created_at TEXT NOT NULL
        );
        CREATE TABLE bucket_files (
            id INTEGER PRIMARY KEY,
            bucket_id INTEGER NOT NULL REFERENCES buckets(id) ON DELETE CASCADE,
            path TEXT NOT NULL,
            size INTEGER NOT NULL,
            sha256 TEXT NOT NULL,
            mime TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            UNIQUE (bucket_id, path)
        );
        CREATE INDEX bucket_files_sha ON bucket_files(sha256);
        CREATE TABLE uploads (
            id TEXT PRIMARY KEY,
            filename TEXT NOT NULL,
            size INTEGER NOT NULL,
            created_at TEXT NOT NULL
        );
        CREATE TABLE installs (
            project_id INTEGER NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
            install_hash TEXT NOT NULL,
            version TEXT NOT NULL,
            os TEXT NOT NULL,
            arch TEXT NOT NULL,
            channel TEXT NOT NULL,
            first_seen TEXT NOT NULL,
            last_seen TEXT NOT NULL,
            PRIMARY KEY (project_id, install_hash)
        ) WITHOUT ROWID;
        CREATE INDEX installs_seen ON installs(project_id, last_seen);
        CREATE TABLE tokens (
            id INTEGER PRIMARY KEY,
            name TEXT NOT NULL,
            hash TEXT NOT NULL UNIQUE,
            project_id INTEGER REFERENCES projects(id) ON DELETE CASCADE,
            created_at TEXT NOT NULL,
            last_used_at TEXT
        );
        CREATE TABLE login_failures (ip TEXT NOT NULL, at INTEGER NOT NULL);
        SQL,
        <<<'SQL'
        CREATE TABLE activity (id INTEGER PRIMARY KEY, at TEXT NOT NULL, who TEXT NOT NULL, what TEXT NOT NULL);
        CREATE TABLE meta (key TEXT PRIMARY KEY, value TEXT NOT NULL) WITHOUT ROWID;
        SQL,
        // The old default color was never a choice. Empty means "use the site's color".
        <<<'SQL'
        CREATE TABLE download_days (
            project_id INTEGER NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
            day TEXT NOT NULL,
            n INTEGER NOT NULL,
            PRIMARY KEY (project_id, day)
        ) WITHOUT ROWID;
        UPDATE projects SET accent = '' WHERE accent = '#2f6f5e';
        SQL,
        <<<'SQL'
        ALTER TABLE buckets ADD COLUMN private INTEGER NOT NULL DEFAULT 0;
        CREATE TABLE link_keys (
            id INTEGER PRIMARY KEY,
            label TEXT NOT NULL UNIQUE COLLATE NOCASE,
            secret TEXT NOT NULL,
            created_at TEXT NOT NULL,
            last_used_at TEXT
        );
        SQL,
    ];

    public static function pdo(): PDO
    {
        if (self::$pdo) {
            return self::$pdo;
        }
        foreach (['', '/blobs', '/tmp', '/sessions'] as $dir) {
            if (!is_dir(data_dir($dir)) && !@mkdir(data_dir($dir), 0750, true) && !is_dir(data_dir($dir))) {
                throw new RuntimeException('Cannot create ' . data_dir($dir));
            }
        }
        $pdo = new PDO('sqlite:' . data_dir('/sunup.sqlite'), null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA busy_timeout = 10000; PRAGMA journal_mode = WAL; PRAGMA synchronous = NORMAL; PRAGMA foreign_keys = ON;');
        self::$pdo = $pdo;
        self::migrate();
        return $pdo;
    }

    private static function migrate(): void
    {
        $target = count(self::MIGRATIONS);
        if ((int) self::value('PRAGMA user_version') >= $target) {
            return;
        }
        // Re-read inside the write lock: two workers can both see the old version on first boot.
        self::tx(function () use ($target): void {
            for ($v = (int) self::value('PRAGMA user_version'); $v < $target; $v++) {
                self::pdo()->exec(self::MIGRATIONS[$v]);
                self::pdo()->exec('PRAGMA user_version = ' . ($v + 1));
            }
        });
    }

    /** IMMEDIATE takes the write lock up front, so a read-then-write block can't hit SQLITE_BUSY halfway. */
    public static function tx(callable $fn): mixed
    {
        $pdo = self::pdo();
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $result = $fn();
            $pdo->exec('COMMIT');
            return $result;
        } catch (Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        }
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        return self::run($sql, $params)->fetch() ?: null;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        return self::run($sql, $params)->fetchColumn();
    }

    public static function insert(string $table, array $row): int
    {
        $cols = array_keys($row);
        self::run(
            "INSERT INTO $table (" . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')',
            array_values($row)
        );
        return (int) self::pdo()->lastInsertId();
    }
}
