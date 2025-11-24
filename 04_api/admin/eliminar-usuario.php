<?php
require_once '../../01_configuracion/config.php';

header('Content-Type: application/json');

if (!estaLogueado() || !esAdmin()) {
    respuestaJSON(['exito' => false, 'mensaje' => 'No autorizado'], 401);
}

$datos = json_decode(file_get_contents('php://input'), true);
$usuarioId = $datos['usuario_id'] ?? 0;

$bd = BaseDatos::obtenerInstancia();

// No permitir eliminar al admin actual
$usuarioActual = obtenerUsuarioActual();
if ($usuarioId == $usuarioActual['id']) {
    respuestaJSON(['exito' => false, 'mensaje' => 'No puedes eliminarte a ti mismo'], 400);
}

$sql = "DELETE FROM usuarios WHERE id = ?";
$resultado = $bd->ejecutar($sql, [$usuarioId]);

if ($resultado) {
    registrarLog("Admin: Usuario #$usuarioId eliminado", 'warning');
    respuestaJSON(['exito' => true, 'mensaje' => 'Usuario eliminado correctamente']);
} else {
    respuestaJSON(['exito' => false, 'mensaje' => 'Error al eliminar'], 500);
}