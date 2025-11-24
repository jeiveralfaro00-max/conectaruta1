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
$viajeId = $datos['viaje_id'] ?? 0;

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// Verificar que el viaje sea del conductor
$sql = "SELECT * FROM viajes WHERE id = ? AND conductor_id = ?";
$viaje = $bd->obtenerUno($sql, [$viajeId, $usuario['id']]);

if (!$viaje) {
    respuestaJSON(['exito' => false, 'mensaje' => 'Viaje no encontrado'], 404);
}

if ($viaje['estado'] !== 'activo') {
    respuestaJSON(['exito' => false, 'mensaje' => 'El viaje no se puede cancelar'], 400);
}

try {
    $bd->obtenerConexion()->beginTransaction();
    
    // Cancelar el viaje
    $sqlCancelar = "UPDATE viajes SET estado = 'cancelado' WHERE id = ?";
    $bd->ejecutar($sqlCancelar, [$viajeId]);
    
    // Cancelar todas las reservas
    $sqlCancelarReservas = "UPDATE reservas SET estado = 'cancelada' WHERE viaje_id = ?";
    $bd->ejecutar($sqlCancelarReservas, [$viajeId]);
    
    $bd->obtenerConexion()->commit();
    
    registrarLog("Viaje cancelado - ID: $viajeId - Conductor: {$usuario['id']}", 'info');
    
    respuestaJSON(['exito' => true, 'mensaje' => 'Viaje cancelado exitosamente']);
    
} catch (Exception $e) {
    $bd->obtenerConexion()->rollBack();
    registrarLog("Error al cancelar viaje: " . $e->getMessage(), 'error');
    respuestaJSON(['exito' => false, 'mensaje' => 'Error al cancelar el viaje'], 500);
}