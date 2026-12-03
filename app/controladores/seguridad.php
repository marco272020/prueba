<?php
if (es_post()) {
    if ($accion === 'atender') {
        q('UPDATE alertas SET atendida=1 WHERE id=?', [entero('id', 1)]);
        auditar('Alerta atendida', 'id ' . entero('id', 1));
    } elseif ($accion === 'quitar2fa') {
        confirmar_clave();
        $x = fila('SELECT * FROM usuarios WHERE id=? AND totp IS NOT NULL AND id<>? AND rol<>"emergencia"', [entero('id', 1), yo()]) ?? throw new Aviso('No se puede.');
        q('UPDATE usuarios SET totp=NULL, totp_paso=0, sesion_v=sesion_v+1 WHERE id=?', [$x['id']]);
        auditar('Verificación en dos pasos retirada', $x['nombre']);
        alerta('Se retiró la verificación en dos pasos', 'alta', "De {$x['nombre']}, por " . usuario()['nombre'], (int) $x['id']);
    }
    ir('seguridad', 'Guardado.');
}
$alertas = filas('SELECT a.*, u.nombre FROM alertas a LEFT JOIN usuarios u ON u.id=a.usuario_id ORDER BY a.atendida, a.id DESC LIMIT 100');
$alterados = auditoria_alterada();
$faltan = faltan_registros();
$sin2fa = filas("SELECT nombre, rol FROM usuarios WHERE rol IN ('coordinador','vinculacion','administracion','emergencia') AND activo=1 AND totp IS NULL");
$con2fa = filas("SELECT id, nombre FROM usuarios WHERE totp IS NOT NULL AND id<>? AND rol<>'emergencia'", [yo()]);
