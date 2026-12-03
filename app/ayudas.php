<?php
/** Frase corta que explica cada pantalla. */
function ayuda(string $pagina): string
{
    return [
        'dashboard' => 'Así va la universidad hoy.',
        'seguridad' => 'Revisa anomalías y confirma que nadie alteró los registros.',
        'emergencia' => 'Detén cualquier acción no deseada. Desde aquí no se ven datos personales.',
        'documentos' => 'Reglamentos, formatos y material de clase.',
        'kardex' => 'Tu carrera y tu promedio por materia.',
        'admins' => 'Crea cuentas de administradores y decide qué puede ver cada uno.',
        'auditoria' => 'Consulta quién hizo cada cambio y cuándo.',
        'supervision' => 'Revisa cualquier área sin modificar nada.',
        'usuarios' => 'Da de alta estudiantes y docentes. Recibirán un correo para crear su contraseña.',
        'convocatorias' => 'Publica becas, programas y eventos. Se avisa a los estudiantes por correo.',
        'agenda' => 'Agrega exámenes, entregas y días inhábiles del ciclo.',
        'servicio' => 'Valida reportes de horas y actualiza la titulación de cada alumno.',
        'control_tutorias' => 'Revisa si cada docente cumple sus horas de esta semana.',
        'horarios' => 'Elige un docente, asigna sus clases en las horas libres y al final publica.',
        'catalogos' => 'Registra materias, grupos, aulas, periodos y horas de clase.',
        'aprobar_tiendas' => 'Una tienda solo se vuelve visible cuando la apruebas.',
        'fondos' => 'Registra ingresos y gastos, o recarga saldo de prueba a un alumno.',
        'internas' => 'Publica avisos, mantenimiento y torneos del campus.',
        'mi_horario' => 'Tus clases de la semana y tus próximas tutorías.',
        'disponibilidad' => 'Marca tus horas libres y guarda.',
        'actividades' => 'Crea tareas y descarga lo que entregan tus estudiantes.',
        'calificaciones' => 'Elige una actividad y califica. El alumno recibe un correo.',
        'mis_tutorias' => 'Confirma las tutorías y valida la asistencia cuando terminen.',
        'inicio' => 'Lo más importante de tu día.',
        'horario' => 'Tus clases de la semana y las fechas importantes.',
        'tareas' => 'Entrega antes de la fecha límite y consulta tu calificación.',
        'tutorias' => 'Elige con quién y qué día. Te mostramos las horas libres.',
        'mi_servicio' => 'Envía tu reporte cada mes y sigue tu avance.',
        'tienda' => 'Agrega productos, elige a qué hora recoges y paga con saldo de prueba.',
        'mi_tienda' => 'Administra tus productos y los pedidos que recibes.',
        'perfil' => 'Cambia tu correo, teléfono o contraseña.',
    ][$pagina] ?? '';
}
