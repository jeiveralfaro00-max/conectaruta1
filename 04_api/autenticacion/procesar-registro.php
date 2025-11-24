<?php
require_once __DIR__ . '/../../01_configuracion/config.php';

// Redirección con fallback HTML para evitar pantallas en blanco en producción
function redirigirConFallback($ruta) {
    $destino = (strpos($ruta, 'http') === 0) ? $ruta : (rtrim(URL_APP, '/') . '/' . ltrim($ruta, '/'));
    if (!headers_sent()) {
        header("Location: " . $destino);
    }
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($destino) . '">';
    echo '<title>Redireccionando...</title></head><body>';
    echo '<p>Redireccionando... Si no ocurre, haz clic <a href="' . htmlspecialchars($destino) . '">aquí</a>.</p>';
    echo '</body></html>';
    exit;
}

// Verificar que sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigirConFallback('/registro?error=' . urlencode('Método no permitido'));
}

// Obtener y limpiar datos
$nombre = limpiar($_POST['nombre'] ?? '');
$apellido = limpiar($_POST['apellido'] ?? '');
$email = limpiar($_POST['email'] ?? '');
$telefono = limpiar($_POST['telefono'] ?? '');
$contrasena = $_POST['contrasena'] ?? '';
$confirmar_contrasena = $_POST['confirmar_contrasena'] ?? '';
$tipo_usuario = limpiar($_POST['tipo_usuario'] ?? 'pasajero');

// Validaciones
$errores = [];

if (empty($nombre) || empty($apellido)) {
    $errores[] = 'El nombre y apellido son requeridos';
}

if (empty($email) || !esEmailValido($email)) {
    $errores[] = 'Email inválido';
}

if (empty($telefono) || !esTelefonoValido($telefono)) {
    $errores[] = 'Teléfono inválido (debe ser 10 dígitos comenzando con 3)';
}

if (empty($contrasena) || strlen($contrasena) < 8) {
    $errores[] = 'La contraseña debe tener al menos 8 caracteres';
}

if ($contrasena !== $confirmar_contrasena) {
    $errores[] = 'Las contraseñas no coinciden';
}

if (!in_array($tipo_usuario, ['pasajero', 'conductor'])) {
    $errores[] = 'Tipo de usuario inválido';
}

// Si hay errores, redirigir
if (!empty($errores)) {
    redirigirConFallback('/registro?error=' . urlencode(implode(', ', $errores)));
}

try {
    $bd = BaseDatos::obtenerInstancia();
} catch (Exception $e) {
    registrarLog("Error crítico de conexión BD en registro: " . $e->getMessage(), 'critical');

    if (ENTORNO === 'produccion') {
        redirigirConFallback('/registro?error=' . urlencode('Error del servidor. Intenta más tarde'));
    } else {
        redirigirConFallback('/registro?error=' . urlencode('Error de conexión BD: ' . $e->getMessage()));
    }
}

// Verificar si el email ya existe
try {
    $usuario_existe = $bd->obtenerUno("
        SELECT id FROM usuarios WHERE email = ?
    ", [$email]);

    if ($usuario_existe) {
        redirigirConFallback('/registro?error=' . urlencode('Este email ya está registrado'));
    }
} catch (Exception $e) {
    registrarLog("Error verificando email existente: " . $e->getMessage(), 'error');
    redirigirConFallback('/registro?error=' . urlencode('Error al verificar email. Intenta nuevamente'));
}

// Verificar si el teléfono ya existe
try {
    $telefono_existe = $bd->obtenerUno("
        SELECT id FROM usuarios WHERE telefono = ?
    ", [$telefono]);

    if ($telefono_existe) {
        redirigirConFallback('/registro?error=' . urlencode('Este teléfono ya está registrado'));
    }
} catch (Exception $e) {
    registrarLog("Error verificando teléfono existente: " . $e->getMessage(), 'error');
    redirigirConFallback('/registro?error=' . urlencode('Error al verificar teléfono. Intenta nuevamente'));
}

// Hash de la contraseña
$contrasena_hash = password_hash($contrasena, PASSWORD_DEFAULT);

// Insertar usuario
try {
    error_log("=== INICIO INSERCION USUARIO ===");
    error_log("Nombre: '$nombre'");
    error_log("Apellido: '$apellido'");
    error_log("Email: '$email'");
    error_log("Telefono: '$telefono'");
    error_log("Tipo Usuario: '$tipo_usuario'");
    error_log("Contrasena Hash: " . ($contrasena_hash ? 'GENERADO' : 'SIN HASH'));

    $sql = "INSERT INTO usuarios (nombre, apellido, email, telefono, contrasena_hash, tipo_usuario, verificado, estado)
            VALUES (?, ?, ?, ?, ?, ?, 1, 'activo')";

    error_log("SQL: $sql");
    error_log("Parametros: [" . implode(', ', [$nombre, $apellido, $email, $telefono, $contrasena_hash, $tipo_usuario]) . "]");

    $resultado = $bd->ejecutar($sql, [$nombre, $apellido, $email, $telefono, $contrasena_hash, $tipo_usuario]);

    if ($resultado) {
        error_log("Ejecucion SQL exitosa");
        $usuario_id = $bd->ultimoId();
        error_log("ID generado: $usuario_id");
    } else {
        error_log("Ejecucion SQL fallo - resultado es false");
        throw new Exception("La ejecucion de la consulta devolvio false");
    }

    // Si es conductor, crear registro en tabla conductores
    if ($tipo_usuario === 'conductor') {
        // Por ahora solo creamos el usuario, los datos del vehiculo se agregan despues
        registrarLog("Nuevo conductor registrado: $email (ID: $usuario_id)", 'info');
    }

    registrarLog("Nuevo usuario registrado: $email ($tipo_usuario)", 'info');
    error_log("=== REGISTRO COMPLETADO EXITOSAMENTE ===");

    // Redirigir al login con mensaje de exito
    redirigirConFallback('/login?mensaje=' . urlencode('Registro exitoso! Inicia sesión para continuar') . '&email=' . urlencode($email));

} catch (PDOException $e) {
    error_log("=== ERROR PDO EN REGISTRO ===");
    error_log("Mensaje: " . $e->getMessage());
    error_log("Codigo: " . $e->getCode());
    error_log("Archivo: " . $e->getFile());
    error_log("L??nea: " . $e->getLine());
    error_log("Trace: " . $e->getTraceAsString());

    registrarLog("Error PDO en registro: " . $e->getMessage() . " | Codigo: " . $e->getCode(), 'error');

    if (ENTORNO === 'produccion') {
        redirigirConFallback('/registro?error=' . urlencode('Error al crear la cuenta. Intenta más tarde'));
    } else {
        redirigirConFallback('/registro?error=' . urlencode('Error al crear cuenta: ' . $e->getMessage()));
    }
} catch (Exception $e) {
    error_log("=== ERROR GENERAL EN REGISTRO ===");
    error_log("Mensaje: " . $e->getMessage());
    error_log("Archivo: " . $e->getFile());
    error_log("L??nea: " . $e->getLine());
    error_log("Trace: " . $e->getTraceAsString());

    registrarLog("Error general en registro: " . $e->getMessage(), 'error');
    redirigirConFallback('/registro?error=' . urlencode('Error al crear la cuenta. Intenta nuevamente'));
}

