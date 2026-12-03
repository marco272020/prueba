<?php
if (es_post()) {
    $correo = mb_strtolower(texto('correo', 150));
    $clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';
    $ip = ip();
    $desde = date('Y-m-d H:i:s', time() - 900);
    $u = fila('SELECT * FROM usuarios WHERE correo=? AND activo=1', [$correo]);
    $emergencia = $u && $u['rol'] === 'emergencia';
    // La cuenta de emergencia se limita por equipo: un atacante lejano no puede dejarla sin acceso.
    if (valor('SELECT COUNT(*) FROM intentos_login WHERE fecha>? AND correo=? AND ip=?', [$desde, $correo, $ip]) >= 5
        || (!$emergencia && valor('SELECT COUNT(*) FROM intentos_login WHERE fecha>? AND correo=?', [$desde, $correo]) >= 15)
        || valor('SELECT COUNT(*) FROM intentos_login WHERE fecha>? AND ip=?', [$desde, $ip]) >= 30) {
        alerta('Muchos intentos de entrar', 'alta', "Se intentó adivinar la contraseña de: $correo", $u['id'] ?? null);
        throw new Aviso('Demasiados intentos. Espera 15 minutos.');
    }
    // Se compara aunque el usuario no exista, para no revelar qué correos están registrados.
    $ok = password_verify($clave, $u['clave'] ?? '$2y$10$abcdefghijklmnopqrstuuJ7Wn1zW8cP0mZ7sJ2m1p6Qk5yX0b3aG');
    if (!$u || !$ok) {
        q('INSERT INTO intentos_login (correo, ip) VALUES (?,?)', [$correo, $ip]);
        throw new Aviso('Correo o contraseña incorrectos.');
    }
    if ($u['bloqueado'] || ($u['suspendido_hasta'] && $u['suspendido_hasta'] > date('Y-m-d H:i:s'))) {
        alerta('Una cuenta bloqueada intentó entrar', 'media', $u['nombre'], (int) $u['id']);
        throw new Aviso('Tu cuenta está bloqueada por seguridad. Comunícate con Coordinación.');
    }
    if (modo() === 'total' && !$emergencia) { throw new Aviso('La plataforma está cerrada temporalmente por seguridad.'); }
    if ($u['totp']) {
        session_regenerate_id(true);
        $_SESSION['pre'] = ['uid' => (int) $u['id'], 'hasta' => time() + 300];
        ir('verificar');
    }
    q('DELETE FROM intentos_login WHERE correo=?', [$correo]);
    iniciar_sesion($u);
    revisar_equipo($u);
    header('Location: index.php');
    exit;
}
