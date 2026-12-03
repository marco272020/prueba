<?php
$paginas = fn(string $rol) => array_filter(rutas(), fn($r) => !empty($r['menu']) && empty($r['comun']) && in_array($rol, $r['roles'], true));
if (es_post()) {
    if ($accion === 'alta') {
        $c = mb_strtolower(texto('correo', 150));
        if (!filter_var($c, FILTER_VALIDATE_EMAIL)) { throw new Aviso('Ese correo no es válido.'); }
        $n = texto('nombre', 120);
        $rol = opcion('rol', ['vinculacion', 'administracion']);
        transaccion(function () use ($n, $c, $rol) {
            q('INSERT INTO usuarios (nombre, correo, clave, rol) VALUES (?,?,?,?)', [$n, $c, password_hash(bin2hex(random_bytes(20)), PASSWORD_DEFAULT), $rol]);
            enviar_enlace_clave(['id' => db()->lastInsertId(), 'nombre' => $n, 'correo' => $c], 4320, 'Tu cuenta universitaria');
            auditar('Alta de administrador', "$n ($rol)");
            alerta('Nueva cuenta administrativa', 'media', "$n ($rol), creada por " . usuario()['nombre'], yo());
        });
        ir('admins', 'Cuenta creada. Se envió un enlace para crear la contraseña.');
    }
    $a = fila("SELECT * FROM usuarios WHERE id=? AND rol IN ('vinculacion','administracion')", [entero('id', 1)]) ?? throw new Aviso('No existe esa cuenta.');
    if ($accion === 'estado') {
        q('UPDATE usuarios SET activo=1-activo WHERE id=?', [$a['id']]);
        auditar($a['activo'] ? 'Baja de administrador' : 'Reactivación de administrador', $a['nombre']);
    } elseif ($accion === 'permisos') {
        $p = array_values(array_intersect(array_keys($paginas($a['rol'])), (array) ($_POST['p'] ?? [])));
        q('UPDATE usuarios SET permisos=? WHERE id=?', [json_encode($p), $a['id']]);
        alerta('Cambio de permisos', 'media', 'Cuenta: ' . $a['nombre'], yo());
        auditar('Cambio de permisos', $a['nombre'] . ': ' . implode(', ', $p));
    }
    ir('admins', 'Cambios guardados.');
}
$administradores = filas("SELECT * FROM usuarios WHERE rol IN ('vinculacion','administracion') ORDER BY nombre");
