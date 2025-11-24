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
    respuestaJSON(['exito' => false, 'mensaje' => 'El viaje no se puede completar'], 400);
}

try {
    $bd->obtenerConexion()->beginTransaction();
    
    // Completar el viaje
    $sqlCompletar = "UPDATE viajes SET estado = 'completado' WHERE id = ?";
    $bd->ejecutar($sqlCompletar, [$viajeId]);
    
    // Completar todas las reservas confirmadas
    $sqlCompletarReservas = "UPDATE reservas SET estado = 'completada' 
                             WHERE viaje_id = ? AND estado = 'confirmada'";
    $bd->ejecutar($sqlCompletarReservas, [$viajeId]);
    
    $bd->obtenerConexion()->commit();
    
    registrarLog("Viaje completado - ID: $viajeId - Conductor: {$usuario['id']}", 'info');
    
    respuestaJSON(['exito' => true, 'mensaje' => 'Viaje completado exitosamente']);
    
} catch (Exception $e) {
    $bd->obtenerConexion()->rollBack();
    registrarLog("Error al completar viaje: " . $e->getMessage(), 'error');
    respuestaJSON(['exito' => false, 'mensaje' => 'Error al completar el viaje'], 500);
}