<?php
declare(strict_types=1);

namespace Italtherm\App;

use PDO;

/** Thin PDO wrapper (MySQL/MariaDB in production; SQLite only for automated tests). */
final class Db
{
    public PDO $pdo;
    public bool $sqlite;

    public function __construct(string $dsn, ?string $user = null, ?string $pass = null)
    {
        $this->sqlite = str_starts_with($dsn, 'sqlite:');
        $this->pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        if (!$this->sqlite) {
            $this->pdo->exec("SET NAMES utf8mb4");
        }
    }

    public static function fromConfig(array $c): self
    {
        $port = isset($c['port']) && $c['port'] ? ';port=' . (int) $c['port'] : '';
        return new self("mysql:host={$c['host']}{$port};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass']);
    }

    /** @return list<array<string,mixed>> */
    public function all(string $sql, array $p = []): array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public function one(string $sql, array $p = []): ?array
    {
        $r = $this->all($sql, $p);
        return $r[0] ?? null;
    }

    public function val(string $sql, array $p = []): mixed
    {
        $r = $this->one($sql, $p);
        return $r ? array_values($r)[0] : null;
    }

    public function run(string $sql, array $p = []): int
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($p);
        return $st->rowCount();
    }

    public function id(): int
    {
        return (int) $this->pdo->lastInsertId();
    }

    public function tx(callable $fn): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $r = $fn($this);
            $this->pdo->commit();
            return $r;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Upsert on a table whose unique/primary key is `$keys`. */
    public function upsert(string $table, array $row, array $keys): void
    {
        $cols = array_keys($row);
        $ph = implode(',', array_fill(0, count($cols), '?'));
        $upd = implode(',', array_map(fn ($c) => $this->sqlite ? "$c=excluded.$c" : "$c=VALUES($c)", array_diff($cols, $keys)));
        $sql = "INSERT INTO $table (" . implode(',', $cols) . ") VALUES ($ph) ";
        $sql .= $this->sqlite
            ? 'ON CONFLICT(' . implode(',', $keys) . ') DO UPDATE SET ' . $upd
            : 'ON DUPLICATE KEY UPDATE ' . $upd;
        $this->run($sql, array_values($row));
    }
}
