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
        $f = $_FILES['archivo'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) { throw new Aviso('No se recibió el archivo.'); }
        if ($f['size'] > 10 * 1024 * 1024) { throw new Aviso('El archivo pesa más de 10 MB.'); }
        $tipos = ['pdf' => ['application/pdf'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'zip' => ['application/zip'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream']];
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset($tipos[$ext]) || !in_array($mime, $tipos[$ext], true)) { throw new Aviso('Solo se aceptan PDF, Word (docx), JPG, PNG o ZIP.'); }
        $n = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], RAIZ . '/storage/entregas/' . $n)) { throw new Aviso('No se pudo guardar el archivo.'); }
        $viejo = valor('SELECT archivo FROM entregas WHERE actividad_id=? AND alumno_id=?', [$a['id'], yo()]);
        q('INSERT INTO entregas (actividad_id, alumno_id, archivo, nombre_original, fecha) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE archivo=VALUES(archivo), nombre_original=VALUES(nombre_original), fecha=VALUES(fecha)',
            [$a['id'], yo(), $n, mb_substr($f['name'], 0, 200), date('Y-m-d H:i:s')]);
        if ($viejo && is_file(RAIZ . '/storage/entregas/' . $viejo)) { unlink(RAIZ . '/storage/entregas/' . $viejo); }
        auditar('Tarea entregada', $a['titulo']);
    }
    ir('tareas', 'Guardado.');
}
$actividades = filas('SELECT a.*, m.nombre materia, e.id entrega, e.nombre_original, c.nota, c.comentario FROM actividades a JOIN materias m ON m.id=a.materia_id LEFT JOIN entregas e ON e.actividad_id=a.id AND e.alumno_id=? LEFT JOIN calificaciones c ON c.actividad_id=a.id AND c.alumno_id=? WHERE a.grupo_id=? ORDER BY a.limite DESC', [yo(), yo(), usuario()['grupo_id']]);
$proyectos = filas('SELECT * FROM proyectos WHERE alumno_id=? ORDER BY id DESC', [yo()]);
