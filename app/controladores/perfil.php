<?php
$u = usuario();
if (es_post()) {
    if ($accion === 'datos') {
        $c = mb_strtolower(texto('correo', 150));
        if (!filter_var($c, FILTER_VALIDATE_EMAIL)) { throw new Aviso('Ese correo no es válido.'); }
        if (!password_verify((string) ($_POST['clave_actual'] ?? ''), $u['clave'])) { throw new Aviso('La contraseña actual no es correcta.'); }
        q('UPDATE usuarios SET correo=?, telefono=? WHERE id=?', [$c, texto('telefono', 20, false), yo()]);
        auditar('Perfil actualizado');
        ir('perfil', 'Datos guardados.');
    }
    if ($accion === 'clave') {
        $n = texto('clave_nueva', 72);
        if (!password_verify((string) ($_POST['clave_actual'] ?? ''), $u['clave'])) { throw new Aviso('La contraseña actual no es correcta.'); }
        if (strlen($n) < 8) { throw new Aviso('Usa al menos 8 caracteres.'); }
        q('UPDATE usuarios SET clave=? WHERE id=?', [password_hash($n, PASSWORD_DEFAULT), yo()]);
        iniciar_sesion(fila('SELECT * FROM usuarios WHERE id=?', [yo()]));
        auditar('Contraseña cambiada');
        ir('perfil', 'Contraseña cambiada.');
    }
}
