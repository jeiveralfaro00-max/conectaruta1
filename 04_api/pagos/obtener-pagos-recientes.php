<?php
/**
 * API para obtener pagos recientes del conductor
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esConductor()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso no autorizado']);
    exit;
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

try {
    // Obtener pagos recientes de las reservas confirmadas/completadas
    $sql = "SELECT r.precio_total as monto, r.metodo_pago, r.estado, r.fecha_reserva,
                   u.nombre as pasajero_nombre
            FROM reservas r
            INNER JOIN viajes v ON r.viaje_id = v.id
            INNER JOIN usuarios u ON r.pasajero_id = u.id
            WHERE v.conductor_id = ?
            AND r.estado IN ('confirmada', 'completada')
            AND r.fecha_reserva >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ORDER BY r.fecha_reserva DESC
            LIMIT 10";

    $pagos = $bd->obtenerTodos($sql, [$usuario['id']]);

    // Formatear fechas y montos
    foreach ($pagos as &$pago) {
        $pago['monto'] = number_format($pago['monto'], 2);
        $pago['fecha_formateada'] = formatearFecha($pago['fecha_reserva'], 'completo');
    }

    echo json_encode([
        'success' => true,
        'pagos' => $pagos
    ]);

} catch (Exception $e) {
    registrarLog("Error obteniendo pagos recientes: " . $e->getMessage(), 'error');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al obtener los pagos']);
}