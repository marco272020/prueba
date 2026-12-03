<?php
declare(strict_types=1);

function e(mixed $t): string { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }
function dinero(mixed $n): string { return '$' . number_format((float) $n, 2); }
function fecha(?string $f, bool $hora = false): string { return $f ? date($hora ? 'd/m/Y H:i' : 'd/m/Y', strtotime($f)) : '—'; }
function hora(string $h): string { return substr($h, 0, 5); }
function es_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function url(string $p, array $extra = []): string { return 'index.php?' . http_build_query(['p' => $p] + $extra); }

function ir(string $p, string $mensaje = '', array $extra = []): never
{
    if ($mensaje !== '') { $_SESSION['flash'][] = ['success', $mensaje]; }
    header('Location: ' . url($p, $extra));
    exit;
}

function texto(string $c, int $max = 200, bool $obligatorio = true): string
{
    $v = $_POST[$c] ?? '';
    $v = is_string($v) ? trim($v) : '';
    if ($obligatorio && $v === '') { throw new Aviso("Falta llenar: " . str_replace('_', ' ', $c) . '.'); }
    if (mb_strlen($v) > $max) { throw new Aviso(str_replace('_', ' ', $c) . " es demasiado largo (máximo $max letras)."); }
    return $v;
}
function entero(string $c, int $min = 0, int $max = 1000000): int
{
    $v = filter_var($_POST[$c] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($v === false) { throw new Aviso('Número no válido en: ' . str_replace('_', ' ', $c) . '.'); }
    return $v;
}
function monto(string $c, float $max = 100000): string
{
    $v = is_string($_POST[$c] ?? null) ? trim($_POST[$c]) : '';
    if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $v) || (float) $v <= 0 || (float) $v > $max) {
        throw new Aviso('La cantidad debe ser mayor a 0 y tener como máximo 2 decimales.');
    }
    return $v;
}
function opcion(string $c, array $validas): string
{
    $v = $_POST[$c] ?? '';
    if (!is_string($v) || !in_array($v, $validas, true)) { throw new Aviso('Opción no válida en: ' . $c . '.'); }
    return $v;
}
function dia_valido(string $c, string $formato = 'Y-m-d'): string
{
    $v = is_string($_POST[$c] ?? null) ? $_POST[$c] : '';
    $d = DateTime::createFromFormat('!' . $formato, $v);
    if (!$d || $d->format($formato) !== $v) { throw new Aviso('Fecha no válida en: ' . $c . '.'); }
    return $d->format($formato === 'Y-m-d' ? 'Y-m-d' : 'Y-m-d H:i:s');
}
function id_get(string $c): int { return (int) (is_scalar($_GET[$c] ?? null) ? $_GET[$c] : 0); }
