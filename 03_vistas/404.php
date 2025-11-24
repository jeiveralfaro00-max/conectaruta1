<?php
/**
 * Página de Error 404 - ConectaRuta
 * CORREGIDO: Ya no incluye config.php porque ya está incluido desde index.php
 */

// NO incluir config.php aquí porque ya está incluido en index.php
// El archivo 404.php es llamado desde index.php, así que config ya está cargado

// Establecer código de respuesta HTTP 404
http_response_code(404);

// Analizar la ruta solicitada para mostrar mensajes específicos
$uri_solicitado = $_SERVER['REQUEST_URI'] ?? '';
$ruta_limpia = str_replace(['/conectaruta', '.php'], ['', ''], $uri_solicitado);

// Determinar el tipo de error y mensaje correspondiente
$mensaje_error = '';
$icono_error = '🚗💨';
$titulo_error = 'Página no encontrada';
$descripcion_error = '';

if (strpos($ruta_limpia, '/pasajero/') !== false) {
    $icono_error = '🧑‍✈️';
    $titulo_error = 'Página de pasajero no encontrada';
    $descripcion_error = 'Lo sentimos, esta sección para pasajeros no existe.<br>El viaje puede haber sido cancelado o la ruta fue modificada.';
} elseif (strpos($ruta_limpia, '/conductor/') !== false) {
    $icono_error = '🚌';
    $titulo_error = 'Panel de conductor no encontrado';
    $descripcion_error = 'Esta función del panel de conductor no está disponible.<br>Verifica que tengas los permisos necesarios.';
} elseif (strpos($ruta_limpia, '/admin') !== false || strpos($ruta_limpia, '/administrador') !== false) {
    $icono_error = '⚙️';
    $titulo_error = 'Sección administrativa no encontrada';
    $descripcion_error = 'Esta herramienta administrativa no existe o fue movida.<br>Contacta al desarrollador si necesitas acceso.';
} elseif (strpos($ruta_limpia, '/viaje') !== false || strpos($ruta_limpia, '/viajes') !== false) {
    $icono_error = '🗺️';
    $titulo_error = 'Viaje no encontrado';
    $descripcion_error = 'El viaje que buscas no existe o ya fue completado.<br>Busca otros viajes disponibles.';
} elseif (strpos($ruta_limpia, '/api/') !== false) {
    $icono_error = '🔧';
    $titulo_error = 'API no disponible';
    $descripcion_error = 'Este servicio de la API no está funcionando.<br>Intenta más tarde o contacta soporte.';
} elseif (strpos($ruta_limpia, '/login') !== false || strpos($ruta_limpia, '/registro') !== false) {
    $icono_error = '🔐';
    $titulo_error = 'Autenticación no disponible';
    $descripcion_error = 'Esta página de acceso no existe.<br>Usa el formulario principal de acceso.';
} else {
    $icono_error = '🚗💨';
    $titulo_error = 'Ruta no encontrada';
    $descripcion_error = 'Lo sentimos, la ruta que buscas no existe.<br>Parece que el conductor tomó otro camino.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Página no encontrada - ConectaRuta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #0c1a56ff 0%, #101012ff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }
        .error-box {
            background: white;
            padding: 60px 40px;
            border-radius: 20px;
            text-align: center;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .error-icon {
            font-size: 80px;
            margin-bottom: 20px;
            animation: float 3s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        .btn-back {
            background: linear-gradient(135deg, #667eea 0%, #0f0454ff 100%);
            border: none;
            padding: 12px 30px;
            font-size: 16px;
            border-radius: 10px;
            transition: all 0.3s;
            color: white;
            text-decoration: none;
            display: inline-block;
        }
        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
    </style>
</head>
<body>
    <div class="error-box">
        <div class="error-icon"><?= $icono_error ?></div>
        <h1 style="font-size: 72px; color: #667eea; margin-bottom: 10px; font-weight: bold;">404</h1>
        <h2 style="margin-bottom: 20px;"><?= $titulo_error ?></h2>
        <p style="color: #666; margin: 20px 0; font-size: 18px;">
            <?= $descripcion_error ?>
        </p>
        
        <?php if (function_exists('estaLogueado') && estaLogueado()): ?>
            <?php if (function_exists('esAdmin') && esAdmin()): ?>
                <a href="<?= URL_APP ?>/administrador/panel" class="btn-back">
                    <i class="fas fa-home"></i> Volver al Panel de Admin
                </a>
            <?php elseif (function_exists('esConductor') && esConductor()): ?>
                <a href="<?= URL_APP ?>/conductor/panel" class="btn-back">
                    <i class="fas fa-home"></i> Volver al Panel de Conductor
                </a>
            <?php else: ?>
                <a href="<?= URL_APP ?>/pasajero/panel" class="btn-back">
                    <i class="fas fa-home"></i> Volver al Inicio
                </a>
            <?php endif; ?>
        <?php else: ?>
            <a href="<?= URL_APP ?>/login" class="btn-back">
                <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
            </a>
        <?php endif; ?>
        
        <div class="mt-3">
            <small class="text-muted">
                <a href="<?= URL_APP ?>" style="color: #667eea; text-decoration: none;">
                    ← Ir a la página principal
                </a>
            </small>
        </div>
        
        <?php if (defined('ENTORNO') && ENTORNO === 'desarrollo'): ?>
            <div class="mt-4 p-3 bg-light rounded text-start">
                <small class="text-muted">
                    <strong>Debug Info (solo desarrollo):</strong><br>
                    <strong>URI solicitado:</strong> <?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? 'N/A') ?><br>
                    <strong>Ruta procesada:</strong> <?= htmlspecialchars($ruta ?? 'N/A') ?><br>
                    <strong>Método:</strong> <?= htmlspecialchars($_SERVER['REQUEST_METHOD'] ?? 'N/A') ?><br>
                    <strong>Tipo de error detectado:</strong> <?= htmlspecialchars($titulo_error) ?>
                </small>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>