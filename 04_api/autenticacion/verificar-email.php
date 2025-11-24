<?php
/**
 * Verificar Email de Usuario
 * Activa la cuenta después del registro
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Obtener token de la URL
$token = $_GET['token'] ?? '';

// Validar que haya token
if (empty($token)) {
    $_SESSION['mensaje_error'] = 'Token de verificación no válido';
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();

try {
    // Buscar el token en la base de datos
    $tokenHash = hash('sha256', $token);
    
    $resultado = $bd->obtenerUno("
        SELECT t.*, u.nombre, u.email, u.verificado
        FROM tokens_recordar t
        INNER JOIN usuarios u ON t.usuario_id = u.id
        WHERE t.token = ?
        AND t.fecha_expiracion > NOW()
        LIMIT 1
    ", [$tokenHash]);
    
    // Verificar que el token exista y no haya expirado
    if (!$resultado) {
        registrarLog("Intento de verificación con token inválido o expirado", 'advertencia');
        $_SESSION['mensaje_error'] = 'El enlace de verificación es inválido o ha expirado. Solicita un nuevo enlace.';
        redirigir('/login');
    }
    
    // Verificar si ya está verificado
    if ($resultado['verificado'] == 1) {
        registrarLog("Usuario {$resultado['email']} intentó verificar cuenta ya verificada", 'info');
        $_SESSION['mensaje_exito'] = 'Tu cuenta ya está verificada. Puedes iniciar sesión.';
        redirigir('/login?email=' . urlencode($resultado['email']));
    }
    
    // Actualizar usuario como verificado
    $bd->ejecutar("
        UPDATE usuarios 
        SET verificado = 1, 
            estado = 'activo'
        WHERE id = ?
    ", [$resultado['usuario_id']]);
    
    // Eliminar el token usado
    $bd->ejecutar("
        DELETE FROM tokens_recordar 
        WHERE token = ?
    ", [$tokenHash]);
    
    // Registrar en log
    registrarLog("Email verificado exitosamente: {$resultado['email']} (ID: {$resultado['usuario_id']})", 'info');
    
    // Redirigir al login con mensaje de éxito
    $_SESSION['mensaje_exito'] = '✅ ¡Email verificado exitosamente! Ya puedes iniciar sesión.';
    redirigir('/login?email=' . urlencode($resultado['email']));
    
} catch (Exception $e) {
    registrarLog("Error en verificación de email: " . $e->getMessage(), 'error');
    $_SESSION['mensaje_error'] = 'Error al verificar el email. Por favor, contacta con soporte.';
    redirigir('/login');
}