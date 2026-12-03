<?php
$horas = (int) valor("SELECT COALESCE(SUM(horas),0) FROM reportes_servicio WHERE estado='validado'");
$meta = (int) valor('SELECT COALESCE(SUM(meta),0) FROM servicio_social');
$datos = [
    'Alumnos' => valor("SELECT COUNT(*) FROM usuarios WHERE rol='alumno' AND activo=1"),
    'Docentes' => valor("SELECT COUNT(*) FROM usuarios WHERE rol='docente' AND activo=1"),
    'Tiendas activas' => valor("SELECT COUNT(*) FROM tiendas WHERE estado='activa'"),
    'Tiendas por revisar' => valor("SELECT COUNT(*) FROM tiendas WHERE estado='pendiente'"),
    'Servicio social' => ($meta ? min(100, round($horas * 100 / $meta)) : 0) . '%',
    'Ventas de tiendas' => dinero(valor("SELECT COALESCE(SUM(total),0) FROM pedidos WHERE estado<>'cancelado'")),
];
