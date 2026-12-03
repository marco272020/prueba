<?php
$pre = $_SESSION['pre'] ?? null;
$u = $pre && $pre['hasta'] > time() ? fila('SELECT * FROM usuarios WHERE id=? AND activo=1 AND bloqueado=0', [$pre['uid']]) : null;
if (!$u) { unset($_SESSION['pre']); ir('login', 'Vuelve a entrar.'); }
if (es_post()) {
    $desde = date('Y-m-d H:i:s', time() - 900);
    if (valor('SELECT COUNT(*) FROM intentos_login WHERE fecha>? AND correo=? AND ip=?', [$desde, $u['correo'], ip()]) >= 5) {
        unset($_SESSION['pre']);
        alerta('Códigos de verificación equivocados', 'critica', "Alguien conoce la contraseña de {$u['nombre']} pero no su código.", (int) $u['id']);
        ir('login', 'Demasiados intentos. Espera 15 minutos.');
    }
    $paso = revisar_totp(descifrar($u['totp']), texto('codigo', 6), (int) $u['totp_paso']);
    // El cambio condicionado evita que el mismo código se use dos veces a la vez.
    if (!$paso || !q('UPDATE usuarios SET totp_paso=? WHERE id=? AND totp_paso<?', [$paso, $u['id'], $paso])->rowCount()) {
        q('INSERT INTO intentos_login (correo, ip) VALUES (?,?)', [$u['correo'], ip()]);
        throw new Aviso('El código no es correcto.');
    }
    if (modo() === 'total' && $u['rol'] !== 'emergencia') { ir('login', 'La plataforma está cerrada temporalmente.'); }
    q('DELETE FROM intentos_login WHERE correo=?', [$u['correo']]);
    iniciar_sesion($u);
    revisar_equipo($u);
    header('Location: index.php');
    exit;
}
