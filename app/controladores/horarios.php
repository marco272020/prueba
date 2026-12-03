<?php
$per = periodo();
$doc = id_get('docente');
$docentes = opciones("SELECT id, nombre FROM usuarios WHERE rol='docente' AND activo=1 ORDER BY nombre");
if (es_post()) {
    if ($accion === 'publicar') {
        q('UPDATE periodos SET publicado=1-publicado WHERE id=?', [$per['id']]);
        auditar($per['publicado'] ? 'Horarios ocultos' : 'Horarios publicados', $per['nombre']);
        ir('horarios', 'Estado de publicación cambiado.', $doc ? ['docente' => $doc] : []);
    }
    if (!isset($docentes[$doc])) { throw new Aviso('Elige un docente.'); }
    if ($accion === 'quitar') {
        q('DELETE FROM horarios WHERE id=? AND docente_id=? AND periodo_id=?', [entero('id', 1), $doc, $per['id']]);
        auditar('Clase quitada', $docentes[$doc]);
    } else {
        if (!preg_match('/^([1-5])-(\d+)$/', texto('lugar', 10), $m)) { throw new Aviso('Elige una hora.'); }
        if (!valor('SELECT 1 FROM disponibilidad WHERE periodo_id=? AND docente_id=? AND dia=? AND bloque_id=?', [$per['id'], $doc, $m[1], $m[2]])) {
            throw new Aviso('El docente no está disponible a esa hora.');
        }
        q('INSERT INTO horarios (periodo_id, dia, bloque_id, docente_id, materia_id, grupo_id, aula_id) VALUES (?,?,?,?,?,?,?)',
            [$per['id'], $m[1], $m[2], $doc, entero('materia', 1), entero('grupo', 1), entero('aula', 1)]);
        auditar('Clase asignada', $docentes[$doc]);
    }
    ir('horarios', 'Horario actualizado.', ['docente' => $doc]);
}
$disponibles = filas('SELECT d.dia, d.bloque_id, b.inicio FROM disponibilidad d JOIN bloques b ON b.id=d.bloque_id WHERE d.periodo_id=? AND d.docente_id=? ORDER BY d.dia, b.inicio', [$per['id'], $doc]);
$materias = opciones('SELECT id, nombre FROM materias ORDER BY nombre');
$grupos = opciones('SELECT id, nombre FROM grupos ORDER BY nombre');
$aulas = opciones('SELECT id, nombre FROM aulas ORDER BY nombre');
