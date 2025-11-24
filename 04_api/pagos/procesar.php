<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../05_controladores/ControladorPago.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['exito' => false, 'error' => 'Método no permitido']);
        exit;
    }

    session_start();
    $usuarioId = isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : null;
    if (!$usuarioId && isset($_POST['usuario_id'])) {
        $usuarioId = (int)$_POST['usuario_id'];
    }

    $reservaId = isset($_POST['reserva_id']) ? (int)$_POST['reserva_id'] : null;
    $metodo = isset($_POST['metodo']) ? trim((string)$_POST['metodo']) : null;
    $monto = isset($_POST['monto']) ? (float)$_POST['monto'] : null;

    if (!$usuarioId || !$reservaId || !$metodo) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'error' => 'Datos requeridos faltantes']);
        exit;
    }

    $resultado = ControladorPago::crearPago($reservaId, $usuarioId, $metodo, $monto);
    if (!empty($resultado['exito'])) {
        echo json_encode($resultado);
    } else {
        http_response_code(400);
        echo json_encode($resultado);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['exito' => false, 'error' => 'Error del servidor']);
}