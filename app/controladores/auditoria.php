<?php
$cambios = filas('SELECT a.*, u.nombre FROM auditoria a LEFT JOIN usuarios u ON u.id=a.usuario_id ORDER BY a.id DESC LIMIT 200');
$horarios = filas('SELECT p.*, (SELECT COUNT(*) FROM horarios h WHERE h.periodo_id=p.id) n FROM periodos p ORDER BY p.id DESC');
$fondos = filas('SELECT tipo, SUM(monto) t FROM fondos GROUP BY tipo');
$proyectos = filas('SELECT p.*, u.nombre FROM proyectos p JOIN usuarios u ON u.id=p.alumno_id ORDER BY p.id DESC LIMIT 100');
$correos = filas('SELECT * FROM cola_correos ORDER BY id DESC LIMIT 50');
