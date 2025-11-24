<?php
/**
 * API para iniciar un viaje y activar seguimiento GPS
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esConductor()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso no autorizado']);
    exit;
}

// Obtener datos JSON
$json_data = file_get_contents('php://input');
$data = json_decode($json_data, true);

if (!$data || !isset($data['viaje_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de viaje requerido']);
    exit;
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

try {
    // Verificar que el viaje pertenezca al conductor
    $sql_verificar = "SELECT id, estado, fecha_viaje FROM viajes
                    WHERE id = ? AND conductor_id = ?";
    $viaje = $bd->obtenerUno($sql_verificar, [$data['viaje_id'], $usuario['id']]);

    if (!$viaje) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Viaje no encontrado']);
        exit;
    }

    if ($viaje['estado'] !== 'activo') {
        echo json_encode(['success' => false, 'message' => 'El viaje ya está en curso o finalizado']);
        exit;
    }

    if ($viaje['fecha_viaje'] != date('Y-m-d')) {
        echo json_encode(['success' => false, 'message' => 'Solo puedes iniciar viajes del día de hoy']);
        exit;
    }

    // Iniciar el viaje
    $sql_iniciar = "UPDATE viajes SET
                      estado = 'en_curso',
                      hora_inicio_real = NOW(),
                      conductor_latitud = (SELECT latitud FROM usuarios WHERE id = ?),
                      conductor_longitud = (SELECT longitud FROM usuarios WHERE id = ?)
                   WHERE id = ?";

    $bd->ejecutar($sql_iniciar, [$usuario['id'], $usuario['id'], $data['viaje_id']]);

    // Actualizar estado del conductor a en línea
    $sql_conductor = "UPDATE usuarios SET en_linea = 1 WHERE id = ?";
    $bd->ejecutar($sql_conductor, [$usuario['id']]);

    // Crear evento en el log
    registrarLog("Viaje {$data['viaje_id']} iniciado por conductor {$usuario['id']}", 'info');

    echo json_encode([
        'success' => true,
        'message' => 'Viaje iniciado correctamente',
        'viaje_id' => $data['viaje_id']
    ]);

} catch (Exception $e) {
    registrarLog("Error iniciando viaje: " . $e->getMessage(), 'error');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al iniciar el viaje']);
}