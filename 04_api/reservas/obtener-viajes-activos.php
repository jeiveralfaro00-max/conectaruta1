<?php
/**
 * API para obtener viajes activos del pasajero
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esPasajero()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso no autorizado']);
    exit;
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

try {
    // Obtener viajes con reservas confirmadas o en curso
    $sql = "SELECT v.id, v.origen, v.destino, v.fecha_viaje, v.hora_salida, v.estado,
                   u.nombre as conductor_nombre,
                   r.cantidad_asientos,
                   r.codigo_reserva,
                   r.estado as reserva_estado
            FROM reservas r
            INNER JOIN viajes v ON r.viaje_id = v.id
            INNER JOIN usuarios u ON v.conductor_id = u.id
            WHERE r.pasajero_id = ?
            AND v.fecha_viaje >= CURDATE()
            AND r.estado IN ('confirmada', 'en_curso')
            ORDER BY v.fecha_viaje ASC, v.hora_salida ASC
            LIMIT 5";

    $viajes = $bd->obtenerTodos($sql, [$usuario['id']]);

    // Formatear datos
    foreach ($viajes as &$viaje) {
        $viaje['fecha_formateada'] = formatearFecha($viaje['fecha_viaje'], 'corto');
        $viaje['hora_formateada'] = date('g:i A', strtotime($viaje['hora_salida']));

        // Determinar estado visual
        if ($viaje['reserva_estado'] === 'en_curso') {
            $viaje['estado'] = 'en_curso';
        } else {
            $viaje['estado'] = 'confirmado';
        }
    }

    echo json_encode([
        'success' => true,
        'viajes' => $viajes
    ]);

} catch (Exception $e) {
    registrarLog("Error obteniendo viajes activos: " . $e->getMessage(), 'error');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al obtener los viajes activos']);
}