<?php
if (es_post()) {
    $t = fila('SELECT t.*, b.inicio FROM tutorias t JOIN bloques b ON b.id=t.bloque_id WHERE t.id=? AND t.docente_id=?', [entero('id', 1), yo()]) ?? throw new Aviso('No existe esa tutoría.');
    $n = opcion('estado', ['confirmada', 'validada', 'cancelada']);
    $previo = ['confirmada' => ['solicitada'], 'validada' => ['confirmada'], 'cancelada' => ['solicitada', 'confirmada']][$n];
    if (!in_array($t['estado'], $previo, true)) { throw new Aviso('Esa tutoría no permite ese cambio.'); }
    if ($n === 'validada' && $t['fecha'] . ' ' . $t['inicio'] > date('Y-m-d H:i:s')) { throw new Aviso('Solo puedes validar una tutoría que ya empezó.'); }
    transaccion(function () use ($t, $n) {
        q('UPDATE tutorias SET estado=?, ocupado=? WHERE id=?', [$n, $n === 'cancelada' ? null : 1, $t['id']]);
        correo_a((int) $t['alumno_id'], "Tutoría $n", 'Tu tutoría del ' . fecha($t['fecha']) . " fue $n.");
        auditar("Tutoría $n", "id {$t['id']}");
    });
    ir('mis_tutorias', 'Tutoría actualizada.');
}
$v = (int) valor("SELECT COUNT(*) FROM tutorias WHERE docente_id=? AND estado='validada' AND fecha BETWEEN ? AND ?", [yo(), date('Y-m-d', strtotime('monday this week')), date('Y-m-d', strtotime('sunday this week'))]);
$m = (int) usuario()['cuota_tutorias'];
$tutorias = filas('SELECT t.*, b.inicio, u.nombre FROM tutorias t JOIN bloques b ON b.id=t.bloque_id JOIN usuarios u ON u.id=t.alumno_id WHERE t.docente_id=? ORDER BY t.fecha DESC, b.inicio', [yo()]);
