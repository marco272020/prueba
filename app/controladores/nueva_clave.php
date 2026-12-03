<?php
$t = is_string($_GET['t'] ?? null) ? $_GET['t'] : '';
$tk = fila('SELECT * FROM tokens WHERE hash=? AND usado=0 AND expira>?', [hash('sha256', $t), date('Y-m-d H:i:s')]);
if (!$tk) { ir('login', 'El enlace ya no sirve. Pide uno nuevo.'); }
if (es_post()) {
    $c = texto('clave', 72);
    clave_fuerte($c);
    transaccion(function () use ($tk, $c) {
        q('UPDATE usuarios SET clave=?, sesion_v=sesion_v+1 WHERE id=?', [password_hash($c, PASSWORD_DEFAULT), $tk['usuario_id']]);
        q('UPDATE tokens SET usado=1 WHERE usuario_id=?', [$tk['usuario_id']]);
    });
    ir('login', 'Contraseña guardada. Ya puedes entrar.');
}
