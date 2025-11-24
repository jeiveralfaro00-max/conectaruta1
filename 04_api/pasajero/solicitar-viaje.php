<?php
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Verificar que el usuario esté logueado y sea pasajero
if (!estaLogueado() || !esPasajero()) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

// Obtener datos del request
$datos = json_decode(file_get_contents('php://input'), true);

if (!$datos) {
    http_response_code(400);
    echo json_encode(['error' => 'Datos inválidos']);
    exit;
}

// Validar campos requeridos
$camposRequeridos = ['conductor_id', 'origen_lat', 'origen_lng', 'destino_lat', 'destino_lng', 'origen_direccion', 'destino_direccion', 'tarifa'];
foreach ($camposRequeridos as $campo) {
    if (!isset($datos[$campo]) || empty($datos[$campo])) {
        http_response_code(400);
        echo json_encode(['error' => "El campo $campo es requerido"]);
        exit;
    }
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

try {
    // Iniciar transacción
    $bd->beginTransaction();

    // 1. Verificar que el conductor esté disponible
    $sqlVerificarConductor = "SELECT id, estado FROM usuarios WHERE id = ? AND tipo_usuario = 'conductor' AND estado = 'activo'";
    $conductor = $bd->obtenerFila($sqlVerificarConductor, [$datos['conductor_id']]);

    if (!$conductor) {
        throw new Exception('Conductor no encontrado o no disponible');
    }

    // 2. Crear el viaje en la tabla viajes
    $sqlCrearViaje = "INSERT INTO viajes (
        conductor_id,
        origen,
        destino,
        lat,
        lng,
        fecha_viaje,
        hora_salida,
        asientos_disponibles,
        precio_por_asiento,
        estado,
        creado_en
    ) VALUES (?, ?, ?, ?, ?, CURDATE(), CURTIME(), 1, ?, 'solicitado', NOW())";

    $bd->ejecutar($sqlCrearViaje, [
        $datos['conductor_id'],
        $datos['origen_direccion'],
        $datos['destino_direccion'],
        $datos['origen_lat'],
        $datos['origen_lng'],
        $datos['tarifa']
    ]);

    $viajeId = $bd->lastInsertId();

    // 3. Crear la reserva para el pasajero
    $sqlCrearReserva = "INSERT INTO reservas (
        viaje_id,
        pasajero_id,
        asientos,
        precio_total,
        metodo_pago,
        punto_encuentro,
        estado,
        fecha_reserva
    ) VALUES (?, ?, 1, ?, 'efectivo', ?, 'pendiente', NOW())";

    $bd->ejecutar($sqlCrearReserva, [
        $viajeId,
        $usuario['id'],
        $datos['tarifa'],
        $datos['origen_direccion']
    ]);

    $reservaId = $bd->lastInsertId();

    // 4. Crear notificación para el conductor
    $sqlNotificacion = "INSERT INTO notificaciones (
        usuario_id,
        tipo,
        titulo,
        mensaje,
        datos_adicionales,
        creado_en
    ) VALUES (?, 'solicitud_viaje', ?, ?, ?, NOW())";

    $mensajeConductor = sprintf(
        'Nuevo viaje solicitado desde %s hacia %s. Tarifa: $%s',
        substr($datos['origen_direccion'], 0, 30),
        substr($datos['destino_direccion'], 0, 30),
        number_format($datos['tarifa'], 0, '.', ',')
    );

    $datosNotificacion = json_encode([
        'viaje_id' => $viajeId,
        'reserva_id' => $reservaId,
        'pasajero_id' => $usuario['id'],
        'pasajero_nombre' => $usuario['nombre'],
        'origen' => $datos['origen_direccion'],
        'destino' => $datos['destino_direccion'],
        'tarifa' => $datos['tarifa']
    ]);

    $bd->ejecutar($sqlNotificacion, [
        $datos['conductor_id'],
        'Solicitud de Viaje',
        $mensajeConductor,
        $datosNotificacion
    ]);

    // 5. Actualizar estado del conductor a 'ocupado'
    $sqlActualizarConductor = "UPDATE usuarios SET estado = 'ocupado' WHERE id = ?";
    $bd->ejecutar($sqlActualizarConductor, [$datos['conductor_id']]);

    // Confirmar transacción
    $bd->commit();

    // Enviar respuesta exitosa
    echo json_encode([
        'success' => true,
        'viaje_id' => $viajeId,
        'reserva_id' => $reservaId,
        'mensaje' => 'Viaje solicitado exitosamente. Esperando respuesta del conductor.',
        'conductor' => [
            'id' => $datos['conductor_id'],
            'nombre' => $datos['conductor_nombre'] ?? 'Conductor'
        ]
    ]);

} catch (Exception $e) {
    // Revertir transacción en caso de error
    $bd->rollback();

    error_log("Error en solicitar-viaje.php: " . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'error' => 'Error al procesar la solicitud: ' . $e->getMessage()
    ]);
}
?>