<?php
/**
 * Panel de Control - Administrador
 */
require_once __DIR__ . '/../../01_configuracion/config.php';
verificarAcceso('admin');

// Verificar que esté logueado y sea admin
if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// Obtener estadísticas generales
$sqlEstadisticas = "SELECT
    (SELECT COUNT(*) FROM usuarios WHERE tipo_usuario = 'pasajero') as total_pasajeros,
    (SELECT COUNT(*) FROM usuarios WHERE tipo_usuario = 'conductor') as total_conductores,
    (SELECT COUNT(*) FROM usuarios WHERE estado = 'activo') as usuarios_activos,
    (SELECT COUNT(*) FROM viajes WHERE estado = 'activo') as viajes_activos,
    (SELECT COUNT(*) FROM viajes WHERE estado = 'completado') as viajes_completados,
    (SELECT COUNT(*) FROM reservas WHERE estado = 'confirmada') as reservas_activas,
    (SELECT COUNT(*) FROM reservas WHERE estado = 'completada') as reservas_completadas,
    (SELECT SUM(precio_total) FROM reservas WHERE estado IN ('confirmada', 'completada')) as ingresos_totales,
    (SELECT COUNT(*) FROM vehiculos WHERE estado = 'activo') as vehiculos_activos,
    (SELECT AVG(calificacion) FROM valoraciones) as calificacion_promedio";

$estadisticas = $bd->obtenerUno($sqlEstadisticas);

// Usuarios recientes
$sqlUsuariosRecientes = "SELECT id, nombre, email, tipo_usuario, estado, fecha_registro
                         FROM usuarios
                         ORDER BY fecha_registro DESC
                         LIMIT 5";
$usuariosRecientes = $bd->obtenerTodos($sqlUsuariosRecientes);

// Viajes recientes
$sqlViajesRecientes = "SELECT v.*, u.nombre as conductor_nombre,
                       (SELECT COUNT(*) FROM reservas WHERE viaje_id = v.id AND estado = 'confirmada') as total_reservas
                       FROM viajes v
                       INNER JOIN usuarios u ON v.conductor_id = u.id
                       ORDER BY v.fecha_creacion DESC
                       LIMIT 5";
$viajesRecientes = $bd->obtenerTodos($sqlViajesRecientes);

// Actividad del sistema (últimas 24 horas)
$sqlActividad = "SELECT
    (SELECT COUNT(*) FROM usuarios WHERE DATE(fecha_registro) = CURDATE()) as nuevos_usuarios_hoy,
    (SELECT COUNT(*) FROM viajes WHERE DATE(fecha_creacion) = CURDATE()) as nuevos_viajes_hoy,
    (SELECT COUNT(*) FROM reservas WHERE DATE(fecha_reserva) = CURDATE()) as nuevas_reservas_hoy,
    (SELECT COUNT(*) FROM valoraciones WHERE DATE(fecha_valoracion) = CURDATE()) as nuevas_valoraciones_hoy";
$actividad = $bd->obtenerUno($sqlActividad);

