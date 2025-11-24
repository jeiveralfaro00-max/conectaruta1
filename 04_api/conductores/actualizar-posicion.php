<?php
/**
 * API para actualizar la posición GPS del conductor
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

if (!$data || !isset($data['latitud']) || !isset($data['longitud'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Datos de posición incompletos']);
    exit;
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

try {
    // Actualizar posición del conductor
    $sql = "UPDATE usuarios SET
                latitud = ?,
                longitud = ?,
                ultima_ubicacion = NOW(),
                en_linea = 1
             WHERE id = ?";

    $bd->ejecutar($sql, [
        $data['latitud'],
        $data['longitud'],
        $usuario['id']
    ]);

    // Si tiene un viaje activo, actualizar también la posición del viaje
    if (isset($data['velocidad']) && $data['velocidad'] > 0) {
        $sql_viaje = "SELECT id FROM viajes
                     WHERE conductor_id = ?
                     AND estado = 'en_curso'
                     AND DATE(fecha_viaje) = CURDATE()";

        $viaje_activo = $bd->obtenerUno($sql_viaje, [$usuario['id']]);

        if ($viaje_activo) {
            // Actualizar posición del viaje
            $sql_update_viaje = "UPDATE viajes SET
                                   ultima_posicion_lat = ?,
                                   ultima_posicion_lng = ?,
                                   velocidad_actual = ?,
                                   ultima_actualizacion_gps = NOW()
                                 WHERE id = ?";

            $bd->ejecutar($sql_update_viaje, [
                $data['latitud'],
                $data['longitud'],
                $data['velocidad'] ?? 0,
                $viaje_activo['id']
            ]);
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Posición actualizada correctamente'
    ]);

} catch (Exception $e) {
    registrarLog("Error actualizando posición GPS: " . $e->getMessage(), 'error');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al actualizar la posición']);
}