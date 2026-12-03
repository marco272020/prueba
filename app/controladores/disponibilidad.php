<?php
$per = periodo();
$cerrado = $per['publicado'] && usuario()['rol'] === 'docente';
if (es_post()) {
    if ($cerrado) { throw new Aviso('Los horarios ya se publicaron. Pide el cambio a Administración.'); }
    $validos = array_column(bloques(), 'id');
    $marcas = [];
    foreach ((array) ($_POST['m'] ?? []) as $x) {
        if (is_string($x) && preg_match('/^([1-5])-(\d+)$/', $x, $r) && in_array((int) $r[2], $validos, false)) { $marcas[$x] = [$r[1], $r[2]]; }
    }
    foreach (clases('docente_id', yo(), false) as $d => $bs) {
        foreach ($bs as $b => $c) {
            if (!isset($marcas["$d-$b"])) { throw new Aviso('No puedes quitar ' . DIAS[$d] . ': ya tienes una clase en esa hora.'); }
        }
    }
    transaccion(function () use ($per, $marcas) {
        q('DELETE FROM disponibilidad WHERE periodo_id=? AND docente_id=?', [$per['id'], yo()]);
        foreach ($marcas as [$d, $b]) { q('INSERT INTO disponibilidad VALUES (?,?,?,?)', [$per['id'], yo(), $d, $b]); }
        auditar('Disponibilidad guardada', count($marcas) . ' horas');
    });
    ir('disponibilidad', 'Disponibilidad guardada.');
}
$mias = [];
foreach (filas('SELECT dia, bloque_id FROM disponibilidad WHERE periodo_id=? AND docente_id=?', [$per['id'], yo()]) as $x) { $mias[$x['dia'] . '-' . $x['bloque_id']] = 1; }
