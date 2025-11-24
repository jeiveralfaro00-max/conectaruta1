<?php
/**
 * Procesar Solicitud de Recuperación de Contraseña
 * Envía código por Email con PHPMailer
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Cargar PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../../vendor/autoload.php';

// Verificar que sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('/recuperar-contrasena?error=Método no permitido');
    exit;
}

$metodo = limpiar($_POST['metodo_recuperacion'] ?? 'email');
$email = limpiar($_POST['email'] ?? '');
$telefono = limpiar($_POST['telefono'] ?? '');

$bd = BaseDatos::obtenerInstancia();

try {
    // Buscar usuario según el método
    if ($metodo === 'email') {
        if (empty($email) || !esEmailValido($email)) {
            redirigir('/recuperar-contrasena?error=Email inválido');
            exit;
        }
        
        $usuario = $bd->obtenerUno("
            SELECT id, nombre, email, telefono 
            FROM usuarios 
            WHERE email = ? AND estado = 'activo'
        ", [$email]);
        
        if (!$usuario) {
            registrarLog("Intento de recuperación con email inexistente: $email", 'advertencia');
            redirigir('/verificar-codigo?metodo=email&mensaje=' . urlencode('Si el email existe, recibirás un código de recuperación'));
            exit;
        }
        
    } else { // SMS
        if (empty($telefono) || !esTelefonoValido($telefono)) {
            redirigir('/recuperar-contrasena?error=Teléfono inválido');
            exit;
        }
        
        $usuario = $bd->obtenerUno("
            SELECT id, nombre, email, telefono 
            FROM usuarios 
            WHERE telefono = ? AND estado = 'activo'
        ", [$telefono]);
        
        if (!$usuario) {
            registrarLog("Intento de recuperación con teléfono inexistente: $telefono", 'advertencia');
            redirigir('/verificar-codigo?metodo=sms&mensaje=' . urlencode('Si el teléfono existe, recibirás un SMS con el código'));
            exit;
        }
    }
    
    // Generar código de 6 dígitos
    $codigo = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    
    // Generar token único temporal
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    
    // Fecha de expiración (1 hora)
    $expiracion = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    // Eliminar tokens anteriores del usuario
    $bd->ejecutar("DELETE FROM tokens_recordar WHERE usuario_id = ?", [$usuario['id']]);
    
    // Crear nuevo token con código
    $resultado = $bd->ejecutar("
        INSERT INTO tokens_recordar (usuario_id, token, fecha_expiracion, codigo_verificacion) 
        VALUES (?, ?, ?, ?)
    ", [$usuario['id'], $tokenHash, $expiracion, $codigo]);
    
    if (!$resultado) {
        throw new Exception('Error al guardar el token en la base de datos');
    }
    
    // Registrar en log
    registrarLog("🔐 CÓDIGO DE RECUPERACIÓN: $codigo - Usuario: {$usuario['email']}", 'info');
    
    // Enviar según el método seleccionado
    $enviado = false;
    
    if ($metodo === 'email') {
        $enviado = enviarEmailRecuperacionPHPMailer($usuario['email'], $usuario['nombre'], $codigo);
    } else {
        $enviado = enviarSMSRecuperacion($usuario['telefono'], $codigo);
    }
    
    // Mensaje de éxito
    $mensaje = $metodo === 'email' 
        ? 'Te hemos enviado un email con el código de recuperación. Revisa tu bandeja de entrada y spam.'
        : 'Te hemos enviado un SMS con el código de recuperación a tu teléfono.';
    
    if ($enviado) {
        registrarLog("✅ Código enviado exitosamente a usuario ID: {$usuario['id']} por $metodo", 'info');
    } else {
        registrarLog("⚠️ Error al enviar código por $metodo, pero token guardado en BD", 'advertencia');
        if (ENTORNO === 'desarrollo') {
            $mensaje .= ' (En desarrollo: revisa los logs)';
        }
    }
    
    // Redirigir a página de verificación de código
    redirigir('/verificar-codigo?metodo=' . $metodo . '&mensaje=' . urlencode($mensaje));
    
} catch (Exception $e) {
    registrarLog("Error en recuperación de contraseña: " . $e->getMessage(), 'error');
    redirigir('/recuperar-contrasena?error=' . urlencode('Error al procesar la solicitud. Intenta nuevamente.'));
}

/**
 * Enviar email con PHPMailer - CONFIGURADO CON TUS DATOS
 */
