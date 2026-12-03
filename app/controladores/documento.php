<?php
// Descarga o quita un documento. Cada quien solo alcanza los que le corresponden.
$d = fila('SELECT * FROM documentos WHERE id=?', [id_get('id')]);
if (es_post()) {
    if (!$d || !puede_quitar_documento($d)) { http_response_code(404); throw new Aviso('No puedes quitar ese documento.'); }
    $volver = match ($d['tipo']) {
        'aviso' => puede('convocatorias') ? 'convocatorias' : 'internas',
        'actividad' => 'actividades', 'biblioteca' => 'documentos', default => 'mi_servicio',
    };
    transaccion(function () use ($d) {
        q('DELETE FROM documentos WHERE id=?', [$d['id']]);
        auditar('Documento quitado', "{$d['tipo']}: {$d['nombre']}");
    });
    @unlink(RAIZ . '/storage/documentos/' . $d['archivo']);
    ir($volver, 'Documento quitado.');
}
if (!$d || !puede_ver_documento($d)) { http_response_code(404); throw new Aviso('No se encontró el documento.'); }
enviar_archivo(RAIZ . '/storage/documentos/' . $d['archivo'], $d['nombre']);
