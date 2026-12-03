<?php
$vistas = [
    'usuarios' => ['Usuarios', 'SELECT nombre, correo, rol, matricula, IF(activo,"Sí","No") activo FROM usuarios ORDER BY nombre'],
    'horarios' => ['Horarios', 'SELECT p.nombre periodo, ELT(h.dia,"Lunes","Martes","Miércoles","Jueves","Viernes") dia, b.inicio, u.nombre docente, m.nombre materia, g.nombre grupo, a.nombre aula FROM horarios h JOIN periodos p ON p.id=h.periodo_id JOIN bloques b ON b.id=h.bloque_id JOIN usuarios u ON u.id=h.docente_id JOIN materias m ON m.id=h.materia_id JOIN grupos g ON g.id=h.grupo_id JOIN aulas a ON a.id=h.aula_id ORDER BY p.id DESC, h.dia, b.inicio'],
    'actividades' => ['Actividades', 'SELECT a.titulo, a.tipo, u.nombre docente, g.nombre grupo, a.limite, (SELECT COUNT(*) FROM entregas e WHERE e.actividad_id=a.id) entregas FROM actividades a JOIN usuarios u ON u.id=a.docente_id JOIN grupos g ON g.id=a.grupo_id ORDER BY a.id DESC'],
    'calificaciones' => ['Calificaciones', 'SELECT u.nombre alumno, a.titulo, c.nota FROM calificaciones c JOIN usuarios u ON u.id=c.alumno_id JOIN actividades a ON a.id=c.actividad_id ORDER BY u.nombre'],
    'tutorias' => ['Tutorías', 'SELECT t.fecha, b.inicio, d.nombre docente, u.nombre alumno, t.tema, t.estado FROM tutorias t JOIN bloques b ON b.id=t.bloque_id JOIN usuarios d ON d.id=t.docente_id JOIN usuarios u ON u.id=t.alumno_id ORDER BY t.fecha DESC'],
    'avisos' => ['Avisos', 'SELECT titulo, tipo, cierra, IF(abierto,"Sí","No") abierto FROM avisos ORDER BY id DESC'],
    'eventos' => ['Calendario', 'SELECT titulo, tipo, inicio, fin FROM eventos ORDER BY inicio DESC'],
    'servicio' => ['Servicio social', 'SELECT u.nombre alumno, r.mes, r.horas, r.estado FROM reportes_servicio r JOIN usuarios u ON u.id=r.alumno_id ORDER BY r.id DESC'],
    'tiendas' => ['Tiendas', 'SELECT t.nombre, u.nombre alumno, t.estado, t.motivo FROM tiendas t JOIN usuarios u ON u.id=t.alumno_id'],
    'pedidos' => ['Pedidos', 'SELECT p.id, u.nombre alumno, t.nombre tienda, p.total, p.recoger, p.estado FROM pedidos p JOIN usuarios u ON u.id=p.alumno_id JOIN tiendas t ON t.id=p.tienda_id ORDER BY p.id DESC'],
    'fondos' => ['Fondos', 'SELECT fecha, tipo, concepto, monto FROM fondos ORDER BY fecha DESC'],
    'saldos' => ['Saldos virtuales', 'SELECT u.nombre, c.saldo FROM carteras c JOIN usuarios u ON u.id=c.usuario_id ORDER BY u.nombre'],
];
$v = is_string($_GET['v'] ?? null) && isset($vistas[$_GET['v']]) ? $_GET['v'] : 'usuarios';
$registros = filas($vistas[$v][1] . ' LIMIT 300');
