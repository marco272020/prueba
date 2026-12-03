<?php
if (es_post()) {
    $u = fila('SELECT * FROM usuarios WHERE correo=? AND activo=1', [mb_strtolower(texto('correo', 150))]);
    // Máximo un enlace vigente por hora, para que nadie llene el buzón de otro.
    if ($u && !valor('SELECT COUNT(*) FROM tokens WHERE usuario_id=? AND usado=0 AND expira>? AND expira<=?',
        [$u['id'], date('Y-m-d H:i:s'), date('Y-m-d H:i:s', time() + 3600)])) {
        enviar_enlace_clave($u, 60, 'Recupera tu contraseña');
    }
    ir('login', 'Si el correo está registrado, recibirás un enlace.');
}
