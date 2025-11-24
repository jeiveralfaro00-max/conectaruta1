<?php
/**
 * Procesar Verificación de Código
 * Valida el código de 6 dígitos y genera token para restablecer contraseña
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar que sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('/recuperar-contrasena?error=Método no permitido');
    exit;
}

$codigo = limpiar($_POST['codigo'] ?? '');
$metodo = limpiar($_POST['metodo'] ?? 'email');

// Validar código
if (empty($codigo) || strlen($codigo) !== 6 || !ctype_digit($codigo)) {
    redirigir('/verificar-codigo?metodo=' . $metodo . '&error=Código inválido. Debe ser de 6 dígitos');
    exit;
}

$bd = BaseDatos::obtenerInstancia();

try {
    // Buscar el código en la base de datos
    $resultado = $bd->obtenerUno("
        SELECT t.*, u.email, u.nombre
        FROM tokens_recordar t
        INNER JOIN usuarios u ON t.usuario_id = u.id
        WHERE t.codigo_verificacion = ?
        AND t.fecha_expiracion > NOW()
        AND u.estado = 'activo'
        ORDER BY t.fecha_creacion DESC
        LIMIT 1
    ", [$codigo]);
    
    // Verificar que el código exista y no haya expirado
    if (!$resultado) {
        registrarLog("Intento de verificación con código inválido o expirado: $codigo", 'advertencia');
        redirigir('/verificar-codigo?metodo=' . $metodo . '&error=' . urlencode('Código inválido o expirado. Solicita uno nuevo.'));
        exit;
    }
    
    // Generar nuevo token para restablecer contraseña
    $tokenRestablecimiento = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $tokenRestablecimiento);
    $expiracion = date('Y-m-d H:i:s', strtotime('+15 minutes')); // Token válido por 15 minutos
    
    // Actualizar el token en la base de datos
    $bd->ejecutar("
        UPDATE tokens_recordar 
        SET token = ?,
            fecha_expiracion = ?,
            codigo_verificacion = NULL
        WHERE id = ?
    ", [$tokenHash, $expiracion, $resultado['id']]);
    
    // Registrar en log
    registrarLog("Código verificado exitosamente para usuario ID: {$resultado['usuario_id']}", 'info');
    
    // Redirigir al formulario de nueva contraseña con el token
    redirigir('/recuperar-contrasena?token=' . urlencode($tokenRestablecimiento) . '&mensaje=' . urlencode('✅ Código verificado. Ahora ingresa tu nueva contraseña.'));
    
} catch (Exception $e) {
    registrarLog("Error al verificar código: " . $e->getMessage(), 'error');
    redirigir('/verificar-codigo?metodo=' . $metodo . '&error=' . urlencode('Error al verificar el código. Intenta nuevamente.'));
}