<?php
/**
 * Navbar exclusivo para Administrador - CORREGIDO
 * Tema: Negro y blanco con colores para detalles
 * CAMBIO: Línea de cerrar sesión actualizada
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar que esté logueado y sea administrador
if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

// Obtener información completa del usuario actual
$usuario = obtenerUsuarioActual();

// Obtener estadísticas adicionales del usuario
try {
    $bd = BaseDatos::obtenerInstancia();

    // Estadísticas del usuario
    $sqlEstadisticasUsuario = "SELECT
            COUNT(*) as total_viajes,
            COUNT(CASE WHEN estado = 'completado' THEN 1 END) as viajes_completados,
            COUNT(CASE WHEN estado = 'cancelado' THEN 1 END) as viajes_cancelados,
            COALESCE(AVG(calificacion), 0) as calificacion_promedio,
            COUNT(CASE WHEN tipo_usuario = 'conductor' AND estado = 'activo' AND verificado = 1 THEN 1 END) as conductores_verificados,
            COUNT(CASE WHEN tipo_usuario = 'pasajero' AND estado = 'activo' THEN 1 END) as pasajeros_activos,
            COALESCE(SUM(precio_total), 0) as ingresos_totales,
            DATE(fecha_registro) as fecha_registro
        FROM viajes v
        WHERE v.conductor_id = ?
        UNION ALL
        SELECT
            COUNT(*) as total_viajes,
            COUNT(CASE WHEN estado = 'completado' THEN 1 END) as viajes_completados,
            COUNT(CASE WHEN estado = 'cancelado' THEN 1 END) as viajes_cancelados,
            COALESCE(AVG(calificacion), 0) as calificacion_promedio,
            0 as conductores_verificados,
            0 as pasajeros_activos,
            0 as ingresos_totales,
            ? fecha_registro
        FROM usuarios u
        WHERE u.id = ?";

    $estadisticasUsuario = $bd->obtenerUno($sqlEstadisticasUsuario, [$usuario['id']]);

    // Última actividad
    $sqlUltimaActividad = "SELECT
            DATE(fecha_ultima_conexion) as ultima_conexion,
            DATE(fecha_ultima_conexion) as hoy_conectado
        FROM usuarios
        WHERE id = ?";

    $ultimaActividad = $bd->obtenerUno($sqlUltimaActividad, [$usuario['id']]);

} catch (Exception $e) {
    $estadisticasUsuario = [
        'total_viajes' => 0,
        'viajes_completados' => 0,
        'viajes_cancelados' => 0,
        'calificacion_promedio' => 0,
        'conductores_verificados' => 0,
        'pasajeros_activos' => 0,
        'ingresos_totales' => 0,
        'fecha_registro' => $usuario['fecha_registro'] ?? null
    ];

    $ultimaActividad = [
        'ultima_conexion' => null,
        'hoy_conectado' => false
    ];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?? 'Panel de Administración' ?> - <?= NOMBRE_APP ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Variables de colores para administrador */
        :root {
            --admin-primary: #000000;
            --admin-secondary: #1a1a1a;
            --admin-tertiary: #2d2d2d;
            --admin-quaternary: #404040;
            --admin-light: #f8f9fa;
            --admin-white: #ffffff;
            --admin-gray-light: #e9ecef;
            --admin-gray: #6c757d;
            --admin-gray-dark: #343a40;
            --admin-accent-blue: #007bff;
            --admin-accent-green: #28a745;
            --admin-accent-red: #dc3545;
            --admin-accent-yellow: #ffc107;
            --admin-accent-orange: #fd7e14;
            --admin-accent-purple: #6f42c1;
            --admin-gradient: linear-gradient(135deg, #000000 0%, #1a1a1a 50%, #2d2d2d 100%);
            --admin-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            --admin-border: rgba(0, 0, 0, 0.1);
        }

        /* Navbar principal */
        .navbar-admin {
            background: var(--admin-gradient) !important;
            box-shadow: var(--admin-shadow);
            border-bottom: 2px solid var(--admin-accent-blue);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1030;
            backdrop-filter: blur(10px);
        }

        .navbar-admin .navbar-brand {
            color: var(--admin-white) !important;
            font-weight: 800;
            font-size: 1.5rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.3s ease;
        }

        .navbar-admin .navbar-brand:hover {
            transform: translateY(-2px);
            color: var(--admin-accent-blue) !important;
        }

        .navbar-admin .navbar-brand i {
            background: var(--admin-accent-blue);
            color: var(--admin-white);
            padding: 0.5rem;
            border-radius: 12px;
            font-size: 1.2rem;
        }

        .navbar-admin .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600;
            padding: 0.75rem 1rem !important;
            margin: 0 0.25rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .navbar-admin .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: var(--admin-white) !important;
            transform: translateY(-1px);
        }

        .navbar-admin .nav-link.active {
            background: var(--admin-accent-blue);
            color: var(--admin-white) !important;
            box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
        }

        .navbar-admin .nav-link i {
            margin-right: 0.5rem;
            font-size: 1rem;
        }

        /* Dropdown menú */
        .navbar-admin .dropdown-menu {
            background: var(--admin-white);
            border: 1px solid var(--admin-border);
            border-radius: 16px;
            box-shadow: var(--admin-shadow);
            padding: 1rem;
            min-width: 280px;
            margin-top: 0.5rem;
        }

        .navbar-admin .dropdown-item {
            color: var(--admin-secondary);
            padding: 0.75rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .navbar-admin .dropdown-item:hover {
            background: var(--admin-gray-light);
            color: var(--admin-primary);
            transform: translateX(5px);
        }

        .navbar-admin .dropdown-item i {
            width: 20px;
            text-align: center;
            color: var(--admin-accent-blue);
        }

        .navbar-admin .dropdown-divider {
            border-color: var(--admin-border);
            margin: 0.5rem 0;
        }

        /* User section */
        .navbar-admin .user-section {
            padding: 1rem;
            background: var(--admin-gray-light);
            border-radius: 12px;
            margin-bottom: 0.5rem;
        }

        .navbar-admin .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .navbar-admin .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--admin-accent-blue);
            color: var(--admin-white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.1rem;
        }

        .navbar-admin .user-details h6 {
            margin: 0;
            color: var(--admin-primary);
            font-weight: 700;
            font-size: 0.95rem;
        }

        .navbar-admin .user-details small {
            color: var(--admin-gray);
            font-size: 0.8rem;
        }

        .navbar-admin .user-status {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            background: var(--admin-accent-green);
            color: var(--admin-white);
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-top: 0.25rem;
        }

        /* Mobile responsive mejorado */
        @media (max-width: 991.98px) {
            .navbar-admin {
                padding: 0.5rem 0;
            }

            .navbar-admin .navbar-brand {
                font-size: 1.1rem;
            }

            .navbar-admin .navbar-brand img {
                height: 30px;
            }

            .navbar-admin .nav-link {
                padding: 0.6rem 0.8rem !important;
                margin: 0.05rem 0;
                font-size: 0.9rem;
            }

            .navbar-admin .dropdown-menu {
                min-width: 250px;
                padding: 0.75rem;
                max-height: calc(100vh - 100px);
                overflow-y: auto;
            }

            .navbar-admin .user-info {
                flex-direction: column;
                text-align: center;
            }

            .navbar-admin .user-avatar {
                width: 60px;
                height: 60px;
                font-size: 1.5rem;
                margin-bottom: 0.5rem;
            }

            .navbar-admin .user-section {
                padding: 1rem 0.75rem;
            }

            /* Fix para menú móvil */
            .navbar-nav {
                padding: 1rem 0;
            }

            .navbar-nav .nav-item {
                margin-bottom: 0.25rem;
            }

            .navbar-nav .dropdown-item {
                padding: 0.6rem 0.8rem;
            }
        }

        /* Animaciones */
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .navbar-admin {
            animation: slideDown 0.5s ease-out;
        }

        /* Badge para notificaciones */
        .navbar-admin .badge {
            position: absolute;
            top: 8px;
            right: 8px;
            background: var(--admin-accent-red);
            color: var(--admin-white);
            font-size: 0.7rem;
            padding: 0.2rem 0.4rem;
            border-radius: 10px;
            font-weight: 700;
        }

        /* Navbar toggler personalizado */
        .navbar-admin .navbar-toggler {
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
        }

        .navbar-admin .navbar-toggler:focus {
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        .navbar-admin .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28255, 255, 255, 1%29' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-admin">
        <div class="container-fluid">
            <!-- Logo -->
            <a class="navbar-brand" href="<?= URL_APP ?>/administrador/panel">
                <i class="fas fa-shield-alt"></i>
                <?= NOMBRE_APP ?> Admin
            </a>

            <!-- Botón móvil -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarAdmin" aria-controls="navbarAdmin" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Menú -->
            <div class="collapse navbar-collapse" id="navbarAdmin">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'panel.php' ? 'active' : '' ?>"
                           href="<?= URL_APP ?>/administrador/panel">
                            <i class="fas fa-tachometer-alt"></i> Panel
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" 
                           href="#" 
                           id="gestionDropdown" 
                           role="button"
                           data-bs-toggle="dropdown"
                           aria-expanded="false">
                            <i class="fas fa-cogs"></i> Gestión
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="gestionDropdown">
                            <li>
                                <a class="dropdown-item" href="<?= URL_APP ?>/administrador/usuarios">
                                    <i class="fas fa-users"></i> 
                                    <div>
                                        <div>Usuarios</div>
                                        <small class="text-muted d-block">Administrar cuentas</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= URL_APP ?>/administrador/viajes">
                                    <i class="fas fa-route"></i> 
                                    <div>
                                        <div>Viajes</div>
                                        <small class="text-muted d-block">Supervisar rutas</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= URL_APP ?>/administrador/gestion-conductores">
                                    <i class="fas fa-user-tie"></i> 
                                    <div>
                                        <div>Conductores</div>
                                        <small class="text-muted d-block">Gestionar y monitorear</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= URL_APP ?>/administrador/gestion-vehiculos">
                                    <i class="fas fa-car"></i> 
                                    <div>
                                        <div>Vehículos</div>
                                        <small class="text-muted d-block">Verificar documentos</small>
                                    </div>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard-monitoreo.php' ? 'active' : '' ?>"
                           href="<?= URL_APP ?>/administrador/dashboard-monitoreo">
                            <i class="fas fa-chart-line"></i> Monitoreo
                            <span class="badge bg-danger ms-1">LIVE</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'reportes.php' ? 'active' : '' ?>"
                           href="<?= URL_APP ?>/administrador/reportes">
                            <i class="fas fa-chart-bar"></i> Reportes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'configuracion.php' ? 'active' : '' ?>"
                           href="<?= URL_APP ?>/administrador/configuracion">
                            <i class="fas fa-cog"></i> Configuración
                        </a>
                    </li>
                </ul>

                <!-- Usuario -->
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" 
                           href="#"
                           id="userDropdown" 
                           role="button" 
                           data-bs-toggle="dropdown"
                           aria-expanded="false">
                            <div class="user-avatar">
                                <?= strtoupper(substr($usuario['nombre'], 0, 1)) ?>
                            </div>
                            <span class="d-none d-md-inline"><?= htmlspecialchars($usuario['nombre']) ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li class="user-section">
                                <div class="user-info">
                                    <div class="user-avatar">
                                        <?= strtoupper(substr($usuario['nombre'], 0, 1)) ?>
                                    </div>
                                    <div class="user-details">
                                        <h6><?= htmlspecialchars($usuario['nombre']) ?></h6>
                                        <small>Administrador</small>
                                        <div class="user-status">En línea</div>
                                    </div>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="<?= URL_APP ?>/administrador/perfil">
                                    <i class="fas fa-user"></i> Mi Perfil
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= URL_APP ?>/administrador/configuracion">
                                    <i class="fas fa-cog"></i> Configuración
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= URL_APP ?>/administrador/actividad">
                                    <i class="fas fa-history"></i> Mi Actividad
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <!-- ✅ CORREGIDO: Ruta correcta para cerrar sesión -->
                                <a class="dropdown-item text-danger" href="<?= URL_APP ?>/cerrar-sesion">
                                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                                </a>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Bootstrap JS - DEBE IR ANTES de cualquier otro script -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Inicialización mejorada para móvil y escritorio
        document.addEventListener('DOMContentLoaded', function() {
            // Asegurarse de que Bootstrap esté cargado
            if (typeof bootstrap !== 'undefined') {
                // Inicializar todos los dropdowns
                const dropdownElementList = document.querySelectorAll('[data-bs-toggle="dropdown"]');
                const dropdownList = [...dropdownElementList].map(dropdownToggleEl => {
                    return new bootstrap.Dropdown(dropdownToggleEl, {
                        autoClose: true,
                        reference: 'toggle'
                    });
                });

                console.log('✅ Dropdowns inicializados correctamente:', dropdownList.length);

                // Manejar el colapso del navbar en móviles
                const navbarCollapse = document.getElementById('navbarAdmin');
                const navLinks = document.querySelectorAll('.navbar-nav .nav-link:not(.dropdown-toggle)');
                const dropdownToggles = document.querySelectorAll('.dropdown-toggle');

                // Cerrar menú móvil al hacer clic en links regulares
                navLinks.forEach(link => {
                    link.addEventListener('click', function() {
                        if (window.innerWidth < 992) {
                            const bsCollapse = new bootstrap.Collapse(navbarCollapse, {
                                toggle: false
                            });
                            bsCollapse.hide();
                        }
                    });
                });

                // Mejorar comportamiento de dropdowns en móvil
                dropdownToggles.forEach(toggle => {
                    toggle.addEventListener('click', function(e) {
                        if (window.innerWidth < 992) {
                            // Prevenir que se cierre el navbar principal automáticamente
                            e.stopPropagation();
                        }
                    });
                });

                // Fix para el comportamiento del menú móvil
                const navbarToggler = document.querySelector('.navbar-toggler');
                if (navbarToggler) {
                    navbarToggler.addEventListener('click', function() {
                        // Asegurarse de que el menú sea accesible en móviles
                        setTimeout(() => {
                            if (navbarCollapse.classList.contains('show')) {
                                navbarCollapse.style.height = 'auto';
                                navbarCollapse.style.overflow = 'visible';
                            }
                        }, 300);
                    });
                }

                // Manejar cambio de tamaño de ventana
                window.addEventListener('resize', function() {
                    if (window.innerWidth >= 992) {
                        // Resetear estilos móviles en escritorio
                        navbarCollapse.style.height = '';
                        navbarCollapse.style.overflow = '';
                    }
                });

                // Solución para iOS Safari
                if (/iPad|iPhone|iPod/.test(navigator.userAgent)) {
                    document.body.addEventListener('touchstart', function() {});
                }

            } else {
                console.error('❌ Bootstrap no está cargado');
            }
        });

        // Prevenir problemas con el scroll en móviles
        document.addEventListener('show.bs.dropdown', function(e) {
            if (window.innerWidth < 992) {
                const dropdown = e.target.nextElementSibling;
                if (dropdown) {
                    dropdown.style.maxHeight = '50vh';
                    dropdown.style.overflowY = 'auto';
                }
            }
        });

        // Resetear dropdown al cerrar
        document.addEventListener('hide.bs.dropdown', function(e) {
            if (window.innerWidth < 992) {
                const dropdown = e.target.nextElementSibling;
                if (dropdown) {
                    dropdown.style.maxHeight = '';
                    dropdown.style.overflowY = '';
                }
            }
        });
    </script>
</body>
</html>