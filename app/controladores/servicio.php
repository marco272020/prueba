<?php
$est = ['sin_iniciar' => 'Sin iniciar', 'documentos' => 'Documentos', 'en_revision' => 'En revisión', 'aprobado' => 'Aprobado', 'titulado' => 'Titulado'];
if (es_post()) {
    if ($accion === 'meta') {
        $al = entero('alumno', 1);
        q('UPDATE servicio_social SET meta=?, titulacion=? WHERE alumno_id=?', [entero('meta', 1, 2000), opcion('titulacion', array_keys($est)), $al]);
        auditar('Servicio/titulación actualizado', "alumno $al");
    } else {
        $r = fila("SELECT * FROM reportes_servicio WHERE id=? AND estado='pendiente'", [entero('id', 1)]) ?? throw new Aviso('Ese reporte ya fue revisado.');
        $n = opcion('estado', ['validado', 'rechazado']);
        q('UPDATE reportes_servicio SET estado=? WHERE id=?', [$n, $r['id']]);
        correo_a((int) $r['alumno_id'], "Reporte de servicio $n", "Tu reporte de {$r['mes']} fue $n.");
        auditar("Reporte $n", "reporte {$r['id']}");
    }
    ir('servicio', 'Cambio guardado.');
}
$reportes = filas("SELECT r.*, u.nombre FROM reportes_servicio r JOIN usuarios u ON u.id=r.alumno_id WHERE r.estado='pendiente'");
$avances = filas("SELECT s.*, u.nombre, (SELECT COALESCE(SUM(horas),0) FROM reportes_servicio r WHERE r.alumno_id=s.alumno_id AND r.estado='validado') h FROM servicio_social s JOIN usuarios u ON u.id=s.alumno_id WHERE u.activo=1 ORDER BY u.nombre");
