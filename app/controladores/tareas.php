<?php
$est = ['idea' => 'Idea', 'en_proceso' => 'En proceso', 'terminado' => 'Terminado'];
if (es_post()) {
    if ($accion === 'proyecto') {
        q('INSERT INTO proyectos (alumno_id, titulo, descripcion) VALUES (?,?,?)', [yo(), texto('titulo', 150), texto('descripcion', 3000)]);
        auditar('Proyecto creado', texto('titulo', 150));
    } elseif ($accion === 'estado') {
        q('UPDATE proyectos SET estado=? WHERE id=? AND alumno_id=?', [opcion('estado', array_keys($est)), entero('id', 1), yo()]);
    } else {
        $a = fila('SELECT * FROM actividades WHERE id=? AND grupo_id=?', [entero('id', 1), usuario()['grupo_id']]) ?? throw new Aviso('Esa tarea no es de tu grupo.');
        if ($a['limite'] < date('Y-m-d H:i:s')) { throw new Aviso('Ya pasó la fecha límite.'); }
        $f = recibir_archivos('archivo', true)[0];
        $n = guardar_archivo($f, 'entregas');
        $viejo = valor('SELECT archivo FROM entregas WHERE actividad_id=? AND alumno_id=?', [$a['id'], yo()]);
        q('INSERT INTO entregas (actividad_id, alumno_id, archivo, nombre_original, fecha) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE archivo=VALUES(archivo), nombre_original=VALUES(nombre_original), fecha=VALUES(fecha)',
            [$a['id'], yo(), $n, $f['nombre'], date('Y-m-d H:i:s')]);
        if ($viejo && is_file(RAIZ . '/storage/entregas/' . $viejo)) { unlink(RAIZ . '/storage/entregas/' . $viejo); }
        auditar('Tarea entregada', $a['titulo']);
    }
    ir('tareas', 'Guardado.');
}
$actividades = filas('SELECT a.*, m.nombre materia, e.id entrega, e.nombre_original, c.nota, c.comentario FROM actividades a JOIN materias m ON m.id=a.materia_id LEFT JOIN entregas e ON e.actividad_id=a.id AND e.alumno_id=? LEFT JOIN calificaciones c ON c.actividad_id=a.id AND c.alumno_id=? WHERE a.grupo_id=? ORDER BY a.limite DESC', [yo(), yo(), usuario()['grupo_id']]);
$proyectos = filas('SELECT * FROM proyectos WHERE alumno_id=? ORDER BY id DESC', [yo()]);
