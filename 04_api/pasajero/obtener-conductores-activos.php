<?php
require_once __DIR__ . '/../../01_configuracion/config.php';

header('Content-Type: application/json');

// Solo pasajeros logueados
if (!estaLogueado() || !esPasajero()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

$bd = BaseDatos::obtenerInstancia();

try {
    $sql = "SELECT 
                u.id AS conductor_id,
                u.nombre,
                u.telefono,
                u.email,
                u.foto_perfil,
                COALESCE(u.latitud, u.ultima_posicion_lat) AS lat,
                COALESCE(u.longitud, u.ultima_posicion_lng) AS lng,
                u.ciudad,
                u.estado,
                u.en_linea,
                ve.marca,
                ve.modelo,
                ve.placa,
                ve.color,
                ve.anio,
                (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = u.id) AS calificacion_conductor,
                (SELECT COUNT(*) FROM viajes WHERE conductor_id = u.id AND estado = 'completado') AS viajes_realizados
            FROM usuarios u
            INNER JOIN vehiculos ve ON ve.conductor_id = u.id
            WHERE u.tipo_usuario = 'conductor'
              AND u.estado = 'activo'
              AND u.en_linea = 1
              AND COALESCE(u.latitud, u.ultima_posicion_lat) IS NOT NULL
              AND COALESCE(u.longitud, u.ultima_posicion_lng) IS NOT NULL
            ORDER BY u.en_linea DESC, calificacion_conductor DESC
            LIMIT 100";

    $filas = $bd->obtenerTodos($sql);

    echo json_encode([
        'success' => true,
        'conductores' => $filas
    ]);
} catch (Exception $e) {
    error_log('obtener-conductores-activos: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error del servidor']);
}
