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
    $viajeId = isset($_POST['viaje_id']) ? (int)$_POST['viaje_id'] : null;
    $cantidad = isset($_POST['cantidad_asientos']) ? (int)$_POST['cantidad_asientos'] : null;
    $metodo = isset($_POST['metodo_pago']) ? trim($_POST['metodo_pago']) : 'efectivo';
    $punto = isset($_POST['punto_recogida']) ? trim($_POST['punto_recogida']) : null;
    $notas = isset($_POST['notas']) ? trim($_POST['notas']) : null;

    if (!$viajeId || !$cantidad) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'error' => 'Datos requeridos faltantes']);
        exit;
    }

    $datos = [
        'viaje_id' => $viajeId,
        'pasajero_id' => $usuario['id'],
        'cantidad_asientos' => $cantidad,
        'metodo_pago' => $metodo,
        'punto_recogida' => $punto,
        'notas' => $notas,
    ];

    $resultado = ControladorReserva::crearReserva($datos);
    
    if (!empty($resultado['exito'])) {
        $_SESSION['mensaje_exito'] = "¡Reserva creada exitosamente! Tu código es: {$resultado['codigo_reserva']}";
        // Si es petición AJAX
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            echo json_encode($resultado);
        } else {
            // Si es formulario normal
            header('Location: ' . URL_APP . '/pasajero/mis-reservas');
            exit;
        }
    } else {
        http_response_code(400);
        echo json_encode($resultado);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['exito' => false, 'error' => 'Error del servidor']);
}