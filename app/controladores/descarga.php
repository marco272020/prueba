<?php
// Solo el alumno que entregó o el docente de la actividad pueden bajar el archivo.
$x = fila('SELECT e.* FROM entregas e JOIN actividades a ON a.id=e.actividad_id WHERE e.id=? AND (e.alumno_id=? OR a.docente_id=?)', [id_get('id'), yo(), yo()]);
if (!$x) { http_response_code(404); throw new Aviso('No se encontró el archivo.'); }
enviar_archivo(RAIZ . '/storage/entregas/' . $x['archivo'], $x['nombre_original']);
