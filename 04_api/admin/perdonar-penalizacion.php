<?php
require_once '../../01_configuracion/config.php';
header('Content-Type: application/json');

if (!estaLogueado() || !esAdmin()) {
    respuestaJSON(['exito' => false, 'mensaje' => 'No autorizado'], 401);
}

$datos = json_decode(file_get_contents('php://input'), true);
$penalizacionId = $datos['penalizacion_id'] ?? 0;

$bd = BaseDatos::obtenerInstancia();
$sql = "UPDATE penalizaciones SET estado = 'perdonada' WHERE id = ?";
$resultado = $bd->ejecutar($sql, [$penalizacionId]);

if ($resultado) {
    registrarLog("Admin: Penalización #$penalizacionId perdonada", 'info');
    respuestaJSON(['exito' => true, 'mensaje' => 'Penalización perdonada']);
} else {
    respuestaJSON(['exito' => false, 'mensaje' => 'Error'], 500);
}