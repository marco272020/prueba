<?php
/** Editor compartido por Convocatorias (Vinculación) y Actividades internas (Administración). */
function editor_avisos(string $pagina, array $tipos, string $accion): array
{
    $en = implode(',', array_fill(0, count($tipos), '?'));
    $buscar = fn(int $id) => fila("SELECT * FROM avisos WHERE id=? AND tipo IN ($en)", [$id, ...array_keys($tipos)]);
    $ed = id_get('id') ? $buscar(id_get('id')) : null;
    if (es_post()) {
        if ($accion === 'cerrar') {
            $a = $buscar(entero('id', 1)) ?? throw new Aviso('No existe.');
            q('UPDATE avisos SET abierto=1-abierto WHERE id=?', [$a['id']]);
            auditar('Aviso abierto/cerrado', $a['titulo']);
            ir($pagina, 'Cambio guardado.');
        }
        $t = texto('titulo', 150);
        $c = texto('contenido', 5000);
        $tipo = opcion('tipo', array_keys($tipos));
        $cierra = texto('cierra', 10, false) === '' ? null : dia_valido('cierra');
        $fs = recibir_archivos('archivos');
        transaccion(function () use ($ed, $t, $c, $tipo, $cierra, $fs) {
            $id = (int) ($ed['id'] ?? 0);
            if ($ed) {
                q('UPDATE avisos SET titulo=?, contenido=?, tipo=?, cierra=? WHERE id=?', [$t, $c, $tipo, $cierra, $ed['id']]);
                auditar('Aviso editado', $t);
            } else {
                q('INSERT INTO avisos (autor_id, tipo, titulo, contenido, cierra) VALUES (?,?,?,?,?)', [yo(), $tipo, $t, $c, $cierra]);
                $id = (int) db()->lastInsertId();
                q("INSERT INTO cola_correos (para, asunto, cuerpo) SELECT correo, ?, ? FROM usuarios WHERE rol='alumno' AND activo=1", ["Aviso: $t", $c]);
                auditar('Aviso publicado', $t);
            }
            adjuntar('aviso', $id, $fs);
        });
        ir($pagina, 'Aviso guardado.');
    }
    return ['ed' => $ed, 'avisos' => filas("SELECT * FROM avisos WHERE tipo IN ($en) ORDER BY id DESC", array_keys($tipos))];
}
