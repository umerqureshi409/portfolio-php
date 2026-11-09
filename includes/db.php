<?php
/**
 * PDO connection and thin query helpers.
 * Every query in the application goes through these helpers with bound parameters:
 * no SQL string is ever built from request data.
 */
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $c = cfg('db');
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $c['host'], $c['port'], $c['name'], $c['charset']);

    try {
        $pdo = new PDO($dsn, (string) $c['user'], (string) $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // real server-side prepared statements
        ]);
    } catch (PDOException $e) {
        error_log('[portfolio] DB connection failed: ' . $e->getMessage());
        fatal_page(
            503,
            'The database is not reachable',
            'Start MySQL in XAMPP, then import database/portfolio.sql (see docs/SETUP.md). Check includes/config.local.php if you changed the credentials.',
            $e->getMessage()
        );
    }

    // Keep TIMESTAMP columns and PHP dates in the same zone.
    $offset = (new DateTimeImmutable('now', new DateTimeZone((string) cfg('app.timezone'))))->format('P');
    $pdo->exec("SET time_zone = '" . $offset . "'");
    return $pdo;
}

/** @return list<array<string,mixed>> */
function fetch_all(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/** @return array<string,mixed>|null */
function fetch_one(string $sql, array $params = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch();
    return $row === false ? null : $row;
}

function fetch_value(string $sql, array $params = []): mixed
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $v = $st->fetchColumn();
    return $v === false ? null : $v;
}

/** Run INSERT/UPDATE/DELETE and return the affected row count. */
function run(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

function last_id(): int
{
    return (int) db()->lastInsertId();
}
