<?php
$s = fila('SELECT * FROM servicio_social WHERE alumno_id=?', [yo()]) ?? throw new Aviso('Vinculación aún no te asigna servicio social.');
if (es_post()) {
    if ($accion === 'titulacion') {
        if (!in_array($s['titulacion'], ['sin_iniciar', 'documentos'], true)) { throw new Aviso('Tus documentos ya están en revisión.'); }
        if (valor("SELECT COUNT(*) FROM documentos WHERE tipo='titulacion' AND ref_id=?", [yo()]) >= 20) { throw new Aviso('Ya subiste 20 documentos. Quita alguno primero.'); }
        $fs = recibir_archivos('archivos', true);
        transaccion(fn() => adjuntar('titulacion', yo(), $fs));
        ir('mi_servicio', 'Documento enviado a Vinculación.');
    }
    $mes = texto('mes', 7);
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes) || $mes > date('Y-m')) { throw new Aviso('Mes no válido.'); }
    if (valor("SELECT 1 FROM reportes_servicio WHERE alumno_id=? AND mes=? AND estado<>'rechazado'", [yo(), $mes])) { throw new Aviso('Ya enviaste ese mes.'); }
    $fs = recibir_archivos('archivos');
    transaccion(function () use ($mes, $fs) {
        q('INSERT INTO reportes_servicio (alumno_id, mes, horas, descripcion) VALUES (?,?,?,?)', [yo(), $mes, entero('horas', 1, 200), texto('descripcion', 500)]);
        $id = (int) db()->lastInsertId();
        auditar('Reporte de servicio enviado', $mes);
        adjuntar('servicio', $id, $fs);
    });
    ir('mi_servicio', 'Reporte enviado.');
}
$h = (int) valor("SELECT COALESCE(SUM(horas),0) FROM reportes_servicio WHERE alumno_id=? AND estado='validado'", [yo()]);
$reportes = filas('SELECT * FROM reportes_servicio WHERE alumno_id=? ORDER BY mes DESC', [yo()]);
