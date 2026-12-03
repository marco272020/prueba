<?php
// Solo puede dejar tareas en las materias y grupos que tiene asignados.
$asig = [];
foreach (filas('SELECT DISTINCT h.materia_id, h.grupo_id, m.nombre m, g.nombre g FROM horarios h JOIN materias m ON m.id=h.materia_id JOIN grupos g ON g.id=h.grupo_id WHERE h.docente_id=? AND h.periodo_id=?', [yo(), periodo()['id']]) as $x) {
    $asig[$x['materia_id'] . '-' . $x['grupo_id']] = $x['m'] . ' · ' . $x['g'];
}
if (es_post()) {
    [$m, $g] = explode('-', opcion('clase', array_map('strval', array_keys($asig))));
    $t = texto('titulo', 150);
    $d = texto('descripcion', 5000);
    $r = texto('rubrica', 5000, false);
    $tipo = opcion('tipo', ['tarea', 'proyecto', 'parcial']);
    $lim = dia_valido('limite', 'Y-m-d\TH:i');
    if ($lim <= date('Y-m-d H:i:s')) { throw new Aviso('La fecha límite debe ser futura.'); }
    transaccion(function () use ($m, $g, $t, $d, $r, $tipo, $lim) {
        q('INSERT INTO actividades (docente_id, materia_id, grupo_id, tipo, titulo, descripcion, rubrica, limite) VALUES (?,?,?,?,?,?,?,?)', [yo(), $m, $g, $tipo, $t, $d, $r, $lim]);
        q("INSERT INTO cola_correos (para, asunto, cuerpo) SELECT correo, ?, ? FROM usuarios WHERE rol='alumno' AND activo=1 AND grupo_id=?", ["Nueva actividad: $t", "$d\n\nFecha límite: " . fecha($lim, true), $g]);
        auditar('Actividad creada', $t);
    });
    ir('actividades', 'Actividad creada. Se avisará al grupo por correo.');
}
$misActividades = filas('SELECT a.*, g.nombre g FROM actividades a JOIN grupos g ON g.id=a.grupo_id WHERE a.docente_id=? ORDER BY a.id DESC', [yo()]);
$entregas = [];
foreach ($misActividades as $a) {
    $entregas[$a['id']] = filas('SELECT e.*, u.nombre FROM entregas e JOIN usuarios u ON u.id=e.alumno_id WHERE e.actividad_id=?', [$a['id']]);
}
