<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../05_controladores/ControladorPago.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['exito' => false, 'error' => 'Método no permitido']);
        exit;
    }

    session_start();
    $usuarioId = isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : null;
    $pagoId = null;

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $pagoId = isset($_GET['pago_id']) ? (int)$_GET['pago_id'] : null;
        if (!$usuarioId && isset($_GET['usuario_id'])) {
            $usuarioId = (int)$_GET['usuario_id'];
        }
    } else {
        $pagoId = isset($_POST['pago_id']) ? (int)$_POST['pago_id'] : null;
        if (!$usuarioId && isset($_POST['usuario_id'])) {
            $usuarioId = (int)$_POST['usuario_id'];
        }
    }

    if (!$usuarioId || !$pagoId) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'error' => 'Datos requeridos faltantes']);
        exit;
    }

    $resultado = ControladorPago::obtenerPagoPorId($pagoId, $usuarioId);
    if (!empty($resultado['exito'])) {
        echo json_encode($resultado);
    } else {
        http_response_code(404);
        echo json_encode($resultado);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['exito' => false, 'error' => 'Error del servidor']);
}