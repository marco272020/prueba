<?php
$acts = opciones('SELECT a.id, CONCAT(a.titulo, " · ", g.nombre) nombre FROM actividades a JOIN grupos g ON g.id=a.grupo_id WHERE a.docente_id=? ORDER BY a.id DESC', [yo()]);
$a = id_get('a');
if (es_post()) {
    if (!isset($acts[$a])) { throw new Aviso('Elige una actividad tuya.'); }
    $al = entero('alumno', 1);
    $nota = is_string($_POST['nota'] ?? null) ? trim($_POST['nota']) : '';
    if (!preg_match('/^(10(\.0)?|\d(\.\d)?)$/', $nota)) { throw new Aviso('La calificación va de 0 a 10, con un decimal.'); }
    if (!valor('SELECT 1 FROM usuarios u JOIN actividades x ON x.grupo_id=u.grupo_id WHERE u.id=? AND x.id=? AND u.rol="alumno"', [$al, $a])) { throw new Aviso('Ese alumno no es del grupo.'); }
    $com = texto('comentario', 300, false);
    transaccion(function () use ($a, $al, $nota, $com, $acts) {
        q('INSERT INTO calificaciones (actividad_id, alumno_id, nota, comentario) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE nota=VALUES(nota), comentario=VALUES(comentario)', [$a, $al, $nota, $com]);
        correo_a($al, 'Calificación: ' . $acts[$a], "Tu calificación es $nota.\n$com");
        auditar('Calificación guardada', "{$acts[$a]}, alumno $al: $nota");
    });
    ir('calificaciones', 'Calificación guardada.', ['a' => $a]);
}
$alumnos = filas('SELECT u.id, u.nombre, c.nota, c.comentario, e.id entrega FROM actividades x JOIN usuarios u ON u.grupo_id=x.grupo_id AND u.rol="alumno" AND u.activo=1 LEFT JOIN calificaciones c ON c.actividad_id=x.id AND c.alumno_id=u.id LEFT JOIN entregas e ON e.actividad_id=x.id AND e.alumno_id=u.id WHERE x.id=? ORDER BY u.nombre', [$a]);
