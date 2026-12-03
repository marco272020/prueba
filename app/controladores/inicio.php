<?php
$pend = filas('SELECT a.titulo, a.limite FROM actividades a LEFT JOIN entregas e ON e.actividad_id=a.id AND e.alumno_id=? WHERE a.grupo_id=? AND e.id IS NULL AND a.limite>? ORDER BY a.limite LIMIT 5', [yo(), usuario()['grupo_id'], date('Y-m-d H:i:s')]);
$ev = filas('SELECT * FROM eventos WHERE fin>=? ORDER BY inicio LIMIT 5', [date('Y-m-d')]);
$avisos = filas('SELECT * FROM avisos WHERE abierto=1 AND (cierra IS NULL OR cierra>=?) ORDER BY id DESC LIMIT 30', [date('Y-m-d')]);
$saldo = valor('SELECT saldo FROM carteras WHERE usuario_id=?', [yo()]) ?: 0;
$horasServicio = (int) valor("SELECT COALESCE(SUM(horas),0) FROM reportes_servicio WHERE alumno_id=? AND estado='validado'", [yo()]);
$clasesHoy = (int) valor('SELECT COUNT(*) FROM horarios h JOIN periodos p ON p.id=h.periodo_id WHERE p.activo=1 AND p.publicado=1 AND h.grupo_id=? AND h.dia=?', [usuario()['grupo_id'], date('N')]);
