<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            cfg('DB_HOST', '127.0.0.1'), cfg('DB_PORT', '3306'), cfg('DB_NAME', 'plataforma_escolar'));
        $pdo = new PDO($dsn, cfg('DB_USER', 'root'), cfg('DB_PASS'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    }
    return $pdo;
}

function q(string $sql, array $p = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st;
}
function filas(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function fila(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function valor(string $sql, array $p = []): mixed { return q($sql, $p)->fetchColumn(); }

/** Todo o nada: si algo falla, se deshacen todos los cambios. */
function transaccion(callable $f): mixed
{
    db()->beginTransaction();
    try {
        $r = $f();
        db()->commit();
        return $r;
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}
