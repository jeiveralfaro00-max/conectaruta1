<?php
require_once __DIR__ . '/../../01_configuracion/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Metodo no permitido']);
    exit;
}

if (!estaLogueado() || !esConductor()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$reservaId = isset($data['reserva_id']) ? (int)$data['reserva_id'] : 0;

if ($reservaId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'reserva_id requerido']);
    exit;
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

try {
    $bd->beginTransaction();

    $sql = "SELECT r.id, r.estado AS estado_reserva, r.precio_total,
                   v.id AS viaje_id, v.estado AS estado_viaje,
                   v.conductor_id, v.asientos_disponibles
            FROM reservas r
            INNER JOIN viajes v ON r.viaje_id = v.id
            WHERE r.id = ?";

    $reserva = $bd->obtenerUno($sql, [$reservaId]);

    if (!$reserva || (int)$reserva['conductor_id'] !== (int)$usuario['id']) {
        throw new Exception('Reserva no encontrada o no pertenece al conductor');
    }

    if ($reserva['estado_reserva'] !== 'pendiente') {
        throw new Exception('La solicitud ya fue gestionada');
    }

    // Actualizar estados: reserva confirmada, viaje activo
    $bd->ejecutar(
        "UPDATE reservas SET estado = 'confirmada' WHERE id = ?",
        [$reservaId]
    );

    $bd->ejecutar(
        "UPDATE viajes 
            SET estado = 'activo',
                asientos_disponibles = GREATEST(asientos_disponibles - 1, 0)
         WHERE id = ?",
        [$reserva['viaje_id']]
    );

    // Mantener conductor como ocupado (ya se marcó al crear solicitud), opcional

    $bd->commit();

    echo json_encode(['success' => true, 'mensaje' => 'Solicitud aceptada']);
} catch (Exception $e) {
    $bd->rollback();
    error_log('aceptar-solicitud: ' . $e->getMessage());
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
