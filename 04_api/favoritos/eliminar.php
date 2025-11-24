<?php
require_once '../../01_configuracion/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respuestaJSON(['exito' => false, 'mensaje' => 'Método no permitido'], 405);
}

if (!estaLogueado()) {
    respuestaJSON(['exito' => false, 'mensaje' => 'No autenticado'], 401);
}

$datos = json_decode(file_get_contents('php://input'), true);
$viajeId = $datos['viaje_id'] ?? 0;

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

$sql = "DELETE FROM favoritos WHERE viaje_id = ? AND pasajero_id = ?";
$resultado = $bd->ejecutar($sql, [$viajeId, $usuario['id']]);

if ($resultado) {
    registrarLog("Favorito eliminado - Viaje: $viajeId - Usuario: {$usuario['id']}", 'info');
    respuestaJSON(['exito' => true, 'mensaje' => 'Favorito eliminado']);
} else {
    respuestaJSON(['exito' => false, 'mensaje' => 'Error al eliminar'], 500);
}