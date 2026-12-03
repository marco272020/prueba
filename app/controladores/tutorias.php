<?php
$per = periodo();
$docentes = opciones("SELECT id, IF(rol='alumno', CONCAT(nombre, ' (compañero)'), nombre) nombre FROM usuarios WHERE activo=1 AND id<>? AND (rol='docente' OR (rol='alumno' AND es_tutor=1)) ORDER BY rol, nombre", [yo()]);
$doc = id_get('docente');
$f = is_string($_GET['fecha'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['fecha']) ? $_GET['fecha'] : '';
$dia = $f ? (int) date('N', strtotime($f)) : 0;
$libres = [];
if (isset($docentes[$doc]) && $f >= date('Y-m-d')) {
    // Libre = el docente lo marcó, ni él ni mi grupo tienen clase, y nadie lo apartó.
    foreach (filas('SELECT b.id, b.inicio FROM disponibilidad d JOIN bloques b ON b.id=d.bloque_id WHERE d.periodo_id=? AND d.docente_id=? AND d.dia=?
        AND NOT EXISTS (SELECT 1 FROM horarios h WHERE h.periodo_id=d.periodo_id AND h.dia=d.dia AND h.bloque_id=b.id AND (h.docente_id=d.docente_id OR h.grupo_id=? OR h.grupo_id=(SELECT grupo_id FROM usuarios WHERE id=d.docente_id)))
        AND NOT EXISTS (SELECT 1 FROM tutorias t WHERE t.fecha=? AND t.bloque_id=b.id AND t.ocupado=1 AND (t.docente_id IN (d.docente_id,?) OR t.alumno_id IN (d.docente_id,?)))
        ORDER BY b.inicio', [$per['id'], $doc, $dia, usuario()['grupo_id'], $f, yo(), yo()]) as $b) {
        if ("$f {$b['inicio']}" > date('Y-m-d H:i:s')) { $libres[$b['id']] = hora($b['inicio']); }
    }
}
if (es_post()) {
    if ($accion === 'cancelar') {
        $t = fila("SELECT * FROM tutorias WHERE id=? AND alumno_id=? AND estado IN ('solicitada','confirmada')", [entero('id', 1), yo()]) ?? throw new Aviso('No se puede cancelar.');
        q("UPDATE tutorias SET estado='cancelada', ocupado=NULL WHERE id=?", [$t['id']]);
        correo_a((int) $t['docente_id'], 'Tutoría cancelada', 'El alumno canceló la tutoría del ' . fecha($t['fecha']) . '.');
        auditar('Tutoría cancelada', "id {$t['id']}");
        ir('tutorias', 'Tutoría cancelada.');
    }
    $b = entero('bloque', 1);
    if (!isset($libres[$b])) { throw new Aviso('Esa hora ya no está libre.'); }
    $tema = texto('tema', 200);
    transaccion(function () use ($doc, $f, $b, $tema) {
        q('INSERT INTO tutorias (docente_id, alumno_id, fecha, bloque_id, tema) VALUES (?,?,?,?,?)', [$doc, yo(), $f, $b, $tema]);
        correo_a($doc, 'Nueva tutoría solicitada', usuario()['nombre'] . ' pidió tutoría el ' . fecha($f) . ": $tema");
        auditar('Tutoría solicitada', $f);
    });
    ir('tutorias', 'Tutoría solicitada.');
}
$misTutorias = filas('SELECT t.*, b.inicio, u.nombre FROM tutorias t JOIN bloques b ON b.id=t.bloque_id JOIN usuarios u ON u.id=t.docente_id WHERE t.alumno_id=? ORDER BY t.fecha DESC', [yo()]);