$titulo = 'Panel de Administración';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title><?= $titulo ?> - <?= NOMBRE_APP ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        #mapa-interactivo {
            height: 400px;
            border-radius: 16px;
            overflow: hidden;
            border: 2px solid var(--admin-border);
            background: var(--admin-white);
        }
    </style>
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

        body {
            background: var(--admin-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        /* Page header */
        .page-header {
            background: var(--admin-gradient);
            color: var(--admin-white);
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: var(--admin-shadow);
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.05) 0%, transparent 70%);
            border-radius: 50%;
        }

        .page-header h2 {
            font-weight: 800;
            margin: 0;
            position: relative;
            z-index: 1;
            font-size: 2.2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-header h2 i {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.75rem;
            border-radius: 15px;
            font-size: 1.5rem;
        }

        /* Cards */
        .card {
            background: var(--admin-white);
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--admin-border);
            transition: all 0.3s ease;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .card-header {
            background: var(--admin-tertiary) !important;
            color: var(--admin-white);
            border: none;
            padding: 1.5rem;
            font-weight: 700;
            font-size: 1.2rem;
            border-radius: 20px 20px 0 0 !important;
        }

        .card-header.bg-primary {
            background: var(--admin-accent-blue) !important;
        }

        .card-header.bg-success {
            background: var(--admin-accent-green) !important;
        }

        .card-header.bg-warning {
            background: var(--admin-accent-yellow) !important;
            color: var(--admin-secondary);
        }

        .card-header.bg-danger {
            background: var(--admin-accent-red) !important;
        }

        .card-header.bg-secondary {
            background: var(--admin-quaternary) !important;
        }

        .card-body {
            padding: 2rem;
        }

        /* Stat cards */
        .stat-card {
            border: none;
            border-radius: 20px;
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            border-radius: 20px 20px 0 0;
        }

        .stat-card.primary::before { background: var(--admin-accent-blue); }
        .stat-card.success::before { background: var(--admin-accent-green); }
        .stat-card.warning::before { background: var(--admin-accent-yellow); }
        .stat-card.danger::before { background: var(--admin-accent-red); }
        .stat-card.info::before { background: var(--admin-accent-purple); }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.2);
        }

        .stat-card .card-body {
            padding: 1.5rem;
        }

        .stat-card h2 {
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        /* Quick access buttons */
        .quick-access {
            background: var(--admin-white);
            border: 2px solid var(--admin-gray-light);
            border-radius: 16px;
            padding: 1.5rem;
            text-decoration: none;
            color: var(--admin-secondary);
            transition: all 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
        }

        .quick-access:hover {
            transform: translateY(-6px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            border-color: var(--admin-accent-blue);
            color: var(--admin-accent-blue);
        }

        .quick-access i {
            font-size: 2.5rem;
            opacity: 0.8;
        }

        .quick-access:hover i {
            opacity: 1;
        }

        /* Tables */
        .table {
            background: var(--admin-white);
            border-radius: 12px;
            overflow: hidden;
        }

        .table thead th {
            background: var(--admin-quaternary);
            color: var(--admin-white);
            border: none;
            font-weight: 600;
            padding: 1rem;
        }

        .table tbody tr {
            transition: background-color 0.2s ease;
        }

        .table tbody tr:hover {
            background: var(--admin-gray-light);
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
            border-top: 1px solid var(--admin-gray-light);
        }

        /* Badges */
        .badge {
            font-weight: 600;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
        }

        /* Buttons */
        .btn {
            border-radius: 12px;
            font-weight: 600;
            padding: 0.6rem 1.5rem;
            transition: all 0.3s ease;
            border: none;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }


        /* Loading states */
        .loading-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 200px;
            color: var(--admin-gray);
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card {
            animation: fadeInUp 0.6s ease-out;
        }

        .card:nth-child(1) { animation-delay: 0.1s; }
        .card:nth-child(2) { animation-delay: 0.2s; }
        .card:nth-child(3) { animation-delay: 0.3s; }
        .card:nth-child(4) { animation-delay: 0.4s; }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header {
                padding: 1.5rem;
                text-align: center;
            }

            .page-header h2 {
                font-size: 1.8rem;
                justify-content: center;
            }

            .card-body {
                padding: 1.5rem;
            }

            .stat-card {
                margin-bottom: 1rem;
            }
        }
    </style>
</head>
<body>
  
<?php include __DIR__ . '/../includes/navbar-admin.php'; ?>

    <div class="container mt-4 mb-5">
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><i class="fas fa-crown"></i> Panel de Administración</h2>
                    <p class="mb-0 opacity-75">Control y gestión total del sistema ConectaRuta</p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="text-end">
                        <h5 class="mb-0"><?= date('d/m/Y') ?></h5>
                        <small class="opacity-75"><?= date('H:i') ?> - Última actualización</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estadísticas principales -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card stat-card primary">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Total Usuarios</h6>
                                <h2 class="mb-0"><?= $estadisticas['usuarios_activos'] ?></h2>
                                <small class="text-muted">Usuarios activos</small>
                            </div>
                            <i class="fas fa-users fa-3x" style="color: var(--admin-accent-blue); opacity: 0.2;"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card stat-card success">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Conductores</h6>
                                <h2 class="mb-0"><?= $estadisticas['total_conductores'] ?></h2>
                                <small class="text-muted">Registrados</small>
                            </div>
                            <i class="fas fa-user-tie fa-3x" style="color: var(--admin-accent-green); opacity: 0.2;"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card stat-card warning">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Viajes Activos</h6>
                                <h2 class="mb-0"><?= $estadisticas['viajes_activos'] ?></h2>
                                <small style="color: var(--admin-accent-green);"><?= $estadisticas['viajes_completados'] ?> completados</small>
                            </div>
                            <i class="fas fa-route fa-3x" style="color: var(--admin-accent-yellow); opacity: 0.2;"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card stat-card danger">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Ingresos Totales</h6>
                                <h2 class="mb-0" style="color: var(--admin-accent-green);"><?= formatearPrecio($estadisticas['ingresos_totales'] ?? 0) ?></h2>
                                <small class="text-muted"><?= $estadisticas['reservas_completadas'] ?> reservas</small>
                            </div>
                            <i class="fas fa-dollar-sign fa-3x" style="color: var(--admin-accent-green); opacity: 0.2;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actividad de hoy -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-line"></i> Actividad de Hoy</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3">
                                <h3 style="color: var(--admin-accent-blue);"><?= $actividad['nuevos_usuarios_hoy'] ?></h3>
                                <small class="text-muted">Nuevos Usuarios</small>
                            </div>
                            <div class="col-md-3">
                                <h3 style="color: var(--admin-accent-yellow);"><?= $actividad['nuevos_viajes_hoy'] ?></h3>
                                <small class="text-muted">Nuevos Viajes</small>
                            </div>
                            <div class="col-md-3">
                                <h3 style="color: var(--admin-accent-green);"><?= $actividad['nuevas_reservas_hoy'] ?></h3>
                                <small class="text-muted">Nuevas Reservas</small>
                            </div>
                            <div class="col-md-3">
                                <h3 style="color: var(--admin-accent-purple);"><?= $actividad['nuevas_valoraciones_hoy'] ?></h3>
                                <small class="text-muted">Nuevas Valoraciones</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Usuarios recientes -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-user-plus"></i> Usuarios Recientes</h5>
                            <a href="<?= URL_APP ?>/administrador/usuarios" class="btn btn-sm btn-light">Ver todos</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($usuariosRecientes)): ?>
                            <p class="text-muted mb-0">No hay usuarios recientes</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Nombre</th>
                                            <th>Email</th>
                                            <th>Tipo</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($usuariosRecientes as $usr): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($usr['nombre']) ?></td>
                                                <td><small><?= htmlspecialchars($usr['email']) ?></small></td>
                                                <td>
                                                    <span class="badge bg-<?= $usr['tipo_usuario'] === 'conductor' ? 'warning' : 'info' ?>">
                                                        <?= ucfirst($usr['tipo_usuario']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= $usr['estado'] === 'activo' ? 'success' : 'danger' ?>">
                                                        <?= ucfirst($usr['estado']) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Viajes recientes -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-warning">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-route"></i> Viajes Recientes</h5>
                            <a href="<?= URL_APP ?>/administrador/viajes" class="btn btn-sm btn-dark">Ver todos</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($viajesRecientes)): ?>
                            <p class="text-muted mb-0">No hay viajes recientes</p>
                        <?php else: ?>
                            <?php foreach ($viajesRecientes as $viaje): ?>
                                <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                                    <div>
                                        <h6 class="mb-1">
                                            <?= htmlspecialchars($viaje['origen']) ?> → <?= htmlspecialchars($viaje['destino']) ?>
                                        </h6>
                                        <small class="text-muted">
                                            <i class="fas fa-user"></i> <?= htmlspecialchars($viaje['conductor_nombre']) ?><br>
                                            <i class="fas fa-calendar"></i> <?= formatearFecha($viaje['fecha_viaje'], 'corto') ?>
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-<?= $viaje['estado'] === 'activo' ? 'success' : 'secondary' ?>">
                                            <?= ucfirst($viaje['estado']) ?>
                                        </span>
                                        <div class="mt-1">
                                            <small><?= $viaje['total_reservas'] ?> reservas</small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Accesos rápidos -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-secondary">
                        <h5 class="mb-0"><i class="fas fa-bolt"></i> Accesos Rápidos</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-2 col-6 mb-3">
                                <a href="<?= URL_APP ?>/administrador/usuarios" class="quick-access">
                                    <i class="fas fa-users" style="color: var(--admin-accent-blue);"></i>
                                    <p class="mb-0 small fw-bold">Gestionar Usuarios</p>
                                </a>
                            </div>
                            <div class="col-md-2 col-6 mb-3">
                                <a href="<?= URL_APP ?>/administrador/viajes" class="quick-access">
                                    <i class="fas fa-route" style="color: var(--admin-accent-yellow);"></i>
                                    <p class="mb-0 small fw-bold">Gestionar Viajes</p>
                                </a>
                            </div>
                            <div class="col-md-2 col-6 mb-3">
                                <a href="<?= URL_APP ?>/administrador/gestion-reservas" class="quick-access">
                                    <i class="fas fa-ticket-alt" style="color: var(--admin-accent-blue);"></i>
                                    <p class="mb-0 small fw-bold">Gestión de Reservas</p>
                                </a>
                            </div>
                            <div class="col-md-2 col-6 mb-3">
                                <a href="<?= URL_APP ?>/administrador/gestion-pagos" class="quick-access">
                                    <i class="fas fa-credit-card" style="color: var(--admin-accent-green);"></i>
                                    <p class="mb-0 small fw-bold">Gestión de Pagos</p>
                                </a>
                            </div>
                            <div class="col-md-2 col-6 mb-3">
                                <a href="<?= URL_APP ?>/administrador/reportes" class="quick-access">
                                    <i class="fas fa-chart-bar" style="color: var(--admin-accent-purple);"></i>
                                    <p class="mb-0 small fw-bold">Reportes</p>
                                </a>
                            </div>
                            <div class="col-md-2 col-6 mb-3">
                                <a href="<?= URL_APP ?>/administrador/gestion-conductores" class="quick-access">
                                    <i class="fas fa-user-tie" style="color: var(--admin-accent-orange);"></i>
                                    <p class="mb-0 small fw-bold">Gestionar Conductores</p>
                                </a>
                            </div>
                            <div class="col-md-2 col-6 mb-3">
                                <a href="<?= URL_APP ?>/administrador/configuracion" class="quick-access">
                                    <i class="fas fa-cog" style="color: var(--admin-gray);"></i>
                                    <p class="mb-0 small fw-bold">Configuración</p>
                                </a>
                            </div>
                            <div class="col-md-2 col-6 mb-3">
                                <a href="<?= URL_APP ?>/administrador/logs" class="quick-access">
                                    <i class="fas fa-file-alt" style="color: var(--admin-accent-red);"></i>
                                    <p class="mb-0 small fw-bold">Logs del Sistema</p>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel de Monitoreo en Tiempo Real -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-satellite-dish"></i> Monitoreo en Tiempo Real</h5>
                            <div>
                                <span class="badge" style="background: var(--admin-accent-green);">Conectado</span>
                                <button class="btn btn-sm btn-light" onclick="actualizarMonitoreo()" style="background: var(--admin-gray-light); color: var(--admin-secondary);">
                                    <i class="fas fa-sync"></i> Actualizar
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-12">
                                <h6><i class="fas fa-map-marked-alt"></i> Mapa Interactivo en Tiempo Real</h6>
                                <div id="mapa-interactivo">
                                    <div class="loading-placeholder d-flex align-items-center justify-content-center h-100">
                                        <div class="text-center">
                                            <div class="spinner-border text-primary" role="status"></div>
                                            <p class="mt-2">Cargando mapa interactivo...</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-3 col-6 text-center">
                                <h4 class="mb-0" id="viajes-activos-hoy" style="color: var(--admin-accent-green);">0</h4>
                                <small class="text-muted">Viajes Activos</small>
                            </div>
                            <div class="col-md-3 col-6 text-center">
                                <h4 class="mb-0" id="conductores-online" style="color: var(--admin-accent-blue);">0</h4>
                                <small class="text-muted">Conductores Online</small>
                            </div>
                            <div class="col-md-3 col-6 text-center">
                                <h4 class="mb-0" id="pasajeros-en-viaje" style="color: var(--admin-accent-yellow);">0</h4>
                                <small class="text-muted">Pasajeros en Viaje</small>
                            </div>
                            <div class="col-md-3 col-6 text-center">
                                <h4 class="mb-0" id="reservas-pendientes" style="color: var(--admin-accent-purple);">0</h4>
                                <small class="text-muted">Reservas Pendientes</small>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-12 text-center">
                                <a href="<?= URL_APP ?>/administrador/dashboard-monitoreo" class="btn btn-primary btn-lg">
                                    <i class="fas fa-chart-line"></i> Ver Panel Completo de Monitoreo
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alertas y Notificaciones del Sistema -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-warning">
                        <h5 class="mb-0"><i class="fas fa-bell"></i> Alertas del Sistema</h5>
                    </div>
                    <div class="card-body">
                        <div id="alertas-sistema">
                            <div class="loading-placeholder">
                                <div class="spinner-border" role="status" style="color: var(--admin-accent-yellow);">
                                    <span class="visually-hidden">Cargando alertas...</span>
                                </div>
                                <p class="mt-2">Cargando alertas del sistema...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/pie-admin.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  let mapaGoogle = null;
  let marcadoresConductores = [];

  async function cargarEstadisticasVivo() {
    const resp = await fetch('<?= URL_APP ?>/04_api/admin/obtener-estadisticas-vivo.php', { credentials: 'include' });
    const data = await resp.json(); if (!data.success) return;
    document.getElementById('viajes-activos-hoy').textContent = data.viajes_activos_hoy || 0;
    document.getElementById('pasajeros-en-viaje').textContent = data.pasajeros_en_viaje || 0;
    document.getElementById('conductores-online').textContent = data.conductores_online || 0;
    document.getElementById('reservas-pendientes').textContent = data.reservas_pendientes || 0;
    if (document.getElementById('ingresos-hoy')) document.getElementById('ingresos-hoy').textContent = '$' + (data.ingresos_dia || 0).toLocaleString('es-CO');
    if (document.getElementById('total-conductores-activos')) document.getElementById('total-conductores-activos').textContent = data.conductores_online || 0;
  }

  async function cargarAlertasSistema() {
    const resp = await fetch('<?= URL_APP ?>/04_api/admin/obtener-alertas-sistema.php', { credentials: 'include' });
    const data = await resp.json(); const container = document.getElementById('alertas-sistema');
    if (data.success && data.alertas.length) {
      let html = '<div class="list-group">';
      data.alertas.forEach(alerta => {
        const tipo = alerta.tipo === 'error' ? 'danger' : alerta.tipo === 'advertencia' ? 'warning' : 'info';
        html += `<div class="list-group-item">
          <div class="d-flex justify-content-between align-items-start">
            <div><h6 class="mb-1"><span class="badge bg-${tipo}">${alerta.tipo.toUpperCase()}</span> ${alerta.titulo}</h6>
              <p class="mb-1 small">${alerta.mensaje}</p><small class="text-muted"><i class="fas fa-clock"></i> ${alerta.fecha_hora}</small>
            </div><button class="btn btn-sm btn-outline-secondary" onclick="descartarAlerta(${alerta.id})"><i class="fas fa-times"></i></button>
          </div></div>`;
      }); html += '</div>'; container.innerHTML = html;
    } else {
      container.innerHTML = `<div class="text-center py-3"><i class="fas fa-check-circle fa-2x text-success mb-2"></i><p class="text-muted">No hay alertas activas</p></div>`;
    }
  }

  async function descartarAlerta(id) {
    await fetch('<?= URL_APP ?>/04_api/admin/descartar-alerta.php', { method:'POST', headers:{'Content-Type':'application/json'}, credentials:'include', body:JSON.stringify({ alerta_id:id }) });
    cargarAlertasSistema();
  }

  function inicializarMapaInteractivo() {
    const mapaDiv = document.getElementById('mapa-interactivo');
    if (!mapaDiv || mapaGoogle) return;
    mapaGoogle = new google.maps.Map(mapaDiv, { center:{lat:4.5709,lng:-74.2973}, zoom:6, mapTypeId:'roadmap' });
  }

  async function cargarConductoresActivos() {
    if (!mapaGoogle) inicializarMapaInteractivo();
    const resp = await fetch('<?= URL_APP ?>/04_api/admin/obtener-conductores-activos.php', { credentials:'include' });
    const data = await resp.json(); if (!data.success) return;

    marcadoresConductores.forEach(m => m.setMap(null)); marcadoresConductores = [];
    data.conductores.forEach(conductor => {
      const marker = new google.maps.Marker({
        position:{lat:conductor.ubicacion.lat,lng:conductor.ubicacion.lng},
        map: mapaGoogle,
        label: String(conductor.viaje.pasajeros || 0),
        title: conductor.conductor_nombre,
        icon:{ path:google.maps.SymbolPath.CIRCLE, scale:12,
          fillColor: conductor.estado_conexion==='online' ? '#10b981' : '#f59e0b',
          fillOpacity:1, strokeColor:'#fff', strokeWeight:3 }
      });
      const info = new google.maps.InfoWindow({
        content:`<div style="min-width:200px;font-family:'Segoe UI',sans-serif;">
          <h6 style="margin:0 0 6px 0;">${conductor.conductor_nombre}</h6>
          <p style="margin:0 0 6px 0;font-size:13px;color:#6b7280;">
            ${conductor.vehiculo.descripcion}<br>
            Estado: ${conductor.viaje.estado}<br>
            Pasajeros: ${conductor.viaje.pasajeros || 0}<br>
            Velocidad: ${conductor.ubicacion.velocidad || 0} km/h
          </p><small class="text-muted">Actualizado: ${conductor.ubicacion.ultima_actualizacion}</small></div>`
      });
      marker.addListener('click', () => info.open(mapaGoogle, marker));
      marcadoresConductores.push(marker);
    });
    if (data.estadisticas && document.getElementById('total-conductores-activos')) {
      document.getElementById('total-conductores-activos').textContent = data.estadisticas.conductores_online || data.estadisticas.total_conductores || 0;
    }
  }

  function actualizarMonitoreo() {
    cargarEstadisticasVivo();
    cargarAlertasSistema();
    cargarConductoresActivos();
  }

  document.addEventListener('DOMContentLoaded', () => {
    inicializarMapaInteractivo();
    actualizarMonitoreo();
    setInterval(actualizarMonitoreo, 30000);
  });
