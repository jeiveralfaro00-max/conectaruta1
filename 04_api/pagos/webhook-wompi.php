<?php
/**
 * Webhook Wompi - ConectaRuta
 * Recibe notificaciones de pagos de Wompi
 */

require_once __DIR__ . '/../01_configuracion/config.php';

// Solo aceptar peticiones POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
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

// Validar firma de Wompi
$wompi_public_key = getenv('WOMPI_PUBLIC_KEY') ?? '';
$wompi_integrity_secret = getenv('WOMPI_INTEGRITY_SECRET') ?? '';

if (empty($wompi_public_key) || empty($wompi_integrity_secret)) {
    registrarLog('Webhook Wompi: Keys no configuradas', 'error');
    http_response_code(500);
    echo json_encode(['error' => 'Configuración incompleta']);
    exit;
}

// Validar firma
$signature = $event['signature']['signature'] ?? '';
$payload_string = $event['signature']['string'] ?? '';

$expected_signature = hash_hmac('sha256', $payload_string, $wompi_integrity_secret);

if (!hash_equals($expected_signature, $signature)) {
    http_response_code(401);
    echo json_encode(['error' => 'Firma inválida']);
    registrarLog("Webhook Wompi: Firma inválida", 'error');
    exit;
}

// Procesar eventos
switch ($event['event']) {
    case 'transaction.updated':
        $transaction_data = $event['data']['transaction'] ?? [];

        if (isset($transaction_data['status']) && $transaction_data['status'] === 'APPROVED') {
            // Pago aprobado
            $pago_id = $transaction_data['id'] ?? '';
            $monto = $transaction_data['amount_in_cents'] / 100; // Convertir de centavos a pesos
            $referencia = $transaction_data['reference'] ?? '';
            $metodo_pago = '';

            // Determinar método de pago según la referencia
            if (strpos(strtolower($referencia), 'wompi') !== false) {
                $metodo_pago = 'wompi';
            } elseif (strpos(strtolower($referencia), 'epayco') !== false) {
                $metodo_pago = 'epayco';
            } elseif (strpos(strtolower($referencia), 'placetopay') !== false) {
                $metodo_pago = 'placetopay';
            }

            // Actualizar base de datos
            try {
                $db = BaseDatos::obtenerInstancia();

                // Actualizar estado del pago
                $sql = "UPDATE pagos SET
                            estado = 'completado',
                            fecha_pago = NOW(),
                            transaccion_id = ?,
                            metodo_pago = ?
                             WHERE id = ?";

                $db->ejecutar($sql, [$pago_id, $referencia, $metodo_pago]);

                // Actualizar estado de la reserva
                $sql = "UPDATE reservas SET
                            estado = 'pagado'
                             WHERE pago_id = ?";

                $db->ejecutar($sql, [$pago_id]);

                // Actualizar estado del viaje
                $sql = "UPDATE viajes SET
                            estado = 'pagado'
                             WHERE id = (SELECT viaje_id FROM reservas WHERE id = ?)";

                $db->ejecutar($sql, [$pago_id]);

                registrarLog("Pago aprobado - ID: $pago_id, Monto: $monto, Método: $metodo_pago", 'info');

                // Enviar notificación push
                $this->enviarNotificacionPagoAprobado($pago_id, $monto);

                echo json_encode([
                    'status' => 'ok'
                ]);

            } catch (Exception $e) {
                registrarLog("Error procesando pago aprobado: " . $e->getMessage(), 'error');
                http_response_code(500);
            }
        }
        break;

    case 'payment.method.updated':
        // Cambio en método de pago (no necesario procesar)
        echo json_encode(['status' => 'ok']);
        break;

    default:
        registrarLog("Webhook Wompi: Evento no manejado - " . $event['event'], 'warning');
        echo json_encode(['status' => 'ok']);
        break;
}

/**
 * Enviar notificación de pago aprobado
 */
function enviarNotificacionPagoAprobado($pago_id, $monto) {
    try {
        // Obtener información del pago
        $db = BaseDatos::obtenerInstancia();

        $sql = "SELECT p.*, u.nombre as pasajero_nombre, v.origen, v.destino
                 FROM pagos p
                 INNER JOIN reservas r ON p.reserva_id = r.id
                 INNER JOIN viajes v ON r.viaje_id = v.id
                 INNER JOIN usuarios u ON r.pasajero_id = u.id
                 WHERE p.id = ?";

        $pago_info = $db->obtenerUno($sql, [$pago_id]);

        if ($pago_info) {
            // Enviar notificación push al pasajero
            $titulo = "✅ Pago Confirmado";
            $mensaje = "Tu pago de " . formatearPrecio($monto) . " ha sido procesado exitosamente. Tu viaje está confirmado.";

            $this->enviarNotificacionPush($pago_info['pasajero_id'], $titulo, $mensaje);
        }

    } catch (Exception $e) {
        registrarLog("Error enviando notificación de pago: " . $e->getMessage(), 'error');
    }
}

/**
 * Enviar notificación push
 */
function enviarNotificacionPush($usuario_id, $titulo, $mensaje) {
    try {
        // Obtener tokens FCM del usuario
        $db = BaseDatos::obtenerInstancia();

        $sql = "SELECT token_push FROM dispositivos_usuario
                 WHERE usuario_id = ? AND activo = 1";

        $tokens = $db->obtenerTodos($sql, [$usuario_id]);

        foreach ($tokens as $token_info) {
            $token = $token_info['token_push'];

            if (!empty($token)) {
                // Preparar notificación para Firebase
                $notification = [
                    'title' => $titulo,
                    'body' => $mensaje,
                    'sound' => 'default',
                    'badge' => '1',
                    'click_action' => 'OPEN_APP'
                ];

                $payload = [
                    'to' => $token,
                    'notification' => $notification,
                    'priority' => 'high'
                ];

                // Enviar a Firebase
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send');
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Authorization: key=' . getenv('FCM_SERVER_KEY'),
                    'Content-Type: application/json'
                ]);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

                $response = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

                if ($http_code === 200) {
                    registrarLog("Notificación push enviada - Usuario: $usuario_id, Título: $titulo", 'info');
                } else {
                    registrarLog("Error enviando notificación push - HTTP: $http_code, Response: $response", 'error');
                }

                curl_close($ch);
            }
        }

    } catch (Exception $e) {
        registrarLog("Error en notificación push: " . $e->getMessage(), 'error');
    }
}
?>