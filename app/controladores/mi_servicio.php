<?php
$s = fila('SELECT * FROM servicio_social WHERE alumno_id=?', [yo()]) ?? throw new Aviso('Vinculación aún no te asigna servicio social.');
if (es_post()) {
    $mes = texto('mes', 7);
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes) || $mes > date('Y-m')) { throw new Aviso('Mes no válido.'); }
    if (valor("SELECT 1 FROM reportes_servicio WHERE alumno_id=? AND mes=? AND estado<>'rechazado'", [yo(), $mes])) { throw new Aviso('Ya enviaste ese mes.'); }
    q('INSERT INTO reportes_servicio (alumno_id, mes, horas, descripcion) VALUES (?,?,?,?)', [yo(), $mes, entero('horas', 1, 200), texto('descripcion', 500)]);
    auditar('Reporte de servicio enviado', $mes);
    ir('mi_servicio', 'Reporte enviado.');
}
$h = (int) valor("SELECT COALESCE(SUM(horas),0) FROM reportes_servicio WHERE alumno_id=? AND estado='validado'", [yo()]);
$reportes = filas('SELECT * FROM reportes_servicio WHERE alumno_id=? ORDER BY mes DESC', [yo()]);
