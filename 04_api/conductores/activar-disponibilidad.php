<?php
require_once __DIR__ . '/../../01_configuracion/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

if (!estaLogueado() || !esConductor()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$lat = $data['latitud'] ?? null;
$lng = $data['longitud'] ?? null;

if ($lat === null || $lng === null) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'latitud y longitud requeridas']);
    exit;
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

try {
    $bd->ejecutar("UPDATE usuarios
                   SET latitud = ?, longitud = ?, en_linea = 1, ultima_ubicacion = NOW()
                   WHERE id = ?", [$lat, $lng, $usuario['id']]);

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    error_log('activar-disponibilidad: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error al activar disponibilidad']);
}
