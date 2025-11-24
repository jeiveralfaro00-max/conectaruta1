<?php
/**
 * Webhook ePayco - ConectaRuta
 * Recibe notificaciones de pagos de ePayco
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

// Decodificar el payload
$event = json_decode($input, true);

if (!$event || !isset($event['event'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Evento no especificado']);
    exit;
}

// Validar firma de ePayco
$epayco_public_key = getenv('EPAYCO_PUBLIC_KEY') ?? '';
$epayco_integrity_secret = getenv('EPAYCO_INTEGRITY_SECRET') ?? '';

$signature = $event['signature']['signature'] ?? '';
$payload_string = $event['signature']['string'] ?? '';

$expected_signature = hash_hmac('sha256', $payload_string, $epayco_integrity_secret);

// Logging mejorado para depuración
function logWebhook($message, $level = 'info') {
    // Guardar en log general
    registrarLog("Webhook ePayco: $message", $level);

    // También imprimir para depuración (solo en desarrollo)
    if (ENTORNO === 'development') {
        error_log("[$level] Webhook ePayco: " . date('Y-m-d H:i:s') . " - " . $message);
    }
}

if (!hash_equals($expected_signature, $signature)) {
    http_response_code(401);
    echo json_encode(['error' => 'Firma inválida']);
    logWebhook("Firma inválida - Payload: " . substr($payload_string, 0, 100) . "...", 'error');
    exit;
}

// Validar que el evento sea soportado
$eventos_soportados = ['payment.created', 'payment.updated', 'payment.rejected'];

if (!in_array($event['event'], $eventos_soportados)) {
    http_response_code(400);
    echo json_encode(['error' => 'Evento no soportado']);
    logWebhook("Evento no soportado: " . $event['event'], 'error');
    exit;
}

// Procesar eventos
switch ($event['event']) {
    case 'payment.created':
        // Pago creado - no requiere acción adicional
        logWebhook("Pago creado - Evento recibido: " . json_encode($event), 'info');
        break;

    case 'payment.updated':
        // Pago actualizado - no requiere acción adicional
        logWebhook("Pago actualizado - Evento recibido: " . json_encode($event), 'info');
        break;

    case 'payment.rejected':
        // Pago rechazado - no requiere acción adicional
        logWebhook("Pago rechazado - Evento recibido: " . json_encode($event), 'warning');
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Evento no manejado']);
        logWebhook("Evento no manejado: " . $event['event'], 'error');
        break;
}

// Procesar eventos
switch ($event['event']) {
    case 'payment.updated':
        // Pago actualizado - no requiere acción adicional
        registrarLog("Webhook ePayco: Pago actualizado - ID: " . ($event['data']['id'] ?? 'N/A'), 'info');
        echo json_encode(['status' => 'ok']);
        break;

    case 'payment.created':
        // Nuevo pago creado
        $payment_data = $event['data'] ?? [];
        $payment_id = $payment_data['id'];
        $payment_status = $payment_data['status'];
        $amount = $payment_data['amount_in_cents'] ?? 0;
        $currency = $payment_data['currency'] ?? 'COP';

        // Convertir centavos a pesos
        $amount_cop = $amount / 100;

        // Actualizar en base de datos
        try {
            $db = BaseDatos::obtenerInstancia();

            // Actualizar estado del pago
            $sql = "UPDATE pagos SET
                        estado = ?,
                        fecha_actualizacion = NOW()
                     WHERE id = ?";
            $db->ejecutar($sql, [$payment_status, $payment_id]);

            // Actualizar reserva si existe
            $sql = "SELECT reserva_id FROM pagos WHERE id = ?";
            $reserva = $db->obtenerUno($sql, [$payment_id]);

            if ($reserva && $payment_status === 'APPROVED') {
                $sql = "UPDATE reservas SET
                            estado = 'pagada',
                            fecha_pago = NOW()
                         WHERE id = ?";
                $db->ejecutar($sql, [$reserva['reserva_id']]);
            }

            // Actualizar viaje si existe
            $sql = "SELECT viaje_id FROM reservas WHERE id = ?";
            $viaje = $db->obtenerUno($sql, [$reserva['reserva_id']]);

            if ($viaje && $payment_status === 'APPROVED') {
                $sql = "UPDATE viajes SET
                            estado = 'pagado',
                            fecha_pago = NOW()
                         WHERE id = ?";
                $db->ejecutar($sql, [$viaje['viaje_id']]);
            }

            // Registrar en logs
            registrarLog("Webhook ePayco: Pago creado - ID: $payment_id, Estado: $payment_status, Monto: $amount_cop", 'info');

            echo json_encode([
                'status' => 'ok',
                'message' => 'Pago procesado exitosamente'
            ]);

        } catch (Exception $e) {
            registrarLog("Error procesando webhook ePayco: " . $e->getMessage(), 'error');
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

            // Actualizar estado del pago
            $sql = "UPDATE pagos SET
                        estado = 'rechazado',
                        fecha_actualizacion = NOW()
                     WHERE id = ?";
            $db->ejecutar($sql, ['rechazado', $payment_id]);

            // Actualizar reserva si existe
            $sql = "SELECT reserva_id FROM pagos WHERE id = ?";
            $reserva = $db->obtenerUno($sql, [$payment_id]);

            if ($reserva) {
                $sql = "UPDATE reservas SET
                            estado = 'cancelada'
                         WHERE id = ?";
                $db->ejecutar($sql, [$reserva['reserva_id']]);
            }

            // Actualizar viaje si existe
            $sql = "SELECT viaje_id FROM reservas WHERE id = ?";
            $viaje = $db->obtenerUno($sql, [$reserva['reserva_id']]);

            if ($viaje) {
                $sql = "UPDATE viajes SET
                            estado = 'cancelado'
                         WHERE id = ?";
                $db->ejecutar($sql, [$viaje['viaje_id']]);
            }

            // Registrar en logs
            registrarLog("Webhook ePayco: Pago rechazado - ID: $payment_id, Motivo: " . ($payment_data['decline_code'] ?? 'Desconocido'), 'warning');

            echo json_encode([
                'status' => 'ok',
                'message' => 'Pago rechazado'
            ]);

        } catch (Exception $e) {
            registrarLog("Error procesando webhook ePayco: " . $e->getMessage(), 'error');
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Error procesando el rechazo'
            ]);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Evento no soportado'
        ]);
        break;
}
?>