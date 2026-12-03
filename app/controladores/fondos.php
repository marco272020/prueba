<?php
if (es_post()) {
    if ($accion === 'recarga') {
        $al = fila("SELECT * FROM usuarios WHERE rol='alumno' AND activo=1 AND matricula=?", [texto('matricula', 20)]) ?? throw new Aviso('No existe esa matrícula.');
        $m = monto('monto', 5000);
        transaccion(function () use ($al, $m) {
            mover_saldo((int) $al['id'], $m, 'Recarga de saldo de prueba');
            auditar('Recarga de saldo', "{$al['nombre']}: $m");
            if ((float) $m >= 2000) { alerta('Recarga de saldo grande', 'media', "{$al['nombre']}: $m, por " . usuario()['nombre'], yo()); }
        });
        ir('fondos', 'Saldo agregado a ' . $al['nombre'] . '.');
    }
    $t = opcion('tipo', ['ingreso', 'egreso', 'presupuesto']);
    $c = texto('concepto', 200);
    $m = monto('monto');
    q('INSERT INTO fondos (tipo, concepto, monto, fecha) VALUES (?,?,?,?)', [$t, $c, $m, dia_valido('fecha')]);
    auditar("Fondo: $t", "$c $m");
    ir('fondos', 'Registro guardado.');
}
$s = array_column(filas('SELECT tipo, SUM(monto) t FROM fondos GROUP BY tipo'), 't', 'tipo');
$registros = filas('SELECT * FROM fondos ORDER BY fecha DESC, id DESC LIMIT 100');
