<?php
declare(strict_types=1);

function usuario(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = empty($_SESSION['uid']) ? null : fila('SELECT * FROM usuarios WHERE id=? AND activo=1', [$_SESSION['uid']]);
        // Si la contraseña cambió, las sesiones viejas dejan de servir.
        if ($u && !hash_equals($_SESSION['huella'] ?? '', huella($u['clave']))) { $u = null; }
    }
    return $u;
}
function yo(): int { return (int) usuario()['id']; }
function huella(string $clave): string { return hash('sha256', $clave); }

function iniciar_sesion(array $u): void
{
    session_regenerate_id(true);
    $_SESSION = ['uid' => (int) $u['id'], 'huella' => huella($u['clave']), 'csrf' => bin2hex(random_bytes(32))];
}

function puede(string $pagina): bool
{
    $u = usuario();
    $r = rutas()[$pagina] ?? null;
    if (!$u || !$r || !in_array($u['rol'], $r['roles'], true)) { return false; }
    if (!empty($r['tutor']) && $u['rol'] === 'alumno' && !$u['es_tutor']) { return false; }
    if ($u['permisos'] !== null && empty($r['comun'])) {
        return in_array($pagina, json_decode($u['permisos'], true) ?: [], true);
    }
    return true;
}

function inicio_de(): string
{
    foreach (rutas() as $p => $r) {
        if (!empty($r['menu']) && puede($p)) { return $p; }
    }
    return 'perfil';
}

function csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function revisar_csrf(): void
{
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '-', $t)) {
        throw new Aviso('El formulario caducó. Inténtalo otra vez.');
    }
}
