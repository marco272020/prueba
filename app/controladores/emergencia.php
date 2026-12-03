<?php
// Solo puede detener o reanudar: no muestra ni cambia datos personales.
$nombres = ['normal' => 'Portal abierto', 'lectura' => 'Solo lectura', 'total' => 'Portal cerrado'];
if (es_post()) {
    if ($accion === 'atender') {
        q('UPDATE alertas SET atendida=1 WHERE id=?', [entero('id', 1)]);
        auditar('Alerta atendida', 'id ' . entero('id', 1));
        ir('emergencia', 'Alerta atendida.');
    }
    confirmar_clave();
    if ($accion === 'modo') {
        $m = opcion('modo', array_keys($nombres));
        $mot = texto('motivo', 200);
        transaccion(function () use ($m, $mot, $nombres) {
            q("REPLACE INTO sistema (clave, valor) VALUES ('modo', ?)", [$m]);
            auditar($nombres[$m], $mot);
            alerta($nombres[$m] . ' por emergencia', $m === 'normal' ? 'media' : 'critica', $mot, yo());
        });
        ir('emergencia', $nombres[$m] . '.');
    }
    if ($accion === 'sesiones') {
        q('UPDATE usuarios SET sesion_v=sesion_v+1 WHERE id<>?', [yo()]);
        auditar('Todas las sesiones cerradas');
        ir('emergencia', 'Se cerraron todas las sesiones.');
    }
    $x = fila("SELECT id, nombre, correo, bloqueado FROM usuarios WHERE correo=? AND rol<>'emergencia'", [mb_strtolower(texto('correo', 150))]) ?? throw new Aviso('No existe una cuenta con ese correo.');
    if ($accion === 'bloquear') {
        transaccion(function () use ($x) {
            q('UPDATE usuarios SET bloqueado=1, sesion_v=sesion_v+1 WHERE id=?', [$x['id']]);
            q('UPDATE tokens SET usado=1 WHERE usuario_id=?', [$x['id']]);
            auditar('Cuenta bloqueada', $x['nombre']);
            alerta('Cuenta bloqueada por emergencia', 'alta', $x['nombre'], (int) $x['id']);
        });
        ir('emergencia', 'Cuenta bloqueada.');
    }
    if ($accion === 'desbloquear') {
        q('UPDATE usuarios SET bloqueado=0, suspendido_hasta=NULL WHERE id=?', [$x['id']]);
        auditar('Cuenta desbloqueada', $x['nombre']);
        ir('emergencia', 'Cuenta desbloqueada.');
    }
    throw new Aviso('Acción no válida.');
}
$alertas = filas('SELECT a.*, u.nombre FROM alertas a LEFT JOIN usuarios u ON u.id=a.usuario_id ORDER BY a.atendida, a.id DESC LIMIT 50');
$bloqueadas = filas('SELECT nombre, correo, bloqueado, suspendido_hasta FROM usuarios WHERE bloqueado=1 OR suspendido_hasta>?', [date('Y-m-d H:i:s')]);
