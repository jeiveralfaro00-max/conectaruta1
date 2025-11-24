<?php
/**
 * Panel de Control - Conductor (CON GPS FUNCIONAL)
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esConductor()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

$sqlEstadisticas = "SELECT 
    (SELECT COUNT(*) FROM viajes WHERE conductor_id = ? AND estado = 'activo') as viajes_activos,
    (SELECT COUNT(*) FROM viajes WHERE conductor_id = ? AND estado = 'completado') as viajes_completados,
    (SELECT COUNT(*) FROM reservas r INNER JOIN viajes v ON r.viaje_id = v.id 
     WHERE v.conductor_id = ? AND r.estado = 'confirmada' AND v.fecha_viaje >= CURDATE()) as reservas_pendientes,
    (SELECT SUM(r.precio_total) FROM reservas r INNER JOIN viajes v ON r.viaje_id = v.id 
     WHERE v.conductor_id = ? AND r.estado = 'completada') as ganancias_totales,
    (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = ?) as calificacion_promedio,
    (SELECT COUNT(*) FROM valoraciones WHERE conductor_id = ?) as total_valoraciones";

$estadisticas = $bd->obtenerUno($sqlEstadisticas, [
    $usuario['id'], $usuario['id'], $usuario['id'], 
    $usuario['id'], $usuario['id'], $usuario['id']
]);

$sqlProximos = "SELECT v.*, 
    (SELECT COUNT(*) FROM reservas WHERE viaje_id = v.id AND estado = 'confirmada') as total_reservas,
    (SELECT SUM(cantidad_asientos) FROM reservas WHERE viaje_id = v.id AND estado = 'confirmada') as asientos_reservados
    FROM viajes v
    WHERE v.conductor_id = ? 
    AND v.estado = 'activo'
    AND v.fecha_viaje >= CURDATE()
    ORDER BY v.fecha_viaje ASC, v.hora_salida ASC
    LIMIT 5";
$proximosViajes = $bd->obtenerTodos($sqlProximos, [$usuario['id']]);

$sqlReservas = "SELECT r.*, v.origen, v.destino, v.fecha_viaje, v.hora_salida,
    u.nombre as pasajero_nombre, u.telefono as pasajero_telefono, u.email as pasajero_email
    FROM reservas r
    INNER JOIN viajes v ON r.viaje_id = v.id
    INNER JOIN usuarios u ON r.pasajero_id = u.id
    WHERE v.conductor_id = ?
    AND r.estado = 'confirmada'
    AND v.fecha_viaje >= CURDATE()
    ORDER BY r.fecha_reserva DESC
    LIMIT 5";
$reservasRecientes = $bd->obtenerTodos($sqlReservas, [$usuario['id']]);

$sqlValoraciones = "SELECT val.*, v.origen, v.destino, v.fecha_viaje,
    u.nombre as pasajero_nombre
    FROM valoraciones val
    INNER JOIN viajes v ON val.viaje_id = v.id
    INNER JOIN usuarios u ON val.pasajero_id = u.id
    WHERE val.conductor_id = ?
    ORDER BY val.fecha_valoracion DESC
    LIMIT 5";
$valoraciones = $bd->obtenerTodos($sqlValoraciones, [$usuario['id']]);

$sqlPagos = "SELECT r.*, v.origen, v.destino, v.fecha_viaje, v.hora_salida,
    u.nombre as pasajero_nombre, u.email as pasajero_email
    FROM reservas r
    INNER JOIN viajes v ON r.viaje_id = v.id
    INNER JOIN usuarios u ON r.pasajero_id = u.id
    WHERE v.conductor_id = ?
    AND r.estado = 'completada'
    AND r.pagado = 1
    ORDER BY r.fecha_pago DESC
    LIMIT 5";
$pagosRecientes = $bd->obtenerTodos($sqlPagos, [$usuario['id']]);

$titulo = 'Panel de Control';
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
        :root {
            --primary: #1e3a8a;
            --secondary: #3b82f6;
            --accent: #60a5fa;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --gray: #64748b;
            --gradient: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 50%, #60a5fa 100%);
            --shadow: 0 4px 20px rgba(30, 58, 138, 0.15);
        }

        * { box-sizing: border-box; }

        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .welcome-banner {
            background: var(--gradient);
            border-radius: 20px;
            padding: 2.5rem;
            color: white;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .welcome-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .welcome-banner h2 {
            font-weight: 800;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }

        .welcome-banner p {
            opacity: 0.9;
            margin: 0;
            position: relative;
            z-index: 1;
        }

        .btn-banner {
            background: rgba(255, 255, 255, 0.15);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-banner:hover {
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(255, 255, 255, 0.5);
            color: white;
            transform: translateY(-2px);
        }

        .stats-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(30, 58, 138, 0.2);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .stats-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 35px rgba(30, 58, 138, 0.2);
        }

        .stats-card .card-body {
            padding: 1.5rem;
        }

        .stats-card h6 {
            color: var(--gray);
            font-weight: 600;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            font-size: 0.85rem;
        }

        .stats-card h2 {
            color: var(--primary);
            font-weight: 800;
            margin: 0;
        }

        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(30, 58, 138, 0.2);
            transition: all 0.3s ease;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .card:hover {
            box-shadow: 0 8px 25px rgba(30, 58, 138, 0.15);
            transform: translateY(-2px);
        }

        .card-header {
            background: var(--gradient) !important;
            border: none;
            padding: 1.2rem 1.5rem;
            font-weight: 700;
            color: white;
            border-radius: 16px 16px 0 0 !important;
        }

        .list-group-item {
            border: none;
            border-bottom: 1px solid #e5e7eb;
            padding: 1.2rem 0;
            transition: all 0.3s ease;
        }

        .list-group-item:hover {
            background: rgba(30, 58, 138, 0.05);
        }

        .list-group-item:last-child {
            border-bottom: none;
        }

        .badge {
            padding: 0.4rem 0.8rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
        }

        .btn-primary {
            background: var(--gradient);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: #1e40af;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(30, 58, 138, 0.4);
        }

        .btn-success {
            background: var(--success);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-success:hover {
            background: #059669;
            transform: translateY(-2px);
        }

        .btn-danger {
            background: var(--danger);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }

        .payment-item {
            transition: all 0.3s ease;
        }

        .payment-item:hover {
            background: rgba(16, 185, 129, 0.05);
            transform: translateX(4px);
        }

        .payment-amount {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(16, 185, 129, 0.05) 100%);
            padding: 0.5rem 1rem;
            border-radius: 12px;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .gps-panel {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(16, 185, 129, 0.05) 100%);
            border: 2px solid rgba(16, 185, 129, 0.3);
            border-radius: 16px;
            padding: 1.5rem;
        }

        .gps-info {
            background: white;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        .gps-signal {
            height: 12px;
            border-radius: 6px;
            background: #e0e0e0;
            overflow: hidden;
        }

        .gps-signal-bar {
            height: 100%;
            background: linear-gradient(90deg, #10b981 0%, #059669 100%);
            width: 0%;
            transition: width 0.5s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.7rem;
            font-weight: bold;
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.05); opacity: 0.8; }
        }

        @keyframes slideInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .stats-card {
            animation: slideInUp 0.6s ease-out;
        }

        .toast-notification {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 9999;
            min-width: 280px;
            max-width: 400px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from { transform: translateX(400px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @media (max-width: 768px) {
            .welcome-banner {
                padding: 1.5rem;
                text-align: center;
            }

            .welcome-banner h2 {
                font-size: 1.5rem;
            }

            .btn-banner {
                width: 100%;
                justify-content: center;
                margin-bottom: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-conductor.php'; ?>

    <div class="container mt-4 mb-5">
        <!-- Welcome Banner -->
        <div class="welcome-banner mb-4">
            <div class="row align-items-center">
                                <div class="col-md-8">
                    <h2>&iexcl;Bienvenido, <?= htmlspecialchars($usuario['nombre']) ?>!</h2>
                    <p class="mb-0">Gestiona tus viajes y revisa tus estadísticas</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="crear-viaje.php" class="btn-banner me-2">
                        <i class="fas fa-plus"></i> Crear Viaje
                    </a>
                    <a href="mis-viajes.php" class="btn-banner">
                        <i class="fas fa-route"></i> Mis Viajes
                    </a>
                    <button type="button" class="btn-banner mt-2" onclick="activarDisponibilidad()">
                        <i class="fas fa-satellite-dish"></i> Estoy disponible
                    </button>
                </div>
            </div>
        </div>

        <!-- EstadÃ­sticas -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="stats-card">
                    <div class="card-body">
                        <h6 class="text-muted">Viajes Activos</h6>
                        <h2><?= $estadisticas['viajes_activos'] ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-4 mb-3">
                <div class="stats-card">
                    <div class="card-body">
                        <h6 class="text-muted">Reservas Pendientes</h6>
                        <h2 style="color: var(--warning);"><?= $estadisticas['reservas_pendientes'] ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-4 mb-3">
                <div class="stats-card">
                    <div class="card-body">
                        <h6 class="text-muted">Viajes Completados</h6>
                        <h2 style="color: var(--success);"><?= $estadisticas['viajes_completados'] ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-3">
                <div class="stats-card">
                    <div class="card-body">
                        <h6 class="text-muted">Ganancias Totales</h6>
                        <h2 style="color: var(--success);"><?= formatearPrecio($estadisticas['ganancias_totales'] ?? 0) ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-3">
                <div class="stats-card">
                    <div class="card-body">
                        <h6 class="text-muted">Calificación</h6>
                        <h2><?= $estadisticas['calificacion_promedio'] ? number_format($estadisticas['calificacion_promedio'], 1) : 'N/A' ?></h2>
                        <small class="text-muted"><?= $estadisticas['total_valoraciones'] ?> valoraciones</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Solicitudes en tiempo real -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-bell"></i> Solicitudes de pasajeros</h5>
                <button class="btn btn-light btn-sm" onclick="cargarSolicitudesPendientes()">
                    <i class="fas fa-sync-alt"></i> Actualizar
                </button>
            </div>
            <div class="card-body" id="solicitudes-list">
                <div class="text-center text-muted py-3">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 mb-0">Cargando solicitudes...</p>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Próximos Viajes -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-calendar-alt"></i> Próximos Viajes</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($proximosViajes)): ?>
                            <p class="text-muted mb-0">No tienes viajes próximos</p>
                            <a href="crear-viaje.php" class="btn btn-primary mt-3">Crear viaje</a>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($proximosViajes as $viaje): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <h6 class="mb-1">
                                                    <?= htmlspecialchars($viaje['origen']) ?> â†’ <?= htmlspecialchars($viaje['destino']) ?>
                                                </h6>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar"></i> <?= formatearFecha($viaje['fecha_viaje'], 'corto') ?>
                                                    <i class="fas fa-clock ms-2"></i> <?= date('g:i A', strtotime($viaje['hora_salida'])) ?>
                                                </small>
                                                <div class="mt-2">
                                                    <span class="badge bg-info"><?= $viaje['total_reservas'] ?? 0 ?></span>
                                                    <span class="badge bg-success"><?= $viaje['asientos_reservados'] ?? 0 ?>/<?= $viaje['asientos_totales'] ?></span>
                                                </div>
                                            </div>
                                            <a href="viaje-en-curso.php?id=<?= $viaje['id'] ?>" class="btn btn-primary btn-sm">Ver</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Reservas Recientes -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-users"></i> Reservas Recientes</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($reservasRecientes)): ?>
                            <p class="text-muted mb-0">No hay reservas recientes</p>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($reservasRecientes as $reserva): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <h6 class="mb-1"><?= htmlspecialchars($reserva['pasajero_nombre']) ?></h6>
                                                <small class="text-muted"><?= htmlspecialchars($reserva['origen']) ?> â†’ <?= htmlspecialchars($reserva['destino']) ?></small>
                                            </div>
                                            <small class="text-muted"><?= tiempoTranscurrido($reserva['fecha_reserva']) ?></small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel de Geolocalización - FUNCIONAL -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-satellite-dish"></i> Control de Geolocalización</h5>
            </div>
            <div class="card-body">
                <div class="gps-panel">
                    <div class="row">
                        <!-- Estado GPS -->
                        <div class="col-md-6 mb-3">
                            <h6 class="mb-3"><i class="fas fa-tower-broadcast"></i> Estado GPS</h6>
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <span id="gps-status" class="badge bg-secondary">
                                    <i class="fas fa-power-off"></i> Inactivo
                                </span>
                                <button id="toggle-gps" class="btn btn-success btn-sm" onclick="toggleGPS()">
                                    <i class="fas fa-play-circle"></i> Activar GPS
                                </button>
                            </div>

                            <div>
                                <small class="text-muted d-block mb-2"><i class="fas fa-map-pin"></i> Ubicación:</small>
                                <div id="ubicacion-actual" class="gps-info">
                                    <i class="fas fa-question-circle"></i> Sin ubicación
                                </div>
                            </div>
                        </div>

                        <!-- Velocidad y Distancia -->
                        <div class="col-md-6 mb-3">
                            <h6 class="mb-3"><i class="fas fa-gauge-high"></i> Datos del Viaje</h6>
                            <div class="row">
                                <div class="col-6">
                                    <div class="gps-info text-center">
                                        <h4 class="text-primary mb-0" id="velocidad-actual">0</h4>
                                        <small class="text-muted">km/h</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="gps-info text-center">
                                        <h4 class="text-success mb-0" id="distancia-recorrida">0</h4>
                                        <small class="text-muted">km recorridos</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Indicador de Señal -->
                    <div class="mt-3">
                        <small class="text-muted d-block mb-2"><i class="fas fa-signal"></i> Señal GPS</small>
                        <div class="gps-signal">
                            <div id="gps-signal" class="gps-signal-bar">0%</div>
                        </div>
                    </div>

                    <div class="alert alert-info mt-3 mb-0">
                        <i class="fas fa-info-circle"></i>
                        <small><strong>Tips:</strong> Mantén el navegador abierto. GPS se desactivará al cerrar. Requiere Internet.</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Valoraciones -->
        <?php if (!empty($valoraciones)): ?>
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-star"></i> Valoraciones Recientes</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($valoraciones as $val): ?>
                        <div class="col-md-6 mb-3">
                            <div class="alert mb-0">
                                <div class="d-flex justify-content-between mb-2">
                                    <strong><?= htmlspecialchars($val['pasajero_nombre']) ?></strong>
                                    <span style="color: #fbbf24;">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?= $i <= $val['calificacion_promedio'] ? 'â˜…' : 'â˜†' ?>
                                        <?php endfor; ?>
                                    </span>
                                </div>
                                <small class="text-muted"><?= htmlspecialchars($val['origen']) ?> â†’ <?= htmlspecialchars($val['destino']) ?></small>
                                <?php if (!empty($val['comentario'])): ?>
                                    <p class="mb-0 mt-2"><em>"<?= htmlspecialchars($val['comentario']) ?>"</em></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Pagos Recientes -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-credit-card"></i> Pagos Recientes</h5>
            </div>
            <div class="card-body">
                <?php if (empty($pagosRecientes)): ?>
                    <p class="text-muted mb-0">No hay pagos recientes</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($pagosRecientes as $pago): ?>
                            <div class="list-group-item payment-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1">
                                            <i class="fas fa-user text-primary"></i>
                                            <?= htmlspecialchars($pago['pasajero_nombre']) ?>
                                        </h6>
                                        <small class="text-muted d-block mb-2">
                                            <i class="fas fa-route"></i>
                                            <?= htmlspecialchars($pago['origen']) ?> â†’ <?= htmlspecialchars($pago['destino']) ?>
                                        </small>
                                        <small class="text-muted d-block">
                                            <i class="fas fa-calendar"></i>
                                            <?= formatearFecha($pago['fecha_viaje'], 'corto') ?>
                                            <i class="fas fa-clock ms-2"></i>
                                            <?= date('g:i A', strtotime($pago['hora_salida'])) ?>
                                        </small>
                                        <?php if (!empty($pago['fecha_pago'])): ?>
                                            <small class="text-success d-block">
                                                <i class="fas fa-check-circle"></i>
                                                Pagado: <?= formatearFecha($pago['fecha_pago'], 'corto') ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-end">
                                        <div class="payment-amount">
                                            <h5 class="text-success mb-0">
                                                <?= formatearPrecio($pago['precio_total']) ?>
                                            </h5>
                                        </div>
                                        <span class="badge bg-success">Completado</span>
                                        <div class="mt-2">
                                            <small class="text-muted">Asientos:</small>
                                            <span class="badge bg-info"><?= $pago['cantidad_asientos'] ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-3">
                        <a href="ganancias.php" class="btn btn-primary">
                            <i class="fas fa-chart-line"></i> Ver Todas las Ganancias
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/pie-conductor.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        let gpsActivo = false;
        let watchId = null;
        let ultimaUbicacion = null;
        let distanciaTotal = 0;
        let ultimaSyncPos = 0;

        // Inicializar
        document.addEventListener('DOMContentLoaded', () => {
            console.log('âœ… Panel conductor iniciado');
            actualizarUI();
            cargarSolicitudesPendientes();
            setInterval(cargarSolicitudesPendientes, 3000);
        });

        function toggleGPS() {
            if (gpsActivo) {
                detenerGPS();
            } else {
                iniciarGPS();
            }
        }

        function iniciarGPS() {
            if (!navigator.geolocation) {
                mostrarAlerta('Error', 'Tu navegador no soporta geolocalizaciÃ³n', 'danger');
                return;
            }

            console.log('ðŸ›°ï¸ Iniciando GPS...');

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    actualizarPosicion(pos);
                    
                    watchId = navigator.geolocation.watchPosition(
                        (pos) => actualizarPosicion(pos),
                        (err) => manejarError(err),
                        { enableHighAccuracy: true, timeout: 5000, maximumAge: 0 }
                    );

                    gpsActivo = true;
                    actualizarUI();
                    mostrarAlerta('GPS Activado', 'Ubicación en tiempo real activada', 'success');
                },
                (err) => manejarError(err),
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }

        function detenerGPS() {
            if (watchId !== null) {
                navigator.geolocation.clearWatch(watchId);
                watchId = null;
            }
            gpsActivo = false;
            actualizarUI();
            mostrarAlerta('GPS Desactivado', 'El seguimiento se ha detenido', 'info');
        }

        function actualizarPosicion(pos) {
            const { latitude, longitude, accuracy, speed } = pos.coords;

            if (ultimaUbicacion) {
                const dist = calcularDistancia(ultimaUbicacion.lat, ultimaUbicacion.lng, latitude, longitude);
                distanciaTotal += dist;
            }

            ultimaUbicacion = { lat: latitude, lng: longitude };

            document.getElementById('ubicacion-actual').innerHTML = `
                <i class="fas fa-map-pin text-success"></i>
                ${latitude.toFixed(6)}, ${longitude.toFixed(6)}
                <br><small class="text-muted">Precisión: Â±${Math.round(accuracy)}m</small>
            `;

            const velocidadKmh = speed ? (speed * 3.6).toFixed(1) : '0';
            document.getElementById('velocidad-actual').textContent = velocidadKmh;
            document.getElementById('distancia-recorrida').textContent = distanciaTotal.toFixed(2);

            const senal = Math.max(0, Math.min(100, 100 - (accuracy / 10)));
            const bar = document.getElementById('gps-signal');
            bar.style.width = senal + '%';
            bar.textContent = Math.round(senal) + '%';

            // Sincronizar posición con el backend para que el pasajero vea en vivo
            const ahora = Date.now();
            if (ahora - ultimaSyncPos > 4000) {
                ultimaSyncPos = ahora;
                fetch('<?= URL_APP ?>/04_api/conductores/actualizar-posicion.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        latitud: latitude,
                        longitud: longitude,
                        velocidad: speed ? speed * 3.6 : 0
                    })
                }).catch(err => console.error('No se pudo enviar posición', err));
            }
        }

        function calcularDistancia(lat1, lon1, lat2, lon2) {
            const R = 6371;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                      Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                      Math.sin(dLon/2) * Math.sin(dLon/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            return R * c;
        }

        function manejarError(error) {
            let msg = 'Error desconocido';
            switch (error.code) {
                case 1: msg = 'Permiso denegado. Activa GPS en configuraciÃ³n'; break;
                case 2: msg = 'Ubicación no disponible'; break;
                case 3: msg = 'Tiempo de espera agotado'; break;
            }
            mostrarAlerta('Error GPS', msg, 'danger');
            gpsActivo = false;
            actualizarUI();
        }

        function actualizarUI() {
            const btn = document.getElementById('toggle-gps');
            const status = document.getElementById('gps-status');

            if (gpsActivo) {
                btn.className = 'btn btn-danger btn-sm pulse';
                btn.innerHTML = '<i class="fas fa-stop-circle"></i> Desactivar GPS';
                status.className = 'badge bg-success';
                status.innerHTML = '<i class="fas fa-satellite-dish"></i> Activo';
            } else {
                btn.className = 'btn btn-success btn-sm';
                btn.innerHTML = '<i class="fas fa-play-circle"></i> Activar GPS';
                status.className = 'badge bg-secondary';
                status.innerHTML = '<i class="fas fa-power-off"></i> Inactivo';
            }
        }

        function mostrarAlerta(titulo, msg, tipo = 'info') {
            const alerta = document.createElement('div');
            alerta.className = `toast-notification alert alert-${tipo} alert-dismissible fade show`;
            alerta.innerHTML = `
                <h6><i class="fas fa-bell me-2"></i>${titulo}</h6>
                <p class="mb-0">${msg}</p>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.body.appendChild(alerta);
            setTimeout(() => alerta.remove(), 5000);
        }

        // Activar disponibilidad con ubicación actual
        function activarDisponibilidad() {
            if (!navigator.geolocation) {
                mostrarAlerta('GPS', 'Habilita geolocalización para activar disponibilidad', 'warning');
                return;
            }
            navigator.geolocation.getCurrentPosition((pos) => {
                fetch('<?= URL_APP ?>/04_api/conductores/activar-disponibilidad.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        latitud: pos.coords.latitude,
                        longitud: pos.coords.longitude
                    })
                })
                .then(r => r.json())
                .then(data => {
                    if (!data.success) throw new Error(data.error || 'No se pudo activar');
                    mostrarAlerta('Disponible', 'Ahora apareces para los pasajeros', 'success');
                })
                .catch(err => {
                    console.error(err);
                    mostrarAlerta('Error', err.message, 'danger');
                });
            }, () => mostrarAlerta('GPS', 'No pudimos obtener tu ubicación', 'danger'), { enableHighAccuracy: true, timeout: 8000 });
        }

        // Solicitudes de pasajeros en tiempo real
        function formatearPrecio(num) {
            return '$' + Number(num || 0).toLocaleString('es-CO');
        }

        function renderSolicitudes(lista) {
            const cont = document.getElementById('solicitudes-list');
            if (!cont) return;
            if (!lista.length) {
                cont.innerHTML = `
                    <div class="text-center text-muted py-3">
                        <i class="fas fa-inbox fa-2x mb-2"></i>
                        <p class="mb-0">Sin solicitudes por ahora</p>
                    </div>
                `;
                return;
            }
            cont.innerHTML = lista.map(s => `
                <div class="list-group-item d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1 pe-3">
                        <h6 class="mb-1">${s.pasajero_nombre || 'Pasajero'}</h6>
                        <small class="text-muted d-block mb-1"><i class="fas fa-route"></i> ${s.origen} â†’ ${s.destino}</small>
                        <small class="text-muted d-block"><i class="fas fa-clock"></i> ${new Date(s.fecha_reserva).toLocaleString('es-CO')}</small>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold text-success">${formatearPrecio(s.precio_total)}</div>
                        <button class="btn btn-sm btn-primary mt-2" onclick="aceptarSolicitud(${s.reserva_id}, this)">Aceptar</button>
                    </div>
                </div>
            `).join('');
        }

        function cargarSolicitudesPendientes() {
            const cont = document.getElementById('solicitudes-list');
            if (cont) cont.innerHTML = '<div class="text-center py-2 text-muted"><div class="spinner-border spinner-border-sm text-primary" role="status"></div></div>';
            fetch('<?= URL_APP ?>/04_api/conductores/obtener-solicitudes-pendientes.php')
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        renderSolicitudes(data.solicitudes || []);
                    } else {
                        throw new Error(data.error || 'Error cargando solicitudes');
                    }
                })
                .catch(err => {
                    console.error(err);
                    if (cont) cont.innerHTML = `<div class="text-danger">No se pudieron cargar solicitudes</div>`;
                });
        }

        function aceptarSolicitud(reservaId, btn) {
            if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
            fetch('<?= URL_APP ?>/04_api/conductores/aceptar-solicitud.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ reserva_id: reservaId })
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) throw new Error(data.error || 'No se pudo aceptar');
                mostrarAlerta('Solicitud aceptada', 'Se confirmÃ³ el viaje con el pasajero.', 'success');
                cargarSolicitudesPendientes();
            })
            .catch(err => {
                console.error(err);
                mostrarAlerta('Error', err.message, 'danger');
            })
            .finally(() => { if (btn) { btn.disabled = false; btn.innerHTML = 'Aceptar'; } });
        }

        window.addEventListener('beforeunload', () => {
            if (gpsActivo) detenerGPS();
        });
    </script>
</body>
</html>











