<?php
require_once '../../01_configuracion/config.php';
header('Content-Type: application/json');

if (!estaLogueado() || !esAdmin()) {
    respuestaJSON(['exito' => false, 'mensaje' => 'No autorizado'], 401);
}

$datos = json_decode(file_get_contents('php://input'), true);
$conductorId = $datos['conductor_id'] ?? 0;

$bd = BaseDatos::obtenerInstancia();
$sql = "UPDATE usuarios SET verificado = 1 WHERE id = ? AND tipo_usuario = 'conductor'";
$resultado = $bd->ejecutar($sql, [$conductorId]);

if ($resultado) {
    registrarLog("Admin: Conductor #$conductorId verificado", 'info');
    respuestaJSON(['exito' => true, 'mensaje' => 'Conductor verificado']);
} else {
    respuestaJSON(['exito' => false, 'mensaje' => 'Error'], 500);
}