function enviarEmailRecuperacionPHPMailer($email, $nombre, $codigo) {
    $mail = new PHPMailer(true);
    
    try {
        // Configuración del servidor SMTP
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'jeiveralfaro00@gmail.com';
        $mail->Password = 'ijmcmrygndlheohq';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->CharSet = 'UTF-8';
        
        // Remitente y destinatario
        $mail->setFrom('jeiveralfaro00@gmail.com', 'ConectaRuta');
        $mail->addAddress($email, $nombre);
        
        // Contenido del email
        $mail->isHTML(true);
        $mail->Subject = 'Recuperación de Contraseña - ConectaRuta';
        
        $mail->Body = "
        <html>
        <head>
            <style>
                body { 
                    font-family: Arial, sans-serif; 
                    background-color: #f5f5f5; 
                    margin: 0;
                    padding: 0;
                }
                .email-container { 
                    max-width: 600px; 
                    margin: 40px auto; 
                    background: white; 
                    border-radius: 10px;
                    overflow: hidden;
                    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                }
                .header { 
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    padding: 40px 20px;
                    text-align: center;
                }
                .header h1 {
                    color: white;
                    margin: 0;
                    font-size: 28px;
                }
                .content {
                    padding: 40px 30px;
                }
                .code-box { 
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                    padding: 30px; 
                    border-radius: 12px; 
                    margin: 30px 0; 
                    text-align: center; 
                }
                .code { 
                    color: white; 
                    letter-spacing: 12px; 
                    font-size: 48px; 
                    font-weight: bold; 
                    text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
                    margin: 0;
                }
                .info {
                    color: rgba(255,255,255,0.95);
                    font-size: 14px;
                    margin-top: 15px;
                }
                .footer { 
                    background: #f8f9fa;
                    color: #666; 
                    font-size: 13px; 
                    padding: 30px;
                    border-top: 1px solid #eee;
                }
                .warning {
                    background: #fff3cd;
                    border-left: 4px solid #ffc107;
                    padding: 15px;
                    margin: 20px 0;
                }
            </style>
        </head>
        <body>
            <div class='email-container'>
                <div class='header'>
                    <h1>🔐 Recuperación de Contraseña</h1>
                    <p style='color: rgba(255,255,255,0.9); margin: 10px 0 0 0;'>ConectaRuta</p>
                </div>
                
                <div class='content'>
                    <p style='font-size: 16px;'>Hola <strong>$nombre</strong>,</p>
                    <p style='color: #666;'>Recibimos una solicitud para recuperar tu contraseña de <strong>ConectaRuta</strong>.</p>
                    
                    <div class='code-box'>
                        <div style='color: rgba(255,255,255,0.9); margin-bottom: 15px; font-size: 14px;'>
                            Tu código de verificación es:
                        </div>
                        <div class='code'>$codigo</div>
                        <div class='info'>⏱️ Este código expira en 1 hora</div>
                    </div>
                    
                    <p style='color: #666; font-size: 15px;'>
                        Ingresa este código en la página de recuperación para continuar con el cambio de contraseña.
                    </p>
                    
                    <div class='warning'>
                        <p style='margin: 0; color: #856404;'><strong>⚠️ Importante:</strong></p>
                        <ul style='margin: 10px 0 0 0; padding-left: 20px; color: #856404;'>
                            <li>Si no solicitaste este cambio, ignora este mensaje</li>
                            <li>Tu contraseña no se cambiará hasta que crees una nueva</li>
                            <li>Nunca compartas este código con nadie</li>
                        </ul>
                    </div>
                </div>
                
                <div class='footer'>
                    <p style='margin: 0 0 10px 0;'><strong>Equipo de ConectaRuta 🚗</strong></p>
                    <p style='margin: 0; color: #999; font-size: 12px;'>
                        Este es un mensaje automático, por favor no respondas a este correo.
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $mail->AltBody = "ConectaRuta - Tu código de recuperación es: $codigo (válido por 1 hora). Si no solicitaste este cambio, ignora este mensaje.";
        
        $mail->send();
        registrarLog("✅ Email enviado exitosamente a: $email", 'info');
        return true;
        
    } catch (Exception $e) {
        registrarLog("❌ Error PHPMailer: {$mail->ErrorInfo}", 'error');
        return false;
    }
}

/**
 * Enviar SMS con código (simulación en desarrollo)
 */
function enviarSMSRecuperacion($telefono, $codigo) {
    registrarLog("📱 SMS simulado enviado a $telefono con código: $codigo", 'info');
    
    if (defined('ENTORNO') && ENTORNO === 'desarrollo') {
        $archivo_sms = RUTA_REGISTROS . 'sms_' . $telefono . '.txt';
        $contenido = "=================================\n";
        $contenido .= "ConectaRuta - Código de Recuperación\n";
        $contenido .= "=================================\n\n";
        $contenido .= "Código: $codigo\n";
        $contenido .= "Fecha: " . date('Y-m-d H:i:s') . "\n";
        $contenido .= "Expira: " . date('Y-m-d H:i:s', strtotime('+1 hour')) . "\n\n";
        $contenido .= "Este código es válido por 1 hora.\n";
        @file_put_contents($archivo_sms, $contenido);
    }
    
    return true;
}
    /* PARA PRODUCCIÓN - Descomentar y configurar:
    
    // Opción 1: Twilio
    require_once __DIR__ . '/../../vendor/autoload.php';
    $twilio_sid = getenv('TWILIO_SID');
    $twilio_token = getenv('TWILIO_TOKEN');
    $twilio_numero = getenv('TWILIO_PHONE');
    
    $twilio = new \Twilio\Rest\Client($twilio_sid, $twilio_token);
    
    try {
        $message = $twilio->messages->create(
            "+57$telefono",
            [
                'from' => $twilio_numero,
                'body' => "ConectaRuta - Tu código: $codigo (válido 1h)"
            ]
        );
        return true;
    } catch (Exception $e) {
        registrarLog("Error Twilio: " . $e->getMessage(), 'error');
        return false;
    }
    */
