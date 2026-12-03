<?php
/** Lista única de pantallas: quién entra a cada una y cómo aparece en el menú. */
function rutas(): array
{
    $todos = ['coordinador', 'vinculacion', 'administracion', 'docente', 'alumno', 'emergencia'];
    $m = fn(array $roles, string $titulo, string $icono) => ['roles' => $roles, 'titulo' => $titulo, 'icono' => $icono, 'menu' => true];
    return [
        'dashboard' => $m(['coordinador'], 'Dashboard global', 'speedometer2'),
        'seguridad' => $m(['coordinador'], 'Seguridad', 'shield-check'),
        'emergencia' => $m(['emergencia'], 'Panel de emergencia', 'shield-lock'),
        'admins' => $m(['coordinador'], 'Administradores', 'person-gear'),
        'auditoria' => $m(['coordinador'], 'Auditoría y reportes', 'clipboard-data'),
        'supervision' => $m(['coordinador'], 'Vista supervisora', 'eye'),

        'usuarios' => $m(['vinculacion'], 'Usuarios', 'people'),
        'convocatorias' => $m(['vinculacion'], 'Convocatorias y becas', 'megaphone'),
        'agenda' => $m(['vinculacion'], 'Calendario académico', 'calendar-event'),
        'servicio' => $m(['vinculacion'], 'Servicio y titulación', 'mortarboard'),
        'control_tutorias' => $m(['vinculacion'], 'Control de tutorías', 'person-check'),

        'horarios' => $m(['administracion'], 'Generador de horarios', 'calendar3-week'),
        'catalogos' => $m(['administracion'], 'Catálogos académicos', 'collection'),
        'aprobar_tiendas' => $m(['administracion'], 'Aprobación de tiendas', 'shop'),
        'fondos' => $m(['administracion'], 'Control de fondos', 'cash-coin'),
        'internas' => $m(['administracion'], 'Actividades internas', 'flag'),

        'mi_horario' => $m(['docente'], 'Mi horario', 'calendar3'),
        'actividades' => $m(['docente'], 'Actividades', 'journal-text'),
        'calificaciones' => $m(['docente'], 'Calificaciones', 'check2-square'),

        'inicio' => $m(['alumno'], 'Inicio y avisos', 'house'),
        'horario' => $m(['alumno'], 'Horario y calendario', 'calendar3'),
        'kardex' => $m(['alumno'], 'Mi kárdex', 'journal-bookmark'),
        'tareas' => $m(['alumno'], 'Tareas y proyectos', 'journal-check'),
        'tutorias' => $m(['alumno'], 'Tutorías', 'chat-dots'),
        'mi_servicio' => $m(['alumno'], 'Mi servicio social', 'mortarboard'),
        'tienda' => $m(['alumno'], 'Tienda universitaria', 'cart3'),
        'mi_tienda' => $m(['alumno'], 'Mi tienda', 'shop'),

        'documentos' => $m(['coordinador', 'vinculacion', 'administracion', 'docente', 'alumno'], 'Documentos', 'folder2-open'),

        // Docentes y alumnos autorizados como tutores.
        'disponibilidad' => $m(['docente', 'alumno'], 'Mi disponibilidad', 'grid-3x3-gap') + ['tutor' => true],
        'mis_tutorias' => $m(['docente', 'alumno'], 'Tutorías que doy', 'person-video3') + ['tutor' => true],

        'perfil' => $m($todos, 'Mi perfil', 'person-circle') + ['comun' => true],
        'documento' => ['roles' => ['coordinador', 'vinculacion', 'administracion', 'docente', 'alumno'], 'titulo' => 'Documento', 'comun' => true],
        'descarga' => ['roles' => ['docente', 'alumno'], 'titulo' => 'Descarga', 'comun' => true],
        'api_eventos' => ['roles' => ['alumno', 'vinculacion'], 'titulo' => '', 'comun' => true],
    ];
}
