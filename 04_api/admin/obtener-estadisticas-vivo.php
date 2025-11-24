<?php
/**
 * API: Obtener Estadísticas en Tiempo Real
 * Dashboard de monitoreo en vivo
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'mensaje' => 'No autorizado']);
    exit;
}

try {
    $bd = BaseDatos::obtenerInstancia();
    
    // Viajes activos hoy
    $sqlViajesActivos = "SELECT COUNT(*) as total 
                         FROM viajes 
                         WHERE estado IN ('activo', 'en_curso') 
                         AND DATE(fecha_viaje) = CURDATE()";
    $viajesActivos = $bd->obtenerUno($sqlViajesActivos)['total'];
    
    // Pasajeros en viaje
    $sqlPasajerosViaje = "SELECT SUM(r.cantidad_asientos) as total
                          FROM reservas r
                          INNER JOIN viajes v ON r.viaje_id = v.id
                          WHERE r.estado = 'confirmada'
                          AND v.estado = 'en_curso'";
    $pasajerosViaje = $bd->obtenerUno($sqlPasajerosViaje)['total'] ?? 0;
    
    // Conductores online (actualizados en últimos 5 minutos)
    $sqlConductoresOnline = "SELECT COUNT(DISTINCT v.conductor_id) as total
                             FROM viajes v
                             WHERE v.estado IN ('activo', 'en_curso')
                             AND v.ultima_actualizacion >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)";
    $conductoresOnline = $bd->obtenerUno($sqlConductoresOnline)['total'];
    
    // Reservas pendientes de confirmación
    $sqlReservasPendientes = "SELECT COUNT(*) as total 
                              FROM reservas 
                              WHERE estado = 'pendiente'";
    $reservasPendientes = $bd->obtenerUno($sqlReservasPendientes)['total'];
    
    // Ingresos del día
    $sqlIngresosDia = "SELECT SUM(precio_total) as total
                       FROM reservas
                       WHERE estado IN ('confirmada', 'completada')
                       AND DATE(fecha_reserva) = CURDATE()";
    $ingresosDia = $bd->obtenerUno($sqlIngresosDia)['total'] ?? 0;
    
    // Viajes completados hoy
    $sqlViajesCompletados = "SELECT COUNT(*) as total
                             FROM viajes
                             WHERE estado = 'completado'
                             AND DATE(fecha_viaje) = CURDATE()";
    $viajesCompletados = $bd->obtenerUno($sqlViajesCompletados)['total'];
    
    // Nuevos usuarios hoy
    $sqlNuevosUsuarios = "SELECT COUNT(*) as total
                          FROM usuarios
                          WHERE DATE(fecha_registro) = CURDATE()";
    $nuevosUsuarios = $bd->obtenerUno($sqlNuevosUsuarios)['total'];
    
    // Alertas activas
    $sqlAlertas = "SELECT COUNT(*) as total
                   FROM alertas
                   WHERE fecha_creacion >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
                   AND leida = 0";
    $alertasActivas = $bd->obtenerUno($sqlAlertas)['total'];
    
    echo json_encode([
        'success' => true,
        'viajes_activos_hoy' => (int) $viajesActivos,
        'pasajeros_en_viaje' => (int) $pasajerosViaje,
        'conductores_online' => (int) $conductoresOnline,
        'reservas_pendientes' => (int) $reservasPendientes,
        'ingresos_dia' => (float) $ingresosDia,
        'viajes_completados' => (int) $viajesCompletados,
        'nuevos_usuarios' => (int) $nuevosUsuarios,
        'alertas_activas' => (int) $alertasActivas,
        'ultima_actualizacion' => date('Y-m-d H:i:s'),
        'timestamp' => time()
    ]);
    
} catch (Exception $e) {
    registrarLog("Error en obtener-estadisticas-vivo.php: " . $e->getMessage(), 'error');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'mensaje' => 'Error al obtener estadísticas'
    ]);
}