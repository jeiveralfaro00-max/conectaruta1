<?php
/**
 * Webhook PlaceToPay - ConectaRuta
 * Recibe notificaciones de PlaceToPay
 */

require_once __DIR__ . '/../01_configuracion/config.php';

header('Content-Type: application/json');

// Solo aceptar peticiones POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Obtener el payload
$input = file_get_contents('php://input');

if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'No payload recibido']);
    exit;
}

$event = json_decode($input, true);

if (!$event || !isset($event['event'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Evento no especificado']);
    exit;
}

// Validar firma
$placetopay_secret_key = getenv('PLACETOPAY_SECRET_KEY') ?? '';
$placetopay_secret = getenv('PLACETOPAY_SECRET') ?? '';

$signature = $event['signature']['signature'] ?? '';
$payload_string = $event['signature']['string'] ?? '';

$expected_signature = hash_hmac('sha256', $payload_string, $placetopay_secret_key);

if (!hash_equals($expected_signature, $signature)) {
    http_response_code(401);
    echo json_encode(['error' => 'Firma inválida']);
    registrarLog("Webhook PlaceToPay: Firma inválida", 'error');
    exit;
}

// Procesar eventos
switch ($event['event']) {
    case 'payment.updated':
        // Pago actualizado - no requiere acción adicional
        registrarLog("Webhook PlaceToPay: Pago actualizado - ID: " . ($event['data']['id'] ?? 'N/A'), 'info');
        echo json_encode(['status' => 'ok']);
        break;

    case 'payment.created':
        // Nuevo pago creado
        $payment_data = $event['data'] ?? [];

        if (!isset($payment_data['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Datos de pago incompletos']);
            exit;
        }

        try {
            $db = BaseDatos::obtenerInstancia();

            $payment_id = $payment_data['id'];
            $payment_status = $payment_data['status'];
            $amount_in_cents = $payment_data['amount_in_cents'] ?? 0;
            $currency = $payment_data['currency'] ?? 'COP';
            $reference = $payment_data['reference'] ?? '';
            $payment_method = $payment_data['payment_method'] ?? [];

            // Crear registro del pago
            $sql = "INSERT INTO pagos
                    (viaje_id, pasarela, monto, estado, fecha_creacion, fecha_actualizacion, metodo_pago, referencia, datos_pago)
                    VALUES (?, ?, ?, ?, 'pendiente', NOW(), NOW(), ?, ?, ?)";

            $db->ejecutar($sql, [
                $payment_id,
                $payment_status,
                $amount_in_cents,
                $currency,
                $reference,
                json_encode($payment_method)
            ]);

            // Obtener información del pago para actualizar
            $sql = "SELECT p.*, v.origen, v.destino, u.nombre as pasajero_nombre
                     FROM pagos p
                     INNER JOIN reservas r ON p.reserva_id = r.id
                     INNER JOIN viajes v ON r.viaje_id = v.id
                     INNER JOIN usuarios u ON r.pasajero_id = u.id
                     WHERE p.id = ?";

            $pago_info = $db->obtenerUno($sql, [$payment_id]);

            if ($pago_info) {
                // Actualizar estado del pago a aprobado
                if ($payment_status === 'APPROVED') {
                    $sql_update = "UPDATE pagos SET
                                    estado = 'completado',
                                    fecha_actualizacion = NOW()
                                   WHERE id = ?";
                    $db->ejecutar($sql_update, [$payment_id]);

                    // Actualizar reserva
                    $sql_update_reserva = "UPDATE reservas SET
                                        estado = 'pagada'
                                       WHERE id = ?";
                    $db->ejecutar($sql_update_reserva, [$pago_info['reserva_id']]);

                    // Actualizar viaje
                    $sql_update_viaje = "UPDATE viajes SET
                                        estado = 'pagado'
                                       WHERE id = ?";
                    $db->ejecutar($sql_update_viaje, [$pago_info['viaje_id']]);

                    registrarLog("Pago PlaceToPay aprobado - ID: $payment_id, Monto: $amount_in_cents, Referencia: $reference", 'info');

                    echo json_encode([
                        'status' => 'ok',
                        'message' => 'Pago procesado exitosamente'
                    ]);

                } else {
                    registrarLog("Pago PlaceToPay recibido con estado: $payment_status", 'info');
                }

                echo json_encode([
                    'status' => 'ok',
                    'message' => 'Pago recibido'
                ]);

            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Pago no encontrado']);
                exit;
            }

        } catch (Exception $e) {
            registrarLog("Error procesando webhook PlaceToPay: " . $e->getMessage(), 'error');
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Error procesando el pago'
            ]);
        }
        break;

    case 'payment.rejected':
        // Pago rechazado
        $payment_data = $event['data'] ?? [];
        $payment_id = $payment_data['id'] ?? '';

        try {
            $db = BaseDatos::obtenerInstancia();

            // Actualizar estado del pago a rechazado
            $sql = "UPDATE pagos SET
                        estado = 'rechazado',
                        fecha_actualizacion = NOW(),
                        motivo_rechazo = ?
                       WHERE id = ?";
            $db->ejecutar($sql, ['rechazado', $payment_id]);

            // Actualizar reserva si existe
            $sql = "SELECT reserva_id FROM pagos WHERE id = ?";
            $reserva = $db->obtenerUno($sql, [$payment_id]);

            if ($reserva) {
                $sql_update_reserva = "UPDATE reservas SET
                                    estado = 'cancelada'
                                       WHERE id = ?";
                $db->ejecutar($sql_update_reserva, [$reserva['reserva_id']]);
            }

            // Actualizar viaje si existe
            $sql = "SELECT viaje_id FROM reservas WHERE id = ?";
            $viaje = $db->obtenerUno($sql, [$reserva['reserva_id']]);

            if ($viaje) {
                $sql_update_viaje = "UPDATE viajes SET
                                    estado = 'cancelado'
                                       WHERE id = ?";
                $db->ejecutar($sql_update_viaje, [$viaje['viaje_id']]);
            }

            registrarLog("Pago PlaceToPay rechazado - ID: $payment_id, Motivo: " . ($payment_data['decline_code'] ?? 'Desconocido'), 'warning');

            echo json_encode([
                'status' => 'ok',
                'message' => 'Pago rechazado'
            ]);

        } catch (Exception $e) {
            registrarLog("Error procesando webhook PlaceToPay: " . $e->getMessage(), 'error');
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Error procesando el rechazo'
            ]);
        }
        break;

    default:
        registrarLog("Webhook PlaceToPay: Evento no manejado - " . $event['event'], 'warning');
        echo json_encode([
            'status' => 'error',
            'message' => 'Evento no soportado'
        ]);
        break;
}
?>