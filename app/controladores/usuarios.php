<?php
$ed = id_get('id') ? fila("SELECT * FROM usuarios WHERE id=? AND rol IN ('alumno','docente')", [id_get('id')]) : null;
if (es_post()) {
    if ($accion === 'estado') {
        $x = fila("SELECT * FROM usuarios WHERE id=? AND rol IN ('alumno','docente')", [entero('id', 1)]) ?? throw new Aviso('No existe.');
        q('UPDATE usuarios SET activo=1-activo WHERE id=?', [$x['id']]);
        auditar($x['activo'] ? 'Baja de usuario' : 'Reactivación de usuario', $x['nombre']);
        ir('usuarios', 'Cambio guardado.');
    }
    if ($accion === 'tutor') {
        $x = fila("SELECT * FROM usuarios WHERE id=? AND rol='alumno'", [entero('id', 1)]) ?? throw new Aviso('No existe.');
        q('UPDATE usuarios SET es_tutor=1-es_tutor WHERE id=?', [$x['id']]);
        auditar($x['es_tutor'] ? 'Tutor retirado' : 'Tutor autorizado', $x['nombre']);
        ir('usuarios', 'Cambio guardado.');
    }
    $n = texto('nombre', 120);
    $c = mb_strtolower(texto('correo', 150));
    if (!filter_var($c, FILTER_VALIDATE_EMAIL)) { throw new Aviso('Ese correo no es válido.'); }
    $rol = $ed['rol'] ?? opcion('rol', ['alumno', 'docente']);
    $al = $rol === 'alumno';
    $mat = $al ? texto('matricula', 20) : null;
    $gr = $al ? entero('grupo_id', 1) : null;
    $car = $al && !empty($_POST['carrera_id']) ? entero('carrera_id', 1) : null;
    $sem = $al && !empty($_POST['semestre']) ? entero('semestre', 1, 14) : null;
    $cuota = $al ? 0 : entero('cuota', 0, 40);
    transaccion(function () use ($ed, $n, $c, $rol, $mat, $gr, $cuota, $al, $car, $sem) {
        if ($ed) {
            q('UPDATE usuarios SET nombre=?, correo=?, matricula=?, grupo_id=?, cuota_tutorias=? WHERE id=?', [$n, $c, $mat, $gr, $cuota, $ed['id']]);
            q('UPDATE usuarios SET carrera_id=?, semestre=? WHERE id=?', [$car, $sem, $ed['id']]);
            auditar('Edición de usuario', $n);
            return;
        }
        q('INSERT INTO usuarios (nombre, correo, clave, rol, matricula, grupo_id, cuota_tutorias) VALUES (?,?,?,?,?,?,?)',
            [$n, $c, password_hash(bin2hex(random_bytes(20)), PASSWORD_DEFAULT), $rol, $mat, $gr, $cuota]);
        $id = (int) db()->lastInsertId();
        q('UPDATE usuarios SET carrera_id=?, semestre=? WHERE id=?', [$car, $sem, $id]);
        if ($al) {
            q('INSERT INTO servicio_social (alumno_id) VALUES (?)', [$id]);
            q('INSERT INTO carteras (usuario_id) VALUES (?)', [$id]);
        }
        enviar_enlace_clave(['id' => $id, 'nombre' => $n, 'correo' => $c], 4320, 'Tu cuenta universitaria');
        auditar('Alta de usuario', "$n ($rol)");
    });
    ir('usuarios', 'Usuario guardado.');
}
$grupos = opciones('SELECT id, nombre FROM grupos ORDER BY nombre');
$usuarios = filas("SELECT u.*, g.nombre grupo FROM usuarios u LEFT JOIN grupos g ON g.id=u.grupo_id WHERE u.rol IN ('alumno','docente') ORDER BY u.rol DESC, u.nombre");
$carreras = opciones('SELECT id, nombre FROM carreras ORDER BY nombre');
