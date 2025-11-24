<?php
/**
 * Procesar Login Normal - VERSIÓN FINAL
 * Archivo: /04_api/autenticacion/procesar-login.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../01_configuracion/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . URL_APP . '/login');
    exit;
}

$email = limpiar($_POST['email'] ?? '');
$contrasena = $_POST['contrasena'] ?? '';
$recordar = isset($_POST['recordar']);

if (empty($email) || empty($contrasena)) {
    registrarLog("⚠️ Login con campos vacíos", 'warning');
    header('Location: ' . URL_APP . '/login?error=' . urlencode('Completa todos los campos'));
    exit;
}

try {
    $bd = BaseDatos::obtenerInstancia();
    
    // Buscar por email o teléfono
    $sql = "SELECT id, nombre, email, telefono, contrasena_hash, tipo_usuario, estado, verificado 
            FROM usuarios 
            WHERE (email = ? OR telefono = ?) AND estado != 'eliminado' LIMIT 1";
    
    $usuario = $bd->obtenerUno($sql, [$email, $email]);
    
    if (!$usuario) {
        registrarLog("⚠️ Login fallido - Usuario no existe: $email", 'warning');
        header('Location: ' . URL_APP . '/login?error=' . urlencode('Email o contraseña incorrectos') . '&email=' . urlencode($email));
        exit;
    }

    // ⛔ BLOQUEAR ADMINS EN LOGIN NORMAL
    if ($usuario['tipo_usuario'] === 'admin' || $usuario['tipo_usuario'] === 'administrador') {
        registrarLog("⚠️ ADMIN intentó usar login normal: {$usuario['email']}", 'warning');
        header('Location: ' . URL_APP . '/login?error=' . urlencode('Los administradores deben usar "Entrar como Admin"') . '&email=' . urlencode($email));
        exit;
    }
    
    // Verificar cuenta
    if ($usuario['estado'] === 'bloqueado' || $usuario['estado'] === 'suspendido') {
        registrarLog("⚠️ Cuenta bloqueada: {$usuario['id']}", 'warning');
        header('Location: ' . URL_APP . '/login?error=' . urlencode('Tu cuenta está ' . $usuario['estado']) . '&email=' . urlencode($email));
        exit;
    }
    
    // Verificar contraseña
    if (!password_verify($contrasena, $usuario['contrasena_hash'])) {
        registrarLog("⚠️ Contraseña incorrecta: {$usuario['email']}", 'warning');
        header('Location: ' . URL_APP . '/login?error=' . urlencode('Email o contraseña incorrectos') . '&email=' . urlencode($email));
        exit;
    }
    
    // ✅ LOGIN EXITOSO
    session_regenerate_id(true);

    $_SESSION['id_usuario'] = $usuario['id'];
    $_SESSION['email'] = $usuario['email'];
    $_SESSION['nombre'] = $usuario['nombre'];
    $_SESSION['tipo_usuario'] = $usuario['tipo_usuario'];
    $_SESSION['verificado'] = $usuario['verificado'];
    $_SESSION['logueado'] = true;
    
    // Actualizar conexión
    $bd->ejecutar("UPDATE usuarios SET ultima_conexion = NOW() WHERE id = ?", [$usuario['id']]);
    
    // Token recordar
    if ($recordar) {
        crearTokenRecordar($usuario['id']);
    }
    
    registrarLog("✅ LOGIN EXITOSO - {$usuario['email']} ({$usuario['tipo_usuario']})", 'info');
    
    // Redirigir
    if ($usuario['tipo_usuario'] === 'conductor') {
        header('Location: ' . URL_APP . '/conductor/panel');
    } else {
        header('Location: ' . URL_APP . '/pasajero/panel');
    }
    exit;
    
} catch (Exception $e) {
    registrarLog("❌ Error login: " . $e->getMessage(), 'error');
    header('Location: ' . URL_APP . '/login?error=' . urlencode('Error al iniciar sesión'));
    exit;
}
?>