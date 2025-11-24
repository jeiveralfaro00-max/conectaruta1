<?php
/**
 * API: Obtener Conductores Activos con Ubicación en Tiempo Real
 * Para uso en el monitoreo con Google Maps
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar autenticación de administrador
if (!estaLogueado() || !esAdmin()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'mensaje' => 'No autorizado'
    ]);
    exit;
}

try {
    $bd = BaseDatos::obtenerInstancia();
    
    // Obtener conductores activos con su ubicación más reciente
    $sql = "SELECT DISTINCT
                u.id as conductor_id,
                u.nombre as conductor_nombre,
                u.email as conductor_email,
                u.telefono as conductor_telefono,
                u.foto_perfil,
                v.id as viaje_id,
                v.estado as estado_viaje,
                v.origen,
                v.destino,
                v.latitud_actual,
                v.longitud_actual,
                v.velocidad_actual,
                v.ultima_actualizacion,
                ve.marca as vehiculo_marca,
                ve.modelo as vehiculo_modelo,
                ve.placa as vehiculo_placa,
                ve.color as vehiculo_color,
                (SELECT COUNT(*) FROM reservas WHERE viaje_id = v.id AND estado = 'confirmada') as pasajeros_actuales,
                (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = u.id) as calificacion_promedio,
                TIMESTAMPDIFF(MINUTE, v.ultima_actualizacion, NOW()) as minutos_desde_actualizacion
            FROM usuarios u
            INNER JOIN viajes v ON u.id = v.conductor_id
            LEFT JOIN vehiculos ve ON v.vehiculo_id = ve.id
            WHERE u.tipo_usuario = 'conductor'
            AND u.estado = 'activo'
            AND v.estado IN ('activo', 'en_curso')
            AND v.latitud_actual IS NOT NULL
            AND v.longitud_actual IS NOT NULL
            AND v.ultima_actualizacion >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
            ORDER BY v.ultima_actualizacion DESC";
    
    $conductores = $bd->obtenerTodos($sql);
    
    // Formatear datos para Google Maps
    $conductoresFormateados = [];
    foreach ($conductores as $conductor) {
        $conductoresFormateados[] = [
            'conductor_id' => $conductor['conductor_id'],
            'conductor_nombre' => $conductor['conductor_nombre'],
            'conductor_email' => $conductor['conductor_email'],
            'conductor_telefono' => $conductor['conductor_telefono'] ?? 'No registrado',
            'foto_perfil' => !empty($conductor['foto_perfil']) 
                ? URL_SUBIDAS . $conductor['foto_perfil'] 
                : URL_APP . '/08_publico/img/avatar-default.png',
            'viaje' => [
                'id' => $conductor['viaje_id'],
                'origen' => $conductor['origen'],
                'destino' => $conductor['destino'],
                'estado' => $conductor['estado_viaje'],
                'pasajeros' => $conductor['pasajeros_actuales']
            ],
            'ubicacion' => [
                'lat' => (float) $conductor['latitud_actual'],
                'lng' => (float) $conductor['longitud_actual'],
                'velocidad' => $conductor['velocidad_actual'] ?? 0,
                'ultima_actualizacion' => $conductor['ultima_actualizacion'],
                'minutos_desde_actualizacion' => $conductor['minutos_desde_actualizacion']
            ],
            'vehiculo' => [
                'marca' => $conductor['vehiculo_marca'] ?? 'No especificado',
                'modelo' => $conductor['vehiculo_modelo'] ?? '',
                'placa' => $conductor['vehiculo_placa'] ?? 'N/A',
                'color' => $conductor['vehiculo_color'] ?? 'N/A',
                'descripcion' => ($conductor['vehiculo_marca'] ?? 'Vehículo') . ' ' . 
                                ($conductor['vehiculo_modelo'] ?? '') . ' - ' . 
                                ($conductor['vehiculo_placa'] ?? 'N/A')
            ],
            'calificacion' => $conductor['calificacion_promedio'] 
                ? round($conductor['calificacion_promedio'], 1) 
                : null,
            'estado_conexion' => $conductor['minutos_desde_actualizacion'] < 5 ? 'online' : 'idle'
        ];
    }
    
    // Estadísticas generales
    $estadisticas = [
        'total_conductores' => count($conductoresFormateados),
        'conductores_online' => count(array_filter($conductoresFormateados, fn($c) => $c['estado_conexion'] === 'online')),
        'conductores_idle' => count(array_filter($conductoresFormateados, fn($c) => $c['estado_conexion'] === 'idle')),
        'total_pasajeros' => array_sum(array_column($conductoresFormateados, 'viaje')),
        'ultima_actualizacion' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode([
        'success' => true,
        'conductores' => $conductoresFormateados,
        'estadisticas' => $estadisticas,
        'timestamp' => time()
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    registrarLog("Error en obtener-conductores-activos.php: " . $e->getMessage(), 'error');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'mensaje' => 'Error al obtener conductores activos',
        'error' => ENTORNO === 'desarrollo' ? $e->getMessage() : null
    ]);
}