<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../01_configuracion/config.php';
require_once __DIR__ . '/../../05_controladores/ControladorReserva.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['exito' => false, 'error' => 'Método no permitido']);
        exit;
    }

    if (!estaLogueado()) {
        http_response_code(401);
        echo json_encode(['exito' => false, 'error' => 'No autenticado']);
        exit;
    }

    $usuario = obtenerUsuarioActual();
    
    // Leer JSON
    $input = file_get_contents('php://input');
    $datos = json_decode($input, true);
    
    $reservaId = isset($datos['reserva_id']) ? (int)$datos['reserva_id'] : null;
    $motivo = isset($datos['motivo']) ? trim($datos['motivo']) : null;

    if (!$reservaId) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'error' => 'ID de reserva requerido']);
        exit;
    }

    $resultado = ControladorReserva::cancelarReserva($reservaId, $usuario['id'], $motivo);
    
    if (!empty($resultado['exito'])) {
        echo json_encode(['exito' => true, 'mensaje' => 'Reserva cancelada exitosamente']);
    } else {
        http_response_code(400);
        echo json_encode($resultado);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['exito' => false, 'error' => 'Error del servidor', 'debug' => $e->getMessage()]);
}