<?php
$cats = ['carreras' => 'Carreras', 'materias' => 'Materias', 'grupos' => 'Grupos', 'aulas' => 'Aulas', 'periodos' => 'Periodos'];
if (es_post()) {
    if ($accion === 'activar') {
        $id = entero('id', 1);
        transaccion(function () use ($id) {
            fila('SELECT id FROM periodos WHERE id=?', [$id]) ?? throw new Aviso('No existe ese periodo.');
            q('UPDATE periodos SET activo=(id=?)', [$id]);
            auditar('Periodo activado', "id $id");
        });
    } elseif ($accion === 'creditos') {
        q('UPDATE materias SET creditos=? WHERE id=?', [entero('creditos', 1, 30), entero('materia', 1)]);
        auditar('Créditos de materia', 'id ' . entero('materia', 1) . ': ' . entero('creditos', 1, 30));
    } elseif ($accion === 'bloque') {
        $i = dia_valido('inicio', 'H:i');
        $f = dia_valido('fin', 'H:i');
        $i = substr($i, 11); $f = substr($f, 11);
        if ($f <= $i) { throw new Aviso('La hora final debe ser después de la inicial.'); }
        if (valor('SELECT 1 FROM bloques WHERE inicio<? AND fin>?', [$f, $i])) { throw new Aviso('Ese bloque se encima con otro.'); }
        q('INSERT INTO bloques (inicio, fin) VALUES (?,?)', [$i, $f]);
        auditar('Bloque creado', "$i-$f");
    } else {
        $c = opcion('cat', array_keys($cats));
        $n = texto('nombre', $c === 'carreras' || $c === 'materias' ? 100 : 40);
        q("INSERT INTO $c (nombre) VALUES (?)", [$n]);
        auditar("Alta en $c", $n);
    }
    ir('catalogos', 'Guardado.');
}
$listas = [];
foreach ($cats as $k => $_) { $listas[$k] = filas("SELECT * FROM $k ORDER BY nombre"); }
$bloques = bloques();
