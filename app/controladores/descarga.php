<?php
// Solo el alumno que entregó o el docente de la actividad pueden bajar el archivo.
$x = fila('SELECT e.* FROM entregas e JOIN actividades a ON a.id=e.actividad_id WHERE e.id=? AND (e.alumno_id=? OR a.docente_id=?)', [id_get('id'), yo(), yo()]);
$f = $x ? RAIZ . '/storage/entregas/' . $x['archivo'] : '';
if (!$x || !is_file($f)) { http_response_code(404); throw new Aviso('No se encontró el archivo.'); }
while (ob_get_level() > 0) { ob_end_clean(); }
header('Content-Type: application/octet-stream');
header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($x['nombre_original']));
header('Content-Length: ' . filesize($f));
readfile($f);
exit;
