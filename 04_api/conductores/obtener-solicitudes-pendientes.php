<?php
require_once __DIR__ . '/../../01_configuracion/config.php';

header('Content-Type: application/json');

if (!estaLogueado() || !esConductor()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

try {
    $sql = "SELECT 
                r.id AS reserva_id,
                v.id AS viaje_id,
                v.origen,
                v.destino,
                v.fecha_viaje,
                v.hora_salida,
                v.estado AS estado_viaje,
                r.estado AS estado_reserva,
                r.precio_total,
                r.fecha_reserva,
                u.nombre AS pasajero_nombre,
                u.telefono AS pasajero_telefono,
                u.email AS pasajero_email
            FROM reservas r
            INNER JOIN viajes v ON r.viaje_id = v.id
            INNER JOIN usuarios u ON r.pasajero_id = u.id
            WHERE v.conductor_id = ?
              AND r.estado = 'pendiente'
            ORDER BY r.fecha_reserva DESC
            LIMIT 20";

    $filas = $bd->obtenerTodos($sql, [$usuario['id']]);

    echo json_encode([
        'success' => true,
        'solicitudes' => $filas
    ]);
} catch (Exception $e) {
    error_log('obtener-solicitudes-pendientes: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error del servidor']);
}
