<?php
/**
 * Procesar Login Admin - FINAL CORREGIDO
 * Archivo: /04_api/autenticacion/procesar-login-admin.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../01_configuracion/config.php';

// 📝 ACCESO NORMAL POR FORMULARIO - Solo credenciales reales
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . URL_APP . '/login-admin?error=' . urlencode('Método no permitido'));
    exit;
}

$email = trim($_POST['email'] ?? '');
$contrasena_ingresada = $_POST['contrasena'] ?? '';

// Validar
if (empty($email) || empty($contrasena_ingresada)) {
    header('Location: ' . URL_APP . '/login-admin?error=' . urlencode('Completa todos los campos'));
    exit;
}

try {
    $bd = BaseDatos::obtenerInstancia();

    // 🔍 Buscar usuario por email
    $sql = "SELECT id, nombre, email, contrasena_hash, tipo_usuario, estado, verificado 
            FROM usuarios 
            WHERE email = ? AND estado != 'eliminado' LIMIT 1";
    
    $usuario = $bd->obtenerUno($sql, [$email]);

    // ❌ Usuario no existe
    if (!$usuario) {
        registrarLog("⚠️ Admin login fallido - Usuario no encontrado: $email", 'warning');
        header('Location: ' . URL_APP . '/login-admin?error=' . urlencode('Credenciales incorrectas'));
        exit;
    }

    // ❌ No es admin
    if (!in_array($usuario['tipo_usuario'], ['admin', 'administrador'])) {
        registrarLog("⚠️ No-admin intentó acceso admin: {$usuario['email']}", 'warning');
        header('Location: ' . URL_APP . '/login-admin?error=' . urlencode('No tienes permisos de administrador'));
        exit;
    }

    // ❌ Cuenta inactiva
    if ($usuario['estado'] !== 'activo') {
        registrarLog("⚠️ Admin inactivo intentó login: {$usuario['email']}", 'warning');
        header('Location: ' . URL_APP . '/login-admin?error=' . urlencode('Tu cuenta está desactivada'));
        exit;
    }

    // ❌ Contraseña incorrecta
    if (!password_verify($contrasena_ingresada, $usuario['contrasena_hash'])) {
        registrarLog("⚠️ Admin login fallido - Contraseña incorrecta: {$usuario['email']}", 'warning');
        header('Location: ' . URL_APP . '/login-admin?error=' . urlencode('Credenciales incorrectas'));
        exit;
    }

    // ✅ ¡TODO CORRECTO! CREAR SESIÓN DE ADMIN
    session_regenerate_id(true);

    $_SESSION['id_usuario'] = $usuario['id'];
    $_SESSION['email'] = $usuario['email'];
    $_SESSION['nombre'] = $usuario['nombre'];
    $_SESSION['tipo_usuario'] = $usuario['tipo_usuario'];
    $_SESSION['verificado'] = $usuario['verificado'];
    $_SESSION['logueado'] = true;
    $_SESSION['es_admin'] = true;

    // Actualizar última conexión
    $bd->ejecutar("UPDATE usuarios SET ultima_conexion = NOW() WHERE id = ?", [$usuario['id']]);

    // Registrar
    registrarLog("✅ ADMIN LOGIN EXITOSO (FORMULARIO) - {$usuario['email']} (ID: {$usuario['id']})", 'info');

    // ✅ REDIRIGIR AL PANEL ADMIN
    header('Location: ' . URL_APP . '/administrador/panel');
    exit;

} catch (Exception $e) {
    registrarLog("❌ Error en admin login: " . $e->getMessage(), 'error');
    header('Location: ' . URL_APP . '/login-admin?error=' . urlencode('Error del sistema'));
    exit;
}
?>