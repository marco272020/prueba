<?php
$t = fila('SELECT * FROM tiendas WHERE alumno_id=?', [yo()]);
if (es_post()) {
    if ($accion === 'solicitar') {
        if ($t && $t['estado'] !== 'rechazada') { throw new Aviso('Ya tienes una tienda.'); }
        $n = texto('nombre', 100);
        $d = texto('descripcion', 500);
        q("INSERT INTO tiendas (alumno_id, nombre, descripcion) VALUES (?,?,?) ON DUPLICATE KEY UPDATE nombre=VALUES(nombre), descripcion=VALUES(descripcion), estado='pendiente', motivo=''", [yo(), $n, $d]);
        auditar('Tienda solicitada', $n);
        ir('mi_tienda', 'Solicitud enviada.');
    }
    if (!$t || $t['estado'] === 'rechazada') { throw new Aviso('Primero necesitas una tienda.'); }
    if ($accion === 'producto') {
        q('INSERT INTO productos (tienda_id, nombre, precio, existencias) VALUES (?,?,?,?)', [$t['id'], texto('nombre', 100), monto('precio', 5000), entero('existencias', 0, 10000)]);
    } elseif ($accion === 'editar') {
        q('UPDATE productos SET precio=?, existencias=?, activo=? WHERE id=? AND tienda_id=?', [monto('precio', 5000), entero('existencias', 0, 10000), isset($_POST['activo']) ? 1 : 0, entero('id', 1), $t['id']]);
    } elseif ($accion === 'pedido') {
        $n = opcion('estado', ['listo', 'entregado', 'cancelado']);
        transaccion(function () use ($t, $n) {
            $p = fila('SELECT * FROM pedidos WHERE id=? AND tienda_id=? FOR UPDATE', [entero('id', 1), $t['id']]) ?? throw new Aviso('No existe ese pedido.');
            $previo = ['listo' => ['pagado'], 'entregado' => ['listo'], 'cancelado' => ['pagado', 'listo']][$n];
            if (!in_array($p['estado'], $previo, true)) { throw new Aviso('Ese pedido no permite ese cambio.'); }
            q('UPDATE pedidos SET estado=? WHERE id=?', [$n, $p['id']]);
            if ($n === 'entregado') { mover_saldo(yo(), (string) $p['total'], "Venta #{$p['id']}"); }
            if ($n === 'cancelado') {
                mover_saldo((int) $p['alumno_id'], (string) $p['total'], "Devolución #{$p['id']}");
                q('UPDATE productos x JOIN pedido_detalle d ON d.producto_id=x.id SET x.existencias=x.existencias+d.cantidad WHERE d.pedido_id=?', [$p['id']]);
            }
            correo_a((int) $p['alumno_id'], "Pedido #{$p['id']}: $n", 'Tu pedido cambió de estado.');
            auditar("Pedido $n", "#{$p['id']}");
        });
    }
    ir('mi_tienda', 'Guardado.');
}
$productos = filas('SELECT * FROM productos WHERE tienda_id=?', [$t['id'] ?? 0]);
$pedidos = filas('SELECT p.*, u.nombre, (SELECT GROUP_CONCAT(CONCAT(d.cantidad," × ",x.nombre) SEPARATOR ", ") FROM pedido_detalle d JOIN productos x ON x.id=d.producto_id WHERE d.pedido_id=p.id) det FROM pedidos p JOIN usuarios u ON u.id=p.alumno_id WHERE p.tienda_id=? ORDER BY p.id DESC', [$t['id'] ?? 0]);
