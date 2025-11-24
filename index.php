<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/**
 * ConectaRuta - Punto de Entrada Principal
 * VERSIÓN COMPLETA Y CORREGIDA - Con recuperación de contraseña
 */

// Cargar configuración
require_once __DIR__ . '/01_configuracion/config.php';

// Obtener la ruta solicitada
$uri_solicitado = $_SERVER['REQUEST_URI'];

// Detectar automáticamente la ruta base según el entorno
if (estaEnCloudRun()) {
    // En Cloud Run, no hay prefijo /conectaruta
    $ruta_base = '';
} else {
    // En local XAMPP, usualmente hay /conectaruta
    $ruta_base = '/conectaruta';
}

$ruta = str_replace($ruta_base, '', $uri_solicitado);
$ruta = strtok($ruta, '?');

// ✅ PERMITIR ACCESO DIRECTO A APIs Y ARCHIVOS ESTÁTICOS
if (
    strpos($ruta, '/04_api/') === 0 || 
    strpos($ruta, '/08_publico/') === 0 ||
    strpos($ruta, '.css') !== false ||
    strpos($ruta, '.js') !== false ||
    strpos($ruta, '.jpg') !== false ||
    strpos($ruta, '.png') !== false ||
    strpos($ruta, '.gif') !== false ||
    strpos($ruta, '.svg') !== false ||
    strpos($ruta, '.ico') !== false
) {
    $archivo = __DIR__ . $ruta;
    
    if (file_exists($archivo)) {
        return false;
    } else {
        http_response_code(404);
        die("Archivo no encontrado: " . htmlspecialchars($ruta));
    }
}

// ✅ CORRECCIÓN: Eliminar .php si existe y redirigir
if (strpos($ruta, '.php') !== false) {
    $rutaLimpia = str_replace('.php', '', $ruta);
    $queryString = $_SERVER['QUERY_STRING'] ?? '';
    $redirect = URL_APP . $rutaLimpia . ($queryString ? '?' . $queryString : '');
    header("Location: $redirect");
    exit;
}

// Si está vacío, redirigir según el tipo de usuario
if ($ruta === '' || $ruta === '/') {
    if (estaLogueado()) {
        redirigirAPanelCorrecto();
        exit;
    } else {
        $ruta = '/landing';
    }
}

