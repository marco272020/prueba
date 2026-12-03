<?php
$datos = fila('SELECT u.matricula, u.semestre, c.nombre carrera, g.nombre grupo FROM usuarios u LEFT JOIN carreras c ON c.id=u.carrera_id LEFT JOIN grupos g ON g.id=u.grupo_id WHERE u.id=?', [yo()]);
$materias = filas('SELECT m.nombre, m.creditos, AVG(c.nota) promedio, COUNT(*) n FROM calificaciones c JOIN actividades a ON a.id=c.actividad_id JOIN materias m ON m.id=a.materia_id WHERE c.alumno_id=? GROUP BY m.id, m.nombre, m.creditos ORDER BY m.nombre', [yo()]);
$promedio = $materias ? array_sum(array_column($materias, 'promedio')) / count($materias) : null;
