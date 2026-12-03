<?php
declare(strict_types=1);

function auditar(string $accion, string $detalle = ''): void
{
    $a = ['usuario_id' => usuario()['id'] ?? null, 'accion' => $accion, 'detalle' => mb_substr($detalle, 0, 500), 'fecha' => date('Y-m-d H:i:s')];
    $guardar = function () use ($a): void {
        q('INSERT INTO auditoria (usuario_id, accion, detalle, fecha) VALUES (?,?,?,?)', array_values($a));
        $a['id'] = (int) db()->lastInsertId();
        q('UPDATE auditoria SET firma=? WHERE id=?', [firmar_auditoria($a), $a['id']]);
        sumar_auditoria();
    };
    db()->inTransaction() ? $guardar() : transaccion($guardar);
    if ($a['usuario_id'] && contar_evento('accion', 'u' . $a['usuario_id'], 5) >= (int) cfg('ALERTA_ACCIONES', '60')) {
        alerta('Demasiados cambios en poco tiempo', 'alta', usuario()['nombre'] . ' hizo muchos cambios en 5 minutos.', (int) $a['usuario_id']);
    }
}

function correo(string $para, string $asunto, string $cuerpo): void
{
    q('INSERT INTO cola_correos (para, asunto, cuerpo) VALUES (?,?,?)', [$para, mb_substr($asunto, 0, 200), $cuerpo]);
}
function correo_a(int $uid, string $asunto, string $cuerpo): void
{
    $c = valor('SELECT correo FROM usuarios WHERE id=? AND activo=1', [$uid]);
    if ($c) { correo($c, $asunto, $cuerpo); }
}

function enviar_enlace_clave(array $u, int $minutos, string $asunto): void
{
    $t = bin2hex(random_bytes(32));
    q('INSERT INTO tokens (usuario_id, hash, expira) VALUES (?,?,?)',
        [$u['id'], hash('sha256', $t), date('Y-m-d H:i:s', time() + $minutos * 60)]);
    $enlace = rtrim(cfg('APP_URL', 'http://localhost:8000'), '/') . '/index.php?p=nueva_clave&t=' . $t;
    correo($u['correo'], $asunto, "Hola {$u['nombre']}:\n\nCrea tu contraseña aquí:\n$enlace\n\nEl enlace sirve una sola vez.");
}

/** Suma o resta saldo. Llamar siempre dentro de transaccion(). */
function mover_saldo(int $uid, string $monto, string $concepto): void
{
    q('INSERT IGNORE INTO carteras (usuario_id, saldo) VALUES (?,0)', [$uid]);
    $saldo = valor('SELECT saldo FROM carteras WHERE usuario_id=? FOR UPDATE', [$uid]);
    $nuevo = bcadd((string) $saldo, $monto, 2);
    if (bccomp($nuevo, '0', 2) < 0) { throw new Aviso('No tienes saldo suficiente.'); }
    q('UPDATE carteras SET saldo=? WHERE usuario_id=?', [$nuevo, $uid]);
    q('INSERT INTO movimientos (usuario_id, monto, concepto) VALUES (?,?,?)', [$uid, $monto, $concepto]);
}
