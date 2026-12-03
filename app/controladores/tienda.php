<?php
$_SESSION['carrito'] ??= [];
$visible = "p.activo=1 AND t.estado='activa' AND t.alumno_id<>?";
if (es_post()) {
    if ($accion === 'agregar') {
        // Responde en JSON porque lo llama app.js sin recargar la página.
        $id = entero('id', 1);
        $ex = valor("SELECT p.existencias FROM productos p JOIN tiendas t ON t.id=p.tienda_id WHERE p.id=? AND $visible", [$id, yo()]);
        $n = ($_SESSION['carrito'][$id] ?? 0) + 1;
        $ok = $ex !== false && $n <= $ex;
        if ($ok) { $_SESSION['carrito'][$id] = $n; }
        while (ob_get_level() > 0) { ob_end_clean(); }
        header('Content-Type: application/json');
        echo json_encode(['ok' => $ok, 'mensaje' => 'Ya no hay más', 'cantidad' => array_sum($_SESSION['carrito'])]);
        exit;
    }
    if ($accion === 'quitar') {
        unset($_SESSION['carrito'][entero('id', 1)]);
        ir('tienda', 'Producto quitado.');
    }
    if ($accion === 'pagar') {
        $rec = dia_valido('recoger', 'Y-m-d\TH:i');
        if ($rec <= date('Y-m-d H:i:s')) { throw new Aviso('La hora de recolección debe ser futura.'); }
        if (!$_SESSION['carrito']) { throw new Aviso('Tu carrito está vacío.'); }
        transaccion(function () use ($rec, $visible) {
            $car = $_SESSION['carrito'];
            ksort($car);   // mismo orden siempre: evita bloqueos entre compras simultáneas
            $grupos = [];
            foreach ($car as $id => $n) {
                $p = fila("SELECT p.*, t.alumno_id vendedor, t.nombre tienda FROM productos p JOIN tiendas t ON t.id=p.tienda_id WHERE p.id=? AND $visible FOR UPDATE", [$id, yo()])
                    ?? throw new Aviso('Un producto de tu carrito ya no está a la venta. Quítalo para seguir.');
                if ($p['existencias'] < $n) { throw new Aviso("Solo quedan {$p['existencias']} de {$p['nombre']}."); }
                $grupos[$p['tienda_id']][] = $p + ['n' => $n];
            }
            foreach ($grupos as $tid => $ps) {
                $total = '0';
                foreach ($ps as $p) { $total = bcadd($total, bcmul((string) $p['precio'], (string) $p['n'], 2), 2); }
                q('INSERT INTO pedidos (alumno_id, tienda_id, total, recoger) VALUES (?,?,?,?)', [yo(), $tid, $total, $rec]);
                $ped = (int) db()->lastInsertId();
                foreach ($ps as $p) {
                    q('INSERT INTO pedido_detalle VALUES (?,?,?,?)', [$ped, $p['id'], $p['n'], $p['precio']]);
                    q('UPDATE productos SET existencias=existencias-? WHERE id=?', [$p['n'], $p['id']]);
                }
                mover_saldo(yo(), '-' . $total, "Pedido #$ped");
                correo_a((int) $ps[0]['vendedor'], "Nuevo pedido #$ped", 'Recoge: ' . fecha($rec, true) . '. Total: ' . dinero($total));
                correo_a(yo(), "Pedido #$ped pagado", $ps[0]['tienda'] . '. Recoge: ' . fecha($rec, true));
                auditar('Pedido pagado', "#$ped $total");
            }
        });
        $_SESSION['carrito'] = [];
        ir('tienda', 'Pedido pagado con saldo de prueba.');
    }
}
$saldo = valor('SELECT saldo FROM carteras WHERE usuario_id=?', [yo()]) ?: 0;
$car = [];
$total = 0;
foreach ($_SESSION['carrito'] as $id => $n) {
    if ($p = fila('SELECT * FROM productos WHERE id=?', [$id])) {
        $total += $p['precio'] * $n;
        $car[] = [e($p['nombre']), $n, dinero($p['precio'] * $n), boton('quitar', 'Quitar', ['id' => $id], 'outline-danger')];
    }
}
$productos = filas("SELECT p.*, t.nombre tienda FROM productos p JOIN tiendas t ON t.id=p.tienda_id WHERE $visible AND p.existencias>0 ORDER BY t.nombre, p.nombre", [yo()]);
$pedidos = filas('SELECT p.*, t.nombre FROM pedidos p JOIN tiendas t ON t.id=p.tienda_id WHERE p.alumno_id=? ORDER BY p.id DESC', [yo()]);
