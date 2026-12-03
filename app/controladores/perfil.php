<?php
$u = usuario();
if (es_post()) {
    if ($accion === 'datos') {
        $c = mb_strtolower(texto('correo', 150));
        if (!filter_var($c, FILTER_VALIDATE_EMAIL)) { throw new Aviso('Ese correo no es válido.'); }
        confirmar_clave();
        q('UPDATE usuarios SET correo=?, telefono=? WHERE id=?', [$c, cifrar(texto('telefono', 20, false)), yo()]);
        auditar('Perfil actualizado');
        ir('perfil', 'Datos guardados.');
    }
    if ($accion === 'totp_iniciar' && !$u['totp']) {
        confirmar_clave();
        $_SESSION['totp_nuevo'] = b32(random_bytes(20));
        ir('perfil', 'Agrega la clave a tu app y escribe el código.');
    }
    if ($accion === 'totp_confirmar' && !$u['totp'] && !empty($_SESSION['totp_nuevo'])) {
        $paso = revisar_totp($_SESSION['totp_nuevo'], texto('codigo', 6)) ?? throw new Aviso('El código no es correcto.');
        q('UPDATE usuarios SET totp=?, totp_paso=?, sesion_v=sesion_v+1 WHERE id=?', [cifrar($_SESSION['totp_nuevo']), $paso, yo()]);
        iniciar_sesion(fila('SELECT * FROM usuarios WHERE id=?', [yo()]));
        auditar('Verificación en dos pasos activada');
        ir('perfil', 'Verificación en dos pasos activada.');
    }
    if ($accion === 'totp_quitar' && $u['totp']) {
        confirmar_clave();
        $paso = revisar_totp(descifrar($u['totp']), texto('codigo', 6), (int) $u['totp_paso']) ?? throw new Aviso('El código no es correcto.');
        q('UPDATE usuarios SET totp=NULL, totp_paso=0 WHERE id=?', [yo()]);
        auditar('Verificación en dos pasos retirada');
        if (in_array($u['rol'], ROLES_ADMIN, true)) { alerta('Se retiró la verificación en dos pasos', 'alta', $u['nombre'], yo()); }
        ir('perfil', 'Verificación retirada.');
    }
    if ($accion === 'clave') {
        $n = texto('clave_nueva', 72);
        confirmar_clave();
        clave_fuerte($n);
        q('UPDATE usuarios SET clave=? WHERE id=?', [password_hash($n, PASSWORD_DEFAULT), yo()]);
        iniciar_sesion(fila('SELECT * FROM usuarios WHERE id=?', [yo()]));
        auditar('Contraseña cambiada');
        ir('perfil', 'Contraseña cambiada.');
    }
}
