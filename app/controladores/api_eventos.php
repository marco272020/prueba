<?php
$col = ['examen' => '#b02a37', 'entrega' => '#997404', 'inhabil' => '#6c757d', 'evento' => '#17406d'];
$r = array_map(fn($x) => ['title' => $x['titulo'], 'start' => $x['inicio'], 'allDay' => true, 'color' => $col[$x['tipo']],
    'end' => date('Y-m-d', strtotime($x['fin'] . ' +1 day'))], filas('SELECT * FROM eventos'));
if (usuario()['rol'] === 'alumno') {
    foreach (filas('SELECT titulo, limite FROM actividades WHERE grupo_id=?', [usuario()['grupo_id']]) as $a) {
        $r[] = ['title' => 'Entrega: ' . $a['titulo'], 'start' => str_replace(' ', 'T', $a['limite']), 'color' => '#997404'];
    }
}
header('Content-Type: application/json');
echo json_encode($r);
exit;
