<?php
$tipos = ['examen' => 'Examen', 'entrega' => 'Entrega', 'inhabil' => 'Día inhábil', 'evento' => 'Evento'];
if (es_post()) {
    if ($accion === 'borrar') {
        q('DELETE FROM eventos WHERE id=?', [entero('id', 1)]);
        auditar('Evento borrado', 'id ' . entero('id', 1));
        ir('agenda', 'Evento borrado.');
    }
    $i = dia_valido('inicio');
    $f = dia_valido('fin');
    if ($f < $i) { throw new Aviso('La fecha final no puede ser antes de la inicial.'); }
    $t = texto('titulo', 150);
    q('INSERT INTO eventos (titulo, tipo, inicio, fin) VALUES (?,?,?,?)', [$t, opcion('tipo', array_keys($tipos)), $i, $f]);
    auditar('Evento creado', $t);
    ir('agenda', 'Evento guardado.');
}
$eventos = filas('SELECT * FROM eventos ORDER BY inicio DESC LIMIT 100');
