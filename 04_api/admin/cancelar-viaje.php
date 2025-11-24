<?php
require_once '../../01_configuracion/config.php';

header('Content-Type: application/json');

if (!estaLogueado() || !esAdmin()) {
    respuestaJSON(['exito' => false, 'mensaje' => 'No autorizado'], 401);
}

$datos = json_decode(file_get_contents('php://input'), true);
$viajeId = $datos['viaje_id'] ?? 0;

$bd = BaseDatos::obtenerInstancia();

try {
    $bd->obtenerConexion()->beginTransaction();
    
    // Cancelar viaje
    $sql = "UPDATE viajes SET estado = 'cancelado' WHERE id = ?";
    $bd->ejecutar($sql, [$viajeId]);
    
    // Cancelar reservas
    $sql = "UPDATE reservas SET estado = 'cancelada' WHERE viaje_id = ?";
    $bd->ejecutar($sql, [$viajeId]);
    
    $bd->obtenerConexion()->commit();
    
    registrarLog("Admin: Viaje #$viajeId cancelado", 'warning');
    respuestaJSON(['exito' => true, 'mensaje' => 'Viaje cancelado correctamente']);
    
} catch (Exception $e) {
    $bd->obtenerConexion()->rollBack();
    respuestaJSON(['exito' => false, 'mensaje' => 'Error al cancelar'], 500);
}