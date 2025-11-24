 
<?php
/**
 * Callback de OAuth con Google
 */

require_once __DIR__ . '/../../01_configuracion/config.php';

// Redirección con fallback para evitar pantallas en blanco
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

// Validaciones básicas
if (empty(GOOGLE_ID_CLIENTE) || empty(GOOGLE_SECRETO_CLIENTE)) {
    registrarLog('Google OAuth no configurado en callback', 'error');
    http_response_code(500);
    echo 'Google OAuth no está configurado correctamente.';
    exit;
}

if (!isset($_GET['state']) || !isset($_SESSION['google_oauth_state']) || $_GET['state'] !== $_SESSION['google_oauth_state']) {
    registrarLog('State de OAuth inválido en Google callback', 'warning');
    redirigirConFallback('/login?error=' . urlencode('No se pudo verificar tu sesión con Google'));
}

unset($_SESSION['google_oauth_state']);

if (!isset($_GET['code'])) {
    registrarLog('Google callback sin código de autorización', 'warning');
    redirigirConFallback('/login?error=' . urlencode('No se recibió la respuesta de Google'));
}

$authCode = $_GET['code'];

// Intercambiar código por token
$tokenResponse = intercambiarCodigoPorToken($authCode);

if (!$tokenResponse || empty($tokenResponse['access_token'])) {
    registrarLog('Error al obtener token de Google', 'error');
    redirigirConFallback('/login?error=' . urlencode('No se pudo autenticar con Google'));
}

$userInfo = obtenerDatosUsuarioGoogle($tokenResponse['access_token']);

if (!$userInfo || empty($userInfo['email'])) {
    registrarLog('No se pudo obtener información de usuario Google', 'error');
    redirigirConFallback('/login?error=' . urlencode('No se pudo obtener tu correo de Google'));
}

$email = strtolower($userInfo['email']);
$nombre = $userInfo['name'] ?? 'Usuario Google';
$foto = $userInfo['picture'] ?? null;

$bd = BaseDatos::obtenerInstancia();

try {
    $usuario = $bd->obtenerUno(
        "SELECT * FROM usuarios WHERE email = ? AND estado != 'eliminado' LIMIT 1",
        [$email]
    );

    // Crear usuario si no existe
    if (!$usuario) {
        $hash = password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT);

        $bd->ejecutar(
            "INSERT INTO usuarios (nombre, apellido, email, telefono, contrasena_hash, tipo_usuario, foto_perfil, verificado, estado, fecha_registro, ultima_conexion)
             VALUES (?, '', ?, NULL, ?, 'pasajero', ?, 1, 'activo', NOW(), NOW())",
            [$nombre, $email, $hash, $foto]
        );

        $nuevoId = $bd->ultimoId();
        registrarLog("Usuario creado via Google OAuth - ID: $nuevoId, Email: $email", 'info');

        $usuario = $bd->obtenerUno(
            "SELECT * FROM usuarios WHERE id = ? LIMIT 1",
            [$nuevoId]
        );
    } else {
        // Actualizar datos de perfil y última conexión
        $bd->ejecutar(
            "UPDATE usuarios SET ultima_conexion = NOW(), foto_perfil = COALESCE(?, foto_perfil) WHERE id = ?",
            [$foto, $usuario['id']]
        );
    }

    if (!$usuario || ($usuario['estado'] ?? '') !== 'activo') {
        registrarLog("Usuario Google con estado no activo: $email", 'warning');
        redirigirConFallback('/login?error=' . urlencode('Tu cuenta no está activa'));
    }

    // Crear sesión
    session_regenerate_id(true);
    $_SESSION['id_usuario'] = $usuario['id'];
    $_SESSION['email'] = $usuario['email'];
    $_SESSION['nombre'] = $usuario['nombre'];
    $_SESSION['tipo_usuario'] = $usuario['tipo_usuario'];
    $_SESSION['foto_perfil'] = $usuario['foto_perfil'];
    $_SESSION['verificado'] = $usuario['verificado'];
    $_SESSION['logueado'] = true;
    $_SESSION['es_admin'] = in_array($usuario['tipo_usuario'], ['admin', 'administrador']);

    registrarLog("Login con Google exitoso - Usuario ID: {$usuario['id']}", 'info');

    // Redirigir al panel correcto con fallback
    redirigirConFallback('/inicio');
} catch (Exception $e) {
    registrarLog("Error en callback Google: " . $e->getMessage(), 'error');
    redirigirConFallback('/login?error=' . urlencode('Error interno al iniciar sesión con Google'));
}

/**
 * Intercambia el c\u00f3digo de autorizaci\u00f3n por un token de acceso
 */
function intercambiarCodigoPorToken($code) {
    $postData = [
        'code' => $code,
        'client_id' => GOOGLE_ID_CLIENTE,
        'client_secret' => GOOGLE_SECRETO_CLIENTE,
        'redirect_uri' => GOOGLE_URI_REDIRECCION,
        'grant_type' => 'authorization_code'
    ];

    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || !$response) {
        return false;
    }

    return json_decode($response, true);
}

/**
 * Obtiene datos de perfil del usuario desde Google
 */
function obtenerDatosUsuarioGoogle($accessToken) {
    $ch = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || !$response) {
        return false;
    }

    return json_decode($response, true);
}
