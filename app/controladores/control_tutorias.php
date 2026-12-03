<?php
$lunes = date('Y-m-d', strtotime('monday this week'));
$domingo = date('Y-m-d', strtotime('sunday this week'));
$docentes = filas("SELECT u.nombre, u.cuota_tutorias, (SELECT COUNT(*) FROM tutorias t WHERE t.docente_id=u.id AND t.estado='validada' AND t.fecha BETWEEN ? AND ?) v
        FROM usuarios u WHERE u.rol='docente' AND u.activo=1 ORDER BY u.nombre", [$lunes, $domingo]);
