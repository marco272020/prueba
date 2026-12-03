<?php
// Biblioteca: reglamentos, formatos y material de clase.
$rol = usuario()['rol'];
$puedeSubir = $rol !== 'alumno';
$destinos = [];
if ($rol === 'docente') {
    $gs = filas('SELECT DISTINCT g.id, g.nombre FROM horarios h JOIN grupos g ON g.id=h.grupo_id WHERE h.docente_id=? AND h.periodo_id=? ORDER BY g.nombre', [yo(), periodo()['id']]);
} else {
    $gs = $puedeSubir ? filas('SELECT id, nombre FROM grupos ORDER BY nombre') : [];
    if ($puedeSubir) { $destinos = ['todos' => 'Toda la universidad', 'alumnos' => 'Estudiantes', 'docentes' => 'Docentes']; }
}
foreach ($gs as $g) { $destinos['g' . $g['id']] = 'Grupo ' . $g['nombre']; }
if (es_post()) {
    if (!$puedeSubir) { throw new Aviso('Tu perfil no puede publicar documentos.'); }
    $t = texto('titulo', 150);
    $para = opcion('para', array_map('strval', array_keys($destinos)));
    $grupo = $para[0] === 'g' ? (int) substr($para, 1) : null;
    $fs = recibir_archivos('archivos', true);
    transaccion(fn() => adjuntar('biblioteca', 0, $fs, $t, $grupo ? 'grupo' : $para, $grupo));
    ir('documentos', 'Documento publicado.');
}
$nombres = ['todos' => 'Toda la universidad', 'alumnos' => 'Estudiantes', 'docentes' => 'Docentes'];
$secciones = [];
foreach (filas("SELECT d.*, g.nombre grupo FROM documentos d LEFT JOIN grupos g ON g.id=d.grupo_id WHERE d.tipo='biblioteca' ORDER BY d.id DESC LIMIT 300") as $d) {
    if (puede_ver_documento($d)) { $secciones[$d['publico'] === 'grupo' ? 'Grupo ' . $d['grupo'] : $nombres[$d['publico']]][] = $d; }
}