// ========================================
// DEFINIR RUTAS DE LA APLICACIÓN
// ========================================
$rutas_disponibles = [
    // ==========================================
    // RUTAS PÚBLICAS - Autenticación
    // ==========================================
    '/login' => '03_vistas/autenticacion/login.php',
    '/login-admin' => '03_vistas/autenticacion/login-admin.php',
    '/admin/login' => '03_vistas/autenticacion/login-admin.php',
    '/registro' => '03_vistas/autenticacion/registro.php',
    '/inicio-publico' => '03_vistas/publico/landing.php',
    '/landing' => '03_vistas/publico/landing.php',
    '/asistente' => '03_vistas/publico/asistente.php',
    '/recuperar-contrasena' => '03_vistas/autenticacion/recuperar-contrasena.php',
    '/verificar-codigo' => '03_vistas/autenticacion/verificar-codigo.php',
    '/verificar-email' => '03_vistas/autenticacion/verificar-email.php',
    '/login-google' => '04_api/autenticacion/login-google.php',
    '/callback-google' => '04_api/autenticacion/callback-google.php',

    // Procesamiento de formularios de autenticación
    '/procesar-login' => '04_api/autenticacion/procesar-login.php',
    '/procesar-login-admin' => '04_api/autenticacion/procesar-login-admin.php',
    '/procesar-registro' => '04_api/autenticacion/procesar-registro.php',
    '/procesar-recuperacion' => '04_api/autenticacion/procesar-recuperacion.php',
    '/procesar-verificacion-codigo' => '04_api/autenticacion/procesar-verificacion-codigo.php',
    '/restablecer-password' => '04_api/autenticacion/restablecer-password.php',
    '/salir' => '04_api/autenticacion/cerrar-sesion.php',
    '/cerrar-sesion' => '04_api/autenticacion/cerrar-sesion.php',
    
    // ==========================================
    // RUTAS DE PASAJERO
    // ==========================================
    '/pasajero/panel' => '03_vistas/pasajero/panel.php',
    '/pasajero/inicio' => '03_vistas/pasajero/panel.php',
    '/inicio' => '03_vistas/pasajero/panel.php',
    '/pasajero/buscar-viajes' => '03_vistas/pasajero/buscar-viajes.php',
    '/pasajero/detalle-viaje' => '03_vistas/pasajero/detalle-viaje.php',
    '/pasajero/mis-reservas' => '03_vistas/pasajero/mis-reservas.php',
    '/pasajero/favoritos' => '03_vistas/pasajero/favoritos.php',
    '/pasajero/historial' => '03_vistas/pasajero/historial.php',
    '/pasajero/historial-viajes' => '03_vistas/pasajero/historial-viajes.php',
    '/pasajero/perfil' => '03_vistas/pasajero/perfil.php',
    '/pasajero/seguimiento-viaje' => '03_vistas/pasajero/seguimiento-viaje.php',

    // ==========================================
    // RUTAS DE GOOGLE MAPS - PASAJERO
    // ==========================================
    '/mapa-interactivo' => '03_vistas/pasajero/mapa-interactivo.php',
    '/pasajero/mapa-interactivo' => '03_vistas/pasajero/mapa-interactivo.php',
    '/pasajero/buscar-viajes-mapa' => '03_vistas/pasajero/buscar-viajes-mapa.php',
    '/pasajero/seguimiento-viaje-mapa' => '03_vistas/pasajero/seguimiento-viaje-mapa.php',

    // ==========================================
    // RUTAS DE API - PASAJERO
    // ==========================================
    '/api/pasajero/solicitar-viaje' => '04_api/pasajero/solicitar-viaje.php',
    '/api/pasajero/obtener-viajes' => '04_api/pasajero/obtener-viajes.php',
    '/api/pasajero/obtener-reservas' => '04_api/pasajero/obtener-reservas.php',

    // ==========================================
    // RUTAS DE CONDUCTOR
    // ==========================================
    '/conductor/panel' => '03_vistas/conductor/panel.php',
    '/conductor/crear-viaje' => '03_vistas/conductor/crear-viaje.php',
    '/conductor/mis-viajes' => '03_vistas/conductor/mis-viajes.php',
    '/conductor/viaje-en-curso' => '03_vistas/conductor/viaje-en-curso.php',
    '/conductor/ganancias' => '03_vistas/conductor/ganancias.php',
    '/conductor/perfil' => '03_vistas/conductor/perfil.php',
    '/conductor/calificaciones' => '03_vistas/conductor/calificaciones.php',
    '/conductor/documentos' => '03_vistas/conductor/documentos.php',
    
    // ==========================================
    // RUTAS DE ADMINISTRADOR
    // ==========================================
    '/admin/panel' => '03_vistas/administrador/panel.php',
    '/administrador/panel' => '03_vistas/administrador/panel.php',
    '/admin/usuarios' => '03_vistas/administrador/usuarios.php',
    '/administrador/usuarios' => '03_vistas/administrador/usuarios.php',
    '/admin/viajes' => '03_vistas/administrador/viajes.php',
    '/administrador/viajes' => '03_vistas/administrador/viajes.php',
    '/admin/detalle-viaje' => '03_vistas/administrador/detalle-viaje.php',
    '/administrador/detalle-viaje' => '03_vistas/administrador/detalle-viaje.php',
    '/admin/reportes' => '03_vistas/administrador/reportes.php',
    '/administrador/reportes' => '03_vistas/administrador/reportes.php',
    '/admin/perfil' => '03_vistas/administrador/perfil.php',
    '/administrador/perfil' => '03_vistas/administrador/perfil.php',
    '/admin/detalle-usuario' => '03_vistas/administrador/detalle-usuario.php',
    '/administrador/detalle-usuario' => '03_vistas/administrador/detalle-usuario.php',
    '/administrador/gestionar-reservas' => '03_vistas/administrador/gestionar-reservas.php',
    '/admin/gestionar-reservas' => '03_vistas/administrador/gestionar-reservas.php',
    '/administrador/gestion-reservas' => '03_vistas/administrador/gestionar-reservas.php',
    '/admin/gestion-reservas' => '03_vistas/administrador/gestionar-reservas.php',
    '/administrador/gestion-pagos' => '03_vistas/administrador/gestion-pagos.php',
    '/admin/gestion-pagos' => '03_vistas/administrador/gestion-pagos.php',
    '/administrador/configuracion' => '03_vistas/administrador/configuracion.php',
    '/admin/configuracion' => '03_vistas/administrador/configuracion.php',
    '/administrador/logs' => '03_vistas/administrador/logs.php',
    '/admin/logs' => '03_vistas/administrador/logs.php',
    '/administrador/gestion-conductores' => '03_vistas/administrador/gestion-conductores.php',
    '/admin/gestion-conductores' => '03_vistas/administrador/gestion-conductores.php',
    '/administrador/penalizaciones' => '03_vistas/administrador/penalizaciones.php',
    '/admin/penalizaciones' => '03_vistas/administrador/penalizaciones.php',
    '/administrador/verificacion' => '03_vistas/administrador/verificacion.php',
    '/admin/verificacion' => '03_vistas/administrador/verificacion.php',
    '/admin/dashboard-monitoreo' => '03_vistas/administrador/dashboard-monitoreo.php',
    '/administrador/dashboard-monitoreo' => '03_vistas/administrador/dashboard-monitoreo.php',

    // Redirecciones antiguas fusionadas
    '/admin/pagos-en-vivo' => function() { redirigir('/admin/dashboard-monitoreo'); },
    '/administrador/pagos-en-vivo' => function() { redirigir('/administrador/dashboard-monitoreo'); },
    '/administrador/gestion-vehiculos' => '03_vistas/administrador/gestion-vehiculos.php',
    '/admin/gestion-vehiculos' => '03_vistas/administrador/gestion-vehiculos.php',
    '/administrador/actividad' => '03_vistas/administrador/actividad.php',
    '/admin/actividad' => '03_vistas/administrador/actividad.php',

    // ==========================================
    // RUTAS DE API - ADMINISTRADOR
    // ==========================================
    '/api/admin/cambiar-estado-usuario' => '04_api/admin/cambiar-estado-usuario.php',
    '/api/admin/eliminar-usuario' => '04_api/admin/eliminar-usuario.php',
    '/api/admin/cancelar-viaje' => '04_api/admin/cancelar-viaje.php',
    '/api/admin/verificar-conductor' => '04_api/admin/verificar-conductor.php',
    '/api/admin/obtener-conductores-activos' => '04_api/admin/obtener-conductores-activos.php',
    '/api/admin/obtener-estadisticas-vivo' => '04_api/admin/obtener-estadisticas-vivo.php',
    '/api/admin/obtener-alertas-sistema' => '04_api/admin/obtener-alertas-sistema.php',
    '/api/admin/descartar-alerta' => '04_api/admin/descartar-alerta.php',

    // ==========================================
    // PERFILES PÚBLICOS
    // ==========================================
    '/perfil-conductor' => '03_vistas/publico/perfil-conductor.php',
    '/perfil-pasajero' => '03_vistas/publico/perfil-pasajero.php',

    // ==========================================
    // RUTAS DE ERRORES
    // ==========================================
    '/403' => '03_vistas/errores/403.php',
    '/500' => '03_vistas/errores/500.php',
    '/404' => '03_vistas/404.php',
];

