<?php
/**
 * API: Completar Viaje - Administrador
 * Ruta: 04_api/admin/completar-viaje.php
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar autenticación y permisos
if (!estaLogueado() || !esAdmin()) {
    http_response_code(403);
    echo json_encode([
        'exito' => false,
        'mensaje' => 'No tienes permisos para realizar esta acción'
    ]);
    exit;
}

// Verificar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'exito' => false,
        'mensaje' => 'Método no permitido'
    ]);
    exit;
}

// Obtener datos JSON
$json = file_get_contents('php://input');
$datos = json_decode($json, true);

if (!isset($datos['viaje_id'])) {
    http_response_code(400);
    echo json_encode([
        'exito' => false,
        'mensaje' => 'Datos incompletos'
    ]);
    exit;
}

$viajeId = (int)$datos['viaje_id'];
$bd = BaseDatos::obtenerInstancia();

try {
    // Verificar que el viaje existe y está activo
    $sqlViaje = "SELECT * FROM viajes WHERE id = ? AND estado = 'activo'";
    $viaje = $bd->obtenerUno($sqlViaje, [$viajeId]);
    
    if (!$viaje) {
        echo json_encode([
            'exito' => false,
            'mensaje' => 'El viaje no existe o no está activo'
        ]);
        exit;
    }
    
    // Iniciar transacción
    $bd->obtenerConexion()->beginTransaction();
    
    // Marcar el viaje como completado
    $sqlActualizar = "UPDATE viajes SET estado = 'completado' WHERE id = ?";
    $bd->ejecutar($sqlActualizar, [$viajeId]);
    
    // Marcar todas las reservas confirmadas como completadas
    $sqlReservas = "UPDATE reservas SET estado = 'completada' 
                    WHERE viaje_id = ? AND estado = 'confirmada'";
    $bd->ejecutar($sqlReservas, [$viajeId]);
    
    // Confirmar transacción
    $bd->obtenerConexion()->commit();
    
    // Registrar en log
    registrarLog("Admin completó viaje #$viajeId", 'info');
    
    echo json_encode([
        'exito' => true,
        'mensaje' => 'Viaje marcado como completado exitosamente'
    ]);
    
} catch (Exception $e) {
    // Revertir transacción en caso de error
    if ($bd->obtenerConexion()->inTransaction()) {
        $bd->obtenerConexion()->rollBack();
    }
    
    registrarLog("Error al completar viaje #$viajeId: " . $e->getMessage(), 'error');
    
    http_response_code(500);
    echo json_encode([
        'exito' => false,
        'mensaje' => 'Error al completar el viaje: ' . $e->getMessage()
    ]);
}