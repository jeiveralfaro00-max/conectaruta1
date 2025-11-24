<?php
require_once '../../01_configuracion/config.php';

header('Content-Type: application/json');

if (!estaLogueado() || !esAdmin()) {
    respuestaJSON(['exito' => false, 'mensaje' => 'No autorizado'], 401);
}

$datos = json_decode(file_get_contents('php://input'), true);
$usuarioId = $datos['usuario_id'] ?? 0;
$nuevoEstado = $datos['estado'] ?? '';

if (!in_array($nuevoEstado, ['activo', 'inactivo', 'bloqueado'])) {
    respuestaJSON(['exito' => false, 'mensaje' => 'Estado inválido'], 400);
}

$bd = BaseDatos::obtenerInstancia();
$sql = "UPDATE usuarios SET estado = ? WHERE id = ?";
$resultado = $bd->ejecutar($sql, [$nuevoEstado, $usuarioId]);

if ($resultado) {
    registrarLog("Admin: Estado de usuario #$usuarioId cambiado a $nuevoEstado", 'info');
    respuestaJSON(['exito' => true, 'mensaje' => 'Estado actualizado correctamente']);
} else {
    respuestaJSON(['exito' => false, 'mensaje' => 'Error al actualizar'], 500);
}