<?php
declare(strict_types=1);

function periodo(): array
{
    static $p = null;
    return $p ??= fila('SELECT * FROM periodos WHERE activo=1 ORDER BY id DESC LIMIT 1')
        ?? throw new Aviso('No hay un periodo activo. Administración debe crearlo en Catálogos.');
}
function bloques(): array { return filas('SELECT * FROM bloques ORDER BY inicio'); }

/** Clases ya listas para la cuadrícula: [dia][bloque] => fila */
function clases(string $columna, int $id, bool $soloPublicadas = true): array
{
    if (!in_array($columna, ['docente_id', 'grupo_id'], true)) { throw new LogicException('columna'); }
    $p = periodo();
    if ($soloPublicadas && !$p['publicado']) { return []; }
    $r = [];
    foreach (filas("SELECT h.*, m.nombre materia, g.nombre grupo, a.nombre aula, u.nombre docente
        FROM horarios h JOIN materias m ON m.id=h.materia_id JOIN grupos g ON g.id=h.grupo_id
        JOIN aulas a ON a.id=h.aula_id JOIN usuarios u ON u.id=h.docente_id
        WHERE h.periodo_id=? AND h.$columna=?", [$p['id'], $id]) as $f) {
        $r[$f['dia']][$f['bloque_id']] = $f;
    }
    return $r;
}
