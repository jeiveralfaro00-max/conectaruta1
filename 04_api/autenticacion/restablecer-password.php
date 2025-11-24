<?php
/**
 * Restablecer Contraseña
 * Procesa el cambio de contraseña con token válido
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar que sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('/recuperar-contrasena?error=Método no permitido');
    exit;
}

$token = limpiar($_POST['token'] ?? '');
$nueva_password = $_POST['nueva_password'] ?? '';
$confirmar_password = $_POST['confirmar_password'] ?? '';

// Validaciones
if (empty($token)) {
    redirigir('/recuperar-contrasena?error=Token inválido');
    exit;
}

if (empty($nueva_password) || strlen($nueva_password) < 8) {
    redirigir('/recuperar-contrasena?token=' . urlencode($token) . '&error=La contraseña debe tener al menos 8 caracteres');
    exit;
}

if ($nueva_password !== $confirmar_password) {
    redirigir('/recuperar-contrasena?token=' . urlencode($token) . '&error=Las contraseñas no coinciden');
    exit;
}

$bd = BaseDatos::obtenerInstancia();

try {
    // Verificar token
    $tokenHash = hash('sha256', $token);
    
    $resultado = $bd->obtenerUno("
        SELECT usuario_id, fecha_expiracion 
        FROM tokens_recordar 
        WHERE token = ? 
        AND codigo_verificacion IS NULL
        LIMIT 1
    ", [$tokenHash]);
    
    if (!$resultado) {
        redirigir('/recuperar-contrasena?error=' . urlencode('Token inválido o ya usado'));
        exit;
    }
    
    // Verificar que no haya expirado
    if (strtotime($resultado['fecha_expiracion']) < time()) {
        $bd->ejecutar("DELETE FROM tokens_recordar WHERE token = ?", [$tokenHash]);
        redirigir('/recuperar-contrasena?error=' . urlencode('El código ha expirado. Solicita uno nuevo.'));
        exit;
    }
    
    // Actualizar contraseña (CORRECCIÓN: usar contrasena_hash en lugar de password)
    $password_hash = password_hash($nueva_password, PASSWORD_DEFAULT);
    
    $bd->ejecutar("
        UPDATE usuarios 
        SET contrasena_hash = ? 
        WHERE id = ?
    ", [$password_hash, $resultado['usuario_id']]);
    
    // Eliminar el token usado
    $bd->ejecutar("DELETE FROM tokens_recordar WHERE token = ?", [$tokenHash]);
    
    // Eliminar TODOS los tokens de recordar del usuario (cerrar todas las sesiones)
    $bd->ejecutar("DELETE FROM tokens_recordar WHERE usuario_id = ?", [$resultado['usuario_id']]);
    
    // Registrar en log
    registrarLog("Contraseña restablecida exitosamente para usuario ID: {$resultado['usuario_id']}", 'info');
    
    // Redirigir al login con mensaje de éxito
    redirigir('/login?mensaje=' . urlencode('✅ Contraseña actualizada exitosamente. Ya puedes iniciar sesión.'));
    
} catch (Exception $e) {
    registrarLog("Error al restablecer contraseña: " . $e->getMessage(), 'error');
    redirigir('/recuperar-contrasena?error=' . urlencode('Error al procesar. Intenta nuevamente.'));
}