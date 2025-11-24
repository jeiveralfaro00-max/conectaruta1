<?php
require_once '../../01_configuracion/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respuestaJSON(['exito' => false, 'mensaje' => 'Método no permitido'], 405);
}

if (!estaLogueado() || !esConductor()) {
    respuestaJSON(['exito' => false, 'mensaje' => 'No autorizado'], 401);
}

$datos = json_decode(file_get_contents('php://input'), true);
$vehiculoId = $datos['vehiculo_id'] ?? 0;
$nuevoEstado = $datos['estado'] ?? '';

if (!in_array($nuevoEstado, ['activo', 'inactivo'])) {
    respuestaJSON(['exito' => false, 'mensaje' => 'Estado inválido'], 400);
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// Verificar que el vehículo sea del conductor
$sql = "SELECT * FROM vehiculos WHERE id = ? AND conductor_id = ?";
$vehiculo = $bd->obtenerUno($sql, [$vehiculoId, $usuario['id']]);

if (!$vehiculo) {
    respuestaJSON(['exito' => false, 'mensaje' => 'Vehículo no encontrado'], 404);
}

// Actualizar estado
$sqlActualizar = "UPDATE vehiculos SET estado = ? WHERE id = ?";
$resultado = $bd->ejecutar($sqlActualizar, [$nuevoEstado, $vehiculoId]);

if ($resultado) {
    registrarLog("Vehículo $nuevoEstado - ID: $vehiculoId - Conductor: {$usuario['id']}", 'info');
    respuestaJSON(['exito' => true, 'mensaje' => "Vehículo $nuevoEstado exitosamente"]);
} else {
    respuestaJSON(['exito' => false, 'mensaje' => 'Error al cambiar el estado'], 500);
}