// ========================================
// VERIFICAR SI LA RUTA EXISTE
// ========================================
if (array_key_exists($ruta, $rutas_disponibles)) {
    $archivo = __DIR__ . '/' . $rutas_disponibles[$ruta];
    
    // Rutas públicas (no requieren login)
    $rutas_publicas = [
        '/login',
        '/login-admin',
        '/admin/login',
        '/registro',
        '/inicio-publico',
        '/landing',
        '/asistente',
        '/procesar-login',
        '/procesar-login-admin',
        '/procesar-registro',
        '/registro-procesar',
        '/recuperar-contrasena',
        '/verificar-codigo',
        '/procesar-recuperacion',
        '/procesar-verificacion-codigo',
        '/restablecer-password',
        '/verificar-email',
        '/salir',
        '/cerrar-sesion',
        '/login-google',
        '/callback-google',
        '/403',
        '/500',
        '/404'
    ];
    
    // Si la ruta NO es pública, verificar autenticación
    if (!in_array($ruta, $rutas_publicas)) {
        if (!estaLogueado()) {
            header('Location: ' . URL_APP . '/login');
            exit;
        }
        
        // Verificar permisos de pasajero
        if (strpos($ruta, '/pasajero') === 0 && !esPasajero()) {
            redirigirAPanelCorrecto();
            exit;
        }
        
        // Verificar permisos de conductor
        if (strpos($ruta, '/conductor') === 0 && !esConductor()) {
            redirigirAPanelCorrecto();
            exit;
        }
        
        // Verificar permisos de admin
        if ((strpos($ruta, '/admin') === 0 || strpos($ruta, '/administrador') === 0) && !esAdmin()) {
            redirigirAPanelCorrecto();
            exit;
        }
    }
    
    // Cargar el archivo si existe
    if (file_exists($archivo)) {
        require_once $archivo;
    } else {
        http_response_code(404);
        registrarLog("Archivo no encontrado: $archivo para ruta: $ruta", 'error');
        require_once __DIR__ . '/03_vistas/404.php';
    }
} else {
    // Ruta no encontrada en el array
    http_response_code(404);
    registrarLog("Ruta no definida: $ruta", 'warning');
    
    $archivo404 = __DIR__ . '/03_vistas/404.php';
    if (file_exists($archivo404)) {
        require_once $archivo404;
    } else {
        echo "<!DOCTYPE html>
        <html lang='es'>
        <head>
            <meta charset='UTF-8'>
            <title>404 - Página no encontrada</title>
            <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
            <style>
                body {
                    background: linear-gradient(135deg, #1d2446ff 0%, #0c1682ff 100%);
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                .error-box {
                    background: white;
                    padding: 3rem;
                    border-radius: 20px;
                    text-align: center;
                    max-width: 500px;
                    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
                }
            </style>
        </head>
        <body>
            <div class='error-box'>
                <h1 style='font-size: 72px; color: #0c184fff;'>404</h1>
                <h3>Página no encontrada</h3>
                <p class='text-muted'>La ruta <strong>" . htmlspecialchars($ruta) . "</strong> no existe.</p>
                " . (estaLogueado() ? "
                <a href='" . URL_APP . "' class='btn btn-primary'>← Volver al panel</a>
                " : "
                <a href='" . URL_APP . "/login' class='btn btn-primary'>← Ir al login</a>
                ") . "
            </div>
        </body>
        </html>";
    }
}
