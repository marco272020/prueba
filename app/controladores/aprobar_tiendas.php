<?php
if (es_post()) {
    $t = fila('SELECT * FROM tiendas WHERE id=?', [entero('id', 1)]) ?? throw new Aviso('No existe.');
    $n = opcion('estado', ['activa', 'rechazada']);
    $mot = $n === 'rechazada' ? texto('motivo', 300) : '';
    transaccion(function () use ($t, $n, $mot) {
        q('UPDATE tiendas SET estado=?, motivo=? WHERE id=?', [$n, $mot, $t['id']]);
        correo_a((int) $t['alumno_id'], $n === 'activa' ? 'Tu tienda fue aprobada' : 'Tu tienda fue rechazada', $t['nombre'] . ($mot ? "\nMotivo: $mot" : ''));
        auditar("Tienda $n", $t['nombre']);
    });
    ir('aprobar_tiendas', 'Decisión guardada.');
}
$tiendas = filas("SELECT t.*, u.nombre alumno FROM tiendas t JOIN usuarios u ON u.id=t.alumno_id ORDER BY t.estado='pendiente' DESC, t.id DESC");
