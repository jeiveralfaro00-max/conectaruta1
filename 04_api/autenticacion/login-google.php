 
<?php
/**
 * Inicio de OAuth con Google
 */

require_once __DIR__ . '/../../01_configuracion/config.php';

if (empty(GOOGLE_ID_CLIENTE) || empty(GOOGLE_SECRETO_CLIENTE)) {
    registrarLog('Google OAuth no configurado: falta client_id o client_secret', 'error');
    http_response_code(500);
    echo 'Google OAuth no está configurado correctamente. Define GOOGLE_CLIENT_ID y GOOGLE_CLIENT_SECRET.';
    exit;
}

// Preparar estado para proteger contra CSRF
$state = bin2hex(random_bytes(16));
$_SESSION['google_oauth_state'] = $state;

$params = [
    'client_id' => GOOGLE_ID_CLIENTE,
    'redirect_uri' => GOOGLE_URI_REDIRECCION,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'access_type' => 'offline',
    'prompt' => 'select_account',
    'state' => $state
];

$url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);

// Redirección con fallback por si headers ya fueron enviados
if (!headers_sent()) {
    header('Location: ' . $url);
    exit;
}
echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url) . '">';
echo '<title>Redireccionando a Google...</title></head><body>';
echo '<p>Redireccionando a Google... Si no ocurre, haz clic <a href="' . htmlspecialchars($url) . '">aquí</a>.</p>';
echo '</body></html>';
exit;
