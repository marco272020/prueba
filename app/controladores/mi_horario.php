<?php
$cl = clases('docente_id', yo());
$proximas = filas("SELECT t.*, b.inicio, u.nombre FROM tutorias t JOIN bloques b ON b.id=t.bloque_id JOIN usuarios u ON u.id=t.alumno_id WHERE t.docente_id=? AND t.estado IN ('solicitada','confirmada') AND t.fecha>=? ORDER BY t.fecha, b.inicio", [yo(), date('Y-m-d')]);