</script>
<script async defer src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_API_KEY ?>&callback=inicializarMapaInteractivo"></script>
</body>
</html>


        // Cargar estadísticas en vivo
        function cargarEstadisticasVivo() {
            fetch('<?= URL_APP ?>/04_api/admin/obtener-estadisticas-vivo.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('viajes-activos-hoy').textContent = data.viajes_activos_hoy || 0;
                        document.getElementById('pasajeros-en-viaje').textContent = data.pasajeros_en_viaje || 0;
                        document.getElementById('conductores-online').textContent = data.conductores_online || 0;
                        document.getElementById('reservas-pendientes').textContent = data.reservas_pendientes || 0;
                    }
                })
                .catch(error => {
                    console.error('Error cargando estadísticas:', error);
                });
        }

        // Cargar alertas del sistema
        function cargarAlertasSistema() {
            fetch('<?= URL_APP ?>/04_api/admin/obtener-alertas-sistema.php')
                .then(response => response.json())
                .then(data => {
                    const container = document.getElementById('alertas-sistema');

                    if (data.success && data.alertas.length > 0) {
                        let html = '<div class="list-group">';

                        data.alertas.forEach(alerta => {
                            const tipoAlerta = alerta.tipo === 'error' ? 'danger' :
                                            alerta.tipo === 'advertencia' ? 'warning' : 'info';

                            html += `
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1">
                                                <span class="badge bg-${tipoAlerta}">${alerta.tipo.toUpperCase()}</span>
                                                ${alerta.titulo}
                                            </h6>
                                            <p class="mb-1 small">${alerta.mensaje}</p>
                                            <small class="text-muted">
                                                <i class="fas fa-clock"></i> ${alerta.fecha_hora}
                                            </small>
                                        </div>
                                        <button class="btn btn-sm btn-outline-secondary" onclick="descartarAlerta(${alerta.id})">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            `;
                        });

                        html += '</div>';
                        container.innerHTML = html;
                    } else {
                        container.innerHTML = `
                            <div class="text-center py-3">
                                <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                <p class="text-muted">No hay alertas activas</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error cargando alertas:', error);
                    document.getElementById('alertas-sistema').innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            Error al cargar las alertas. Por favor, recarga la página.
                        </div>
                    `;
                });
        }

        // Descartar alerta
        function descartarAlerta(alertaId) {
            fetch('<?= URL_APP ?>/04_api/admin/descartar-alerta.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ alerta_id: alertaId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    cargarAlertasSistema(); // Recargar alertas
                }
            })
            .catch(error => {
                console.error('Error descartando alerta:', error);
            });
        }

        // Inicialización y actualización automática
        document.addEventListener('DOMContentLoaded', function() {
            actualizarMonitoreo();
            inicializarMapaInteractivo();

            // Actualizar cada 30 segundos
            setInterval(actualizarMonitoreo, 30000);
        });

        // Función para inicializar el mapa interactivo
        function inicializarMapaInteractivo() {
            console.log('🗺️ Inicializando mapa interactivo en panel...');

            const mapaDiv = document.getElementById('mapa-interactivo');
            if (!mapaDiv) {
                console.error('❌ No se encontró el contenedor del mapa');
                return;
            }

            // Inicializar Leaflet (más simple y no requiere API Key)
            try {
                const mapa = L.map('mapa-interactivo').setView([4.5709, -74.2973], 6);

                // Añadir capa de tiles
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(mapa);

                // Simular algunos conductores para demostración
                const conductoresDemo = [
                    { lat: 4.6097, lng: -74.0817, nombre: 'Carlos Pérez', estado: 'en_curso', pasajeros: 3 },
                    { lat: 4.6482, lng: -74.2479, nombre: 'María García', estado: 'en_camino', pasajeros: 2 },
                    { lat: 4.5709, lng: -74.2973, nombre: 'Juan Rodríguez', estado: 'en_curso', pasajeros: 4 }
                ];

                // Añadir marcadores de conductores
                conductoresDemo.forEach((conductor, index) => {
                    const colorIcono = conductor.estado === 'en_curso' ? '#10b981' : '#f59e0b';

                    const iconoPersonalizado = L.divIcon({
                        className: 'marcador-conductor',
                        html: `
                            <div style="
                                background: ${colorIcono};
                                color: white;
                                border-radius: 50%;
                                width: 40px;
                                height: 40px;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                font-weight: bold;
                                font-size: 12px;
                                border: 3px solid white;
                                box-shadow: 0 2px 8px rgba(0,0,0,0.3);
                            ">
                                ${conductor.pasajeros}
                            </div>
                        `,
                        iconSize: [40, 40],
                        iconAnchor: [20, 20]
                    });

                    const marcador = L.marker([conductor.lat, conductor.lng], {
                        icon: iconoPersonalizado
                    }).addTo(mapa);

                    // Popup con información del conductor
                    marcador.bindPopup(`
                        <div style="
                            padding: 10px;
                            min-width: 200px;
                            font-family: 'Segoe UI', sans-serif;
                        ">
                            <h6 style="margin: 0 0 8px 0; color: #1f2937;">
                                <i class="fas fa-user"></i> ${conductor.nombre}
                            </h6>
                            <p style="margin: 4px 0; color: #6b7280; font-size: 14px;">
                                <strong>Estado:</strong> ${conductor.estado === 'en_curso' ? '🟢 En curso' : '🟡 En camino'}<br>
                                <strong>Pasajeros:</strong> ${conductor.pasajeros}
                            </p>
                        </div>
                    `);

                    // Animación de pulso
                    setInterval(() => {
                        const icono = marcador.getElement();
                        if (icono) {
                            icono.style.transform = 'scale(1.1)';
                            setTimeout(() => {
                                icono.style.transform = 'scale(1)';
                            }, 500);
                        }
                    }, 2000 + (index * 500));
                });

                // Guardar referencia al mapa
                window.mapaInteractivoRef = mapa;

                // Actualizar estadísticas
                actualizarEstadisticasDemo();

                console.log('✅ Mapa interactivo inicializado correctamente');

            } catch (error) {
                console.error('❌ Error al inicializar el mapa:', error);
                mapaDiv.innerHTML = `
                    <div class="alert alert-warning">
                        <h5><i class="fas fa-exclamation-triangle"></i> Error al cargar el mapa</h5>
                        <p>No se pudo inicializar el mapa interactivo. Por favor, recarga la página.</p>
                    </div>
                `;
            }
        }

        function centrarMapa() {
            if (window.mapaInteractivoRef) {
                window.mapaInteractivoRef.setView([4.5709, -74.2973], 7);
                console.log('🗺️ Mapa centrado');
            }
        }

        function actualizarMarcadores() {
            console.log('🔄 Actualizando marcadores...');
            // Simular actualización
            setTimeout(() => {
                console.log('✅ Marcadores actualizados');
            }, 1000);
        }

        function actualizarEstadisticasDemo() {
            // Simular datos en tiempo real
            const estadisticas = {
                viajesActivos: Math.floor(Math.random() * 10) + 5,
                pasajerosActivos: Math.floor(Math.random() * 30) + 15,
                conductoresOnline: Math.floor(Math.random() * 20) + 10,
                reservasPendientes: Math.floor(Math.random() * 15) + 5,
                ingresosHoy: Math.floor(Math.random() * 5000000) + 1000000
            };

            // Actualizar el DOM
            document.getElementById('viajes-activos-hoy').textContent = estadisticas.viajesActivos;
            document.getElementById('pasajeros-en-viaje').textContent = estadisticas.pasajerosActivos;
            document.getElementById('conductores-online').textContent = estadisticas.conductoresOnline;
            document.getElementById('reservas-pendientes').textContent = estadisticas.reservasPendientes;
            document.getElementById('ingresos-hoy').textContent = '$' + estadisticas.ingresosHoy.toLocaleString('es-CO');
            document.getElementById('total-conductores-activos').textContent = Object.keys(window.mapaInteractivoRef ? window.mapaInteractivoRef._layers : {}).length || 0;
        }

        // Actualizar estadísticas periódicamente
        setInterval(actualizarEstadisticasDemo, 5000);
    </script>
  

    <style>
        .marcador-conductor {
            transition: all 0.3s ease;
        }

    </style>
</body>
</html>
