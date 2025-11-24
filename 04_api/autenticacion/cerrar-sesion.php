<?php
/**
 * Cerrar Sesión
 * Maneja el cierre seguro de sesión destruyendo variables de sesión, cookies y tokens
 * 
 * Ubicación: 04_api/autenticacion/cerrar-sesion.php
 */

// Cargar configuración
require_once __DIR__ . '/../../01_configuracion/config.php';

try {
    // Verificar que la sesión esté iniciada
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    // Variables para el log
    $usuarioId = null;
    $email = null;
    
    // Registrar cierre de sesión antes de destruir datos
    if (estaLogueado()) {
        $usuarioId = $_SESSION['id_usuario'] ?? null;
        $email = $_SESSION['email'] ?? 'desconocido';
        $tipoUsuario = $_SESSION['tipo_usuario'] ?? 'desconocido';
        $esAdmin = esAdmin();

        registrarLog("Cierre de sesión iniciado - Usuario ID: {$usuarioId}, Email: {$email}, Tipo: {$tipoUsuario}", 'info');
        
        // Eliminar tokens de recordar de la base de datos
        if ($usuarioId && isset($_COOKIE['recordar_token'])) {
            try {
                $bd = BaseDatos::obtenerInstancia();
                $tokenHash = hash('sha256', $_COOKIE['recordar_token']);
                
                $sql = "DELETE FROM tokens_recordar WHERE usuario_id = ? AND token = ?";
                $stmt = $bd->ejecutar($sql, [$usuarioId, $tokenHash]);
                
                if ($stmt && $stmt->rowCount() > 0) {
                    registrarLog("Token de recordar eliminado para usuario ID: {$usuarioId}", 'info');
                }
            } catch (Exception $e) {
                registrarLog("Error al eliminar token de recordar: " . $e->getMessage(), 'error');
            }
        }
    }
    
    // Destruir todas las variables de sesión
    $_SESSION = array();
    
    // Destruir la cookie de sesión si existe
    if (isset($_COOKIE[session_name()])) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), 
            '', 
            time() - 3600, 
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    
    // Destruir cookie de recordar
    if (isset($_COOKIE['recordar_token'])) {
        setcookie(
            'recordar_token', 
            '', 
            time() - 3600, 
            '/',
            '',
            (ENTORNO === 'produccion'),  // Secure - true en producción, false en desarrollo
            true    // HttpOnly
        );
    }
    
    // Destruir la sesión
    session_destroy();
    
    // Log de éxito
    registrarLog("Sesión cerrada exitosamente para usuario: {$email}", 'info');

    // Redirigir según tipo de usuario
    if ($esAdmin) {
        // Administradores van al login admin
        $loginUrl = URL_APP . '/login-admin?logout=success';
        registrarLog("Redirigiendo administrador a login admin: {$email}", 'info');
    } else {
        // Usuarios normales van al login general
        $loginUrl = URL_APP . '/login?logout=success';
        registrarLog("Redirigiendo usuario a login normal: {$email}", 'info');
    }

    header("Location: $loginUrl");
    exit;
    
} catch (Exception $e) {
    // Registrar error
    registrarLog("Error al cerrar sesión: " . $e->getMessage(), 'error');
    
    // Intentar destruir la sesión de todas formas
    @session_destroy();

    // En caso de error, redirigir según tipo de usuario si se puede determinar
    $tipoUsuario = $_SESSION['tipo_usuario'] ?? 'desconocido';
    $esAdmin = ($tipoUsuario === 'admin' || $tipoUsuario === 'administrador');

    if ($esAdmin) {
        $loginUrl = URL_APP . '/login-admin?logout=error';
        registrarLog("Error - Redirigiendo administrador a login admin", 'warning');
    } else {
        $loginUrl = URL_APP . '/login?logout=error';
        registrarLog("Error - Redirigiendo usuario a login normal", 'warning');
    }

    header("Location: $loginUrl");
    exit;
}
