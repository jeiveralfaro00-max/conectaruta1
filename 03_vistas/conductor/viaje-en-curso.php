<?php
/**
 * Viaje en Curso - Gestión y Detalles
 * Conductor - SQL CORREGIDO
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar que esté logueado y sea conductor
if (!estaLogueado() || !esConductor()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// Obtener ID del viaje
$viajeId = $_GET['id'] ?? 0;

// ✅ CONSULTA SQL CORREGIDA - Con alias "precio"
$sql = "SELECT v.*, 
        v.precio_por_asiento as precio,
        ve.marca, ve.modelo, ve.placa, ve.color,
        (SELECT COUNT(*) FROM reservas WHERE viaje_id = v.id AND estado = 'confirmada') as total_reservas,
        (SELECT SUM(cantidad_asientos) FROM reservas WHERE viaje_id = v.id AND estado = 'confirmada') as asientos_reservados,
        (SELECT SUM(precio_total) FROM reservas WHERE viaje_id = v.id AND estado IN ('confirmada', 'completada')) as ingresos_totales
        FROM viajes v
        LEFT JOIN vehiculos ve ON v.vehiculo_id = ve.id
        WHERE v.id = ? AND v.conductor_id = ?";

$viaje = $bd->obtenerUno($sql, [$viajeId, $usuario['id']]);

if (!$viaje) {
    $_SESSION['mensaje_error'] = 'Viaje no encontrado';
    header('Location: ' . URL_APP . '/conductor/mis-viajes');
    exit;
}

// Consultar reservas del viaje
$sqlReservas = "SELECT r.*, 
                u.nombre as pasajero_nombre, 
                u.email as pasajero_email, 
                u.telefono as pasajero_telefono,
                u.foto_perfil as pasajero_foto,
                u.id as pasajero_id
                FROM reservas r
                INNER JOIN usuarios u ON r.pasajero_id = u.id
                WHERE r.viaje_id = ?
                ORDER BY r.estado ASC, r.fecha_reserva DESC";

$reservas = $bd->obtenerTodos($sqlReservas, [$viajeId]);

$titulo = 'Gestión del Viaje';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?> - <?= NOMBRE_APP ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo URL_APP; ?>/08_publico/css/global.css">
    <link rel="stylesheet" href="<?php echo URL_APP; ?>/08_publico/css/conductor.css">
    <style>
        /* Variables de colores profesionales para conductor */
        :root {
            --conductor-primary: #1e3a8a;
            --conductor-primary-dark: #1e40af;
            --conductor-secondary: #3b82f6;
            --conductor-accent: #60a5fa;
            --conductor-success: #10b981;
            --conductor-warning: #f59e0b;
            --conductor-danger: #ef4444;
            --conductor-light: #f8fafc;
            --conductor-dark: #1e293b;
            --conductor-gray: #64748b;
            --gradient-conductor: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 50%, #60a5fa 100%);
            --shadow-conductor: 0 4px 20px rgba(30, 58, 138, 0.15);
            --border-conductor: rgba(30, 58, 138, 0.2);
        }

        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .hero-section {
            background: var(--gradient-conductor);
            color: white;
            padding: 2.5rem;
            border-radius: 20px;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-conductor);
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .hero-section h2 {
            font-weight: 800;
            margin-bottom: 1rem;
            position: relative;
            z-index: 1;
            font-size: 2rem;
            line-height: 1.3;
        }

        .hero-section .lead {
            opacity: 0.9;
            margin: 0;
            position: relative;
            z-index: 1;
            font-size: 1.1rem;
        }

        .badge {
            padding: 0.8rem 1.2rem;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge.bg-success {
            background: var(--conductor-success) !important;
        }

        .badge.bg-secondary {
            background: var(--conductor-gray) !important;
        }

        .badge.bg-danger {
            background: var(--conductor-danger) !important;
        }

        .card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-conductor);
            transition: all 0.3s ease;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .card:hover {
            box-shadow: 0 8px 25px rgba(30, 58, 138, 0.15);
            transform: translateY(-4px);
        }

        .card-header {
            background: var(--gradient-conductor) !important;
            border: none;
            padding: 1.5rem;
            font-weight: 700;
            font-size: 1.2rem;
            border-radius: 20px 20px 0 0 !important;
            position: relative;
        }

        .card-header.bg-primary {
            background: var(--gradient-conductor) !important;
        }

        .card-header.bg-success {
            background: linear-gradient(135deg, var(--conductor-success) 0%, #059669 100%) !important;
        }

        .card-header.bg-info {
            background: linear-gradient(135deg, var(--conductor-secondary) 0%, #2563eb 100%) !important;
        }

        .card-body {
            padding: 2rem;
        }

        .reserva-card {
            border-left: 5px solid;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            border-radius: 16px;
            margin-bottom: 1.5rem;
        }

        .reserva-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-conductor);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .reserva-card:hover::before {
            opacity: 1;
        }

        .reserva-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 35px rgba(30, 58, 138, 0.2);
        }

        .reserva-card.confirmada {
            border-left-color: var(--conductor-success);
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.02) 0%, rgba(16, 185, 129, 0.01) 100%);
        }

        .reserva-card.pendiente {
            border-left-color: var(--conductor-warning);
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.02) 0%, rgba(245, 158, 11, 0.01) 100%);
        }

        .reserva-card.cancelada {
            border-left-color: var(--conductor-danger);
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.02) 0%, rgba(239, 68, 68, 0.01) 100%);
        }

        .pasajero-foto {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--conductor-primary);
            box-shadow: 0 4px 15px rgba(30, 58, 138, 0.2);
            transition: all 0.3s ease;
        }

        .pasajero-foto:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(30, 58, 138, 0.3);
        }

        .mapa-viaje-container {
            background: white;
            border-radius: 20px;
            box-shadow: var(--shadow-conductor);
            overflow: hidden;
            position: relative;
            margin-bottom: 2rem;
            border: 2px solid var(--border-conductor);
        }

        #mapa-viaje-curso {
            height: 500px;
            width: 100%;
        }

        .mapa-loading {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.95);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            backdrop-filter: blur(5px);
        }

        .gps-control {
            position: absolute;
            top: 20px;
            right: 20px;
            z-index: 1001;
            background: white;
            border-radius: 50%;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--shadow-conductor);
            cursor: pointer;
            transition: all 0.3s ease;
            border: 3px solid var(--border-conductor);
            font-size: 1.3rem;
        }

        .gps-control:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(30, 58, 138, 0.3);
            border-color: var(--conductor-primary);
        }

        .gps-control.active {
            background: var(--gradient-conductor);
            color: white;
            border-color: var(--conductor-primary);
        }

        .gps-control.inactive {
            background: var(--conductor-light);
            color: var(--conductor-gray);
            border-color: var(--conductor-gray);
        }

        .estado-gps {
            position: absolute;
            bottom: 20px;
            left: 20px;
            background: rgba(255, 255, 255, 0.95);
            padding: 1rem 1.5rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            z-index: 1001;
            backdrop-filter: blur(10px);
            box-shadow: var(--shadow-conductor);
            border: 2px solid var(--border-conductor);
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .estado-gps.online {
            color: var(--conductor-success);
            border-color: rgba(16, 185, 129, 0.3);
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(16, 185, 129, 0.05) 100%);
        }

        .estado-gps.offline {
            color: var(--conductor-danger);
            border-color: rgba(239, 68, 68, 0.3);
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(239, 68, 68, 0.05) 100%);
        }

        .progress {
            height: 30px;
            border-radius: 15px;
            background-color: var(--conductor-light);
            overflow: hidden;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .progress-bar {
            background: var(--gradient-conductor);
            transition: width 0.6s ease;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .btn {
            border-radius: 12px;
            padding: 0.8rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-success {
            background: var(--conductor-success);
            color: white;
        }

        .btn-success:hover {
            background: #059669;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
            color: white;
        }

        .btn-danger {
            background: var(--conductor-danger);
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4);
            color: white;
        }

        .btn-outline-secondary {
            border: 2px solid var(--conductor-gray);
            color: var(--conductor-gray);
            background: transparent;
        }

        .btn-outline-secondary:hover {
            background: var(--conductor-gray);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(100, 116, 139, 0.3);
        }

        .sticky-top {
            top: 2rem !important;
            z-index: 100;
        }

        .text-success {
            color: var(--conductor-success) !important;
            font-weight: 700;
        }

        .text-muted {
            color: var(--conductor-gray) !important;
            font-weight: 500;
        }

        a {
            color: var(--conductor-primary);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        a:hover {
            color: var(--conductor-secondary);
            text-decoration: underline;
        }

        .spinner-border {
            border-color: var(--conductor-primary);
            border-right-color: transparent;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-section {
                padding: 1.5rem;
                text-align: center;
            }

            .hero-section h2 {
                font-size: 1.5rem;
            }

            .hero-section .lead {
                font-size: 1rem;
            }

            .card-body {
                padding: 1.5rem;
            }

            #mapa-viaje-curso {
                height: 350px;
            }

            .gps-control {
                width: 50px;
                height: 50px;
                font-size: 1.1rem;
            }

            .estado-gps {
                bottom: 10px;
                left: 10px;
                right: 10px;
                padding: 0.8rem 1rem;
                font-size: 0.8rem;
            }

            .btn {
                padding: 0.6rem 1.2rem;
                font-size: 0.9rem;
            }
        }

        /* Animaciones */
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.05); opacity: 0.8; }
        }

        .gps-control.active {
            animation: pulse 2s infinite;
        }

        @keyframes slideInUp {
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
            animation: slideInUp 0.6s ease-out;
        }

        .card:nth-child(1) { animation-delay: 0.1s; }
        .card:nth-child(2) { animation-delay: 0.2s; }
        .reserva-card {
            animation: slideInUp 0.6s ease-out;
        }

        .reserva-card:nth-child(1) { animation-delay: 0.1s; }
        .reserva-card:nth-child(2) { animation-delay: 0.2s; }
        .reserva-card:nth-child(3) { animation-delay: 0.3s; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-conductor.php'; ?>

    <div class="container mt-4 mb-5">
        <!-- Hero Section -->
        <div class="hero-section">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2>
                        <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($viaje['origen']) ?>
                        <i class="fas fa-arrow-right mx-3"></i>
                        <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($viaje['destino']) ?>
                    </h2>
                    <p class="lead mb-0">
                        <i class="fas fa-calendar"></i> <?= formatearFecha($viaje['fecha_viaje'], 'corto') ?>
                        <i class="fas fa-clock ms-3"></i> <?= date('g:i A', strtotime($viaje['hora_salida'])) ?>
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <?php
                    $estadoBadge = [
                        'activo' => 'success',
                        'completado' => 'secondary',
                        'cancelado' => 'danger'
                    ];
                    ?>
                    <span class="badge bg-<?= $estadoBadge[$viaje['estado']] ?> fs-5">
                        <?= ucfirst($viaje['estado']) ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Mapa de Seguimiento del Viaje -->
        <?php if ($viaje['estado'] === 'activo'): ?>
        <div class="mapa-viaje-container">
            <div id="mapa-viaje-curso"></div>

            <!-- Loading Overlay -->
            <div class="mapa-loading" id="mapa-loading">
                <div class="text-center">
                    <div class="spinner-border text-primary mb-3" role="status">
                        <span class="visually-hidden">Cargando mapa...</span>
                    </div>
                    <h6 class="text-primary">Cargando mapa del viaje...</h6>
                    <p class="text-muted mb-0">Obteniendo tu ubicación actual</p>
                </div>
            </div>

            <!-- Control de GPS -->
            <button class="gps-control inactive" id="gps-control" onclick="toggleGPS()" title="Activar/Desactivar GPS">
                <i class="fas fa-location-arrow"></i>
            </button>

            <!-- Estado del GPS -->
            <div class="estado-gps offline" id="estado-gps">
                <i class="fas fa-circle"></i>
                <span class="ms-2">GPS Inactivo</span>
            </div>
        </div>
        <?php endif; ?>

        <div class="row">
            <!-- Columna principal -->
            <div class="col-lg-8">
                <!-- Información del viaje -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-info-circle"></i> Información del Viaje</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong><i class="fas fa-users"></i> Asientos:</strong>
                                <p class="mb-0">
                                    <?= $viaje['asientos_reservados'] ?? 0 ?> reservados / 
                                    <?= $viaje['asientos_disponibles'] ?> disponibles / 
                                    <?= $viaje['asientos_totales'] ?> totales
                                </p>
                                <div class="progress mt-2" style="height: 25px;">
                                    <?php 
                                    $porcentaje = $viaje['asientos_totales'] > 0 
                                        ? (($viaje['asientos_reservados'] ?? 0) / $viaje['asientos_totales']) * 100 
                                        : 0;
                                    ?>
                                    <div class="progress-bar bg-success" role="progressbar" 
                                         style="width: <?= $porcentaje ?>%">
                                        <?= round($porcentaje) ?>%
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong><i class="fas fa-money-bill-wave"></i> Precio por asiento:</strong>
                                <p class="mb-0 fs-4 text-success"><?= formatearPrecio($viaje['precio']) ?></p>
                            </div>

                            <?php if ($viaje['marca']): ?>
                                <div class="col-md-6 mb-3">
                                    <strong><i class="fas fa-car"></i> Vehículo:</strong>
                                    <p class="mb-0">
                                        <?= htmlspecialchars($viaje['marca'] . ' ' . $viaje['modelo']) ?>
                                        <br>
                                        <small class="text-muted">
                                            Placa: <?= htmlspecialchars($viaje['placa']) ?> - 
                                            Color: <?= htmlspecialchars($viaje['color']) ?>
                                        </small>
                                    </p>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($viaje['descripcion'])): ?>
                                <div class="col-12">
                                    <strong><i class="fas fa-comment"></i> Descripción:</strong>
                                    <p class="mb-0"><?= nl2br(htmlspecialchars($viaje['descripcion'])) ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Lista de Pasajeros -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-users"></i> Pasajeros 
                            <span class="badge bg-light text-dark"><?= count($reservas) ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($reservas)): ?>
                            <p class="text-muted mb-0">
                                <i class="fas fa-info-circle"></i> 
                                Aún no hay reservas para este viaje
                            </p>
                        <?php else: ?>
                            <?php foreach ($reservas as $reserva): 
                                $fotoPasajero = !empty($reserva['pasajero_foto']) 
                                    ? URL_SUBIDAS . htmlspecialchars($reserva['pasajero_foto'])
                                    : URL_APP . '/08_publico/img/avatar-default.png';
                            ?>
                                <div class="card reserva-card <?= $reserva['estado'] ?> mb-3">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-8">
                                                <div class="d-flex align-items-center mb-2">
                                                    <img src="<?= $fotoPasajero ?>" 
                                                         alt="Pasajero" class="pasajero-foto me-3">
                                                    <div>
                                                        <h5 class="mb-1">
                                                            <a href="<?= URL_APP ?>/perfil-pasajero?id=<?= $reserva['pasajero_id'] ?>" 
                                                               class="text-decoration-none">
                                                                <?= htmlspecialchars($reserva['pasajero_nombre']) ?>
                                                            </a>
                                                        </h5>
                                                        <span class="badge bg-<?= $reserva['estado'] === 'confirmada' ? 'success' : ($reserva['estado'] === 'pendiente' ? 'warning' : 'danger') ?>">
                                                            <?= ucfirst($reserva['estado']) ?>
                                                        </span>
                                                    </div>
                                                </div>

                                                <p class="mb-1">
                                                    <i class="fas fa-envelope"></i> 
                                                    <a href="mailto:<?= htmlspecialchars($reserva['pasajero_email']) ?>">
                                                        <?= htmlspecialchars($reserva['pasajero_email']) ?>
                                                    </a>
                                                </p>
                                                
                                                <p class="mb-1">
                                                    <i class="fas fa-phone"></i> 
                                                    <a href="tel:<?= htmlspecialchars($reserva['pasajero_telefono']) ?>">
                                                        <?= htmlspecialchars($reserva['pasajero_telefono']) ?>
                                                    </a>
                                                </p>

                                                <p class="mb-1">
                                                    <i class="fas fa-ticket-alt"></i> 
                                                    <strong>Código:</strong> <?= $reserva['codigo_reserva'] ?>
                                                </p>

                                                <p class="mb-1">
                                                    <i class="fas fa-users"></i> 
                                                    <strong>Asientos:</strong> <?= $reserva['cantidad_asientos'] ?>
                                                </p>
                                            </div>

                                            <div class="col-md-4 text-end">
                                                <h4 class="text-success mb-2">
                                                    <?= formatearPrecio($reserva['precio_total']) ?>
                                                </h4>
                                                <small class="text-muted d-block mb-3">
                                                    Reservado <?= tiempoTranscurrido($reserva['fecha_reserva']) ?>
                                                </small>

                                                <?php if ($reserva['estado'] === 'confirmada' && $viaje['estado'] === 'activo'): ?>
                                                    <a href="https://wa.me/57<?= $reserva['pasajero_telefono'] ?>" 
                                                       class="btn btn-success btn-sm w-100 mb-2" target="_blank">
                                                        <i class="fab fa-whatsapp"></i> WhatsApp
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Columna lateral -->
            <div class="col-lg-4">
                <!-- Resumen de Ingresos -->
                <div class="card shadow-sm mb-4 sticky-top" style="top: 20px;">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-line"></i> Resumen</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <h3 class="text-success"><?= formatearPrecio($viaje['ingresos_totales'] ?? 0) ?></h3>
                            <small class="text-muted">Ingresos totales</small>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between mb-2">
                            <span>Total reservas:</span>
                            <strong><?= $viaje['total_reservas'] ?? 0 ?></strong>
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span>Asientos reservados:</span>
                            <strong><?= $viaje['asientos_reservados'] ?? 0 ?></strong>
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span>Asientos disponibles:</span>
                            <strong><?= $viaje['asientos_disponibles'] ?></strong>
                        </div>

                        <hr>

                        <!-- Acciones -->
                        <?php if ($viaje['estado'] === 'activo' && $viaje['fecha_viaje'] >= date('Y-m-d')): ?>
                            <button class="btn btn-success w-100 mb-2" onclick="completarViaje(<?= $viaje['id'] ?>)">
                                <i class="fas fa-check-circle"></i> Marcar como Completado
                            </button>
                            <button class="btn btn-danger w-100" onclick="cancelarViaje(<?= $viaje['id'] ?>)">
                                <i class="fas fa-times-circle"></i> Cancelar Viaje
                            </button>
                        <?php endif; ?>

                        <a href="<?= URL_APP ?>/conductor/mis-viajes" class="btn btn-outline-secondary w-100 mt-2">
                            <i class="fas fa-arrow-left"></i> Volver a Mis Viajes
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/pie-conductor.php'; ?>

    <!-- Google Maps API -->
    <script src="<?= GOOGLE_MAPS_API_URL ?>?key=<?= GOOGLE_MAPS_API_KEY ?>&language=es&region=CO&callback=initMapaViaje"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Variables globales del mapa
        let mapa = null;
        let marcadorUsuario = null;
        let marcadorDestino = null;
        let watchId = null;
        let gpsActivo = false;

        // Configuración
        window.URL_APP = '<?php echo URL_APP; ?>';
        const VIAJE_ID = <?= $viaje['id'] ?>;
        const ORIGEN = '<?= htmlspecialchars($viaje['origen']) ?>';
        const DESTINO = '<?= htmlspecialchars($viaje['destino']) ?>';

        // Inicialización del mapa
        function initMapaViaje() {
            console.log('🗺️ Inicializando mapa del viaje...');

            const elementoMapa = document.getElementById('mapa-viaje-curso');
            if (!elementoMapa) {
                console.log('📍 No se encontró el contenedor del mapa');
                return;
            }

            try {
                // Crear el mapa centrado en Colombia
                mapa = new google.maps.Map(elementoMapa, {
                    center: { lat: 4.5709, lng: -74.2973 },
                    zoom: 12,
                    mapTypeId: 'roadmap',
                    styles: [
                        {
                            "featureType": "poi",
                            "elementType": "labels",
                            "stylers": [{ "visibility": "off" }]
                        }
                    ],
                    zoomControl: true,
                    streetViewControl: false,
                    fullscreenControl: false,
                    mapTypeControl: false
                });

                console.log('✅ Mapa creado exitosamente');

                // Ocultar loading
                const loadingOverlay = document.getElementById('mapa-loading');
                if (loadingOverlay) {
                    loadingOverlay.style.display = 'none';
                }

                // Intentar obtener ubicación del usuario
                setTimeout(() => {
                    obtenerUbicacionUsuario();
                }, 1000);

            } catch (error) {
                console.error('❌ Error creando mapa:', error);
                mostrarErrorMapa('No se pudo cargar el mapa. Por favor, recarga la página.');
            }
        }

        // Obtener ubicación del usuario
        function obtenerUbicacionUsuario() {
            console.log('📍 Obteniendo ubicación del usuario...');

            if (!navigator.geolocation) {
                mostrarErrorMapa('Tu navegador no soporta geolocalización');
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    console.log('✅ Ubicación obtenida:', position.coords);
                    centrarMapaEnUsuario(position.coords);
                },
                (error) => {
                    console.error('❌ Error obteniendo ubicación:', error);
                    manejarErrorGPS(error);
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        }

        // Centrar mapa en la ubicación del usuario
        function centrarMapaEnUsuario(coords) {
            if (!mapa) return;

            const posicion = {
                lat: coords.latitude,
                lng: coords.longitude
            };

            mapa.setCenter(posicion);
            mapa.setZoom(15);

            // Crear o actualizar marcador del usuario
            if (marcadorUsuario) {
                marcadorUsuario.setPosition(posicion);
            } else {
                marcadorUsuario = new google.maps.Marker({
                    position: posicion,
                    map: mapa,
                    title: 'Tu ubicación actual',
                    icon: {
                        path: google.maps.SymbolPath.CIRCLE,
                        scale: 10,
                        fillColor: '#28a745',
                        fillOpacity: 1,
                        strokeColor: '#fff',
                        strokeWeight: 3
                    }
                });
            }

            mostrarNotificacion('Ubicación obtenida', 'Tu ubicación ha sido actualizada', 'success');
        }

        // Toggle GPS
        function toggleGPS() {
            if (gpsActivo) {
                detenerGPS();
            } else {
                iniciarGPS();
            }
        }

        // Iniciar seguimiento GPS
        function iniciarGPS() {
            console.log('🛰️ Iniciando seguimiento GPS...');

            if (!navigator.geolocation) {
                mostrarNotificacion('Error', 'Tu navegador no soporta geolocalización', 'danger');
                return;
            }

            const gpsControl = document.getElementById('gps-control');
            const estadoGps = document.getElementById('estado-gps');

            watchId = navigator.geolocation.watchPosition(
                (position) => {
                    console.log('✅ Posición actualizada:', position.coords);
                    centrarMapaEnUsuario(position.coords);
                    actualizarEstadoGPS(true);
                },
                (error) => {
                    console.error('❌ Error en seguimiento GPS:', error);
                    manejarErrorGPS(error);
                },
                {
                    enableHighAccuracy: true,
                    timeout: 5000,
                    maximumAge: 0
                }
            );

            gpsActivo = true;
            gpsControl.classList.remove('inactive');
            gpsControl.classList.add('active');
            mostrarNotificación('GPS Activado', 'Tu ubicación se está actualizando en tiempo real', 'success');
        }

        // Detener seguimiento GPS
        function detenerGPS() {
            console.log('⏹️ Deteniendo seguimiento GPS...');

            if (watchId !== null) {
                navigator.geolocation.clearWatch(watchId);
                watchId = null;
            }

            gpsActivo = false;
            actualizarEstadoGPS(false);
            mostrarNotificación('GPS Desactivado', 'El seguimiento de ubicación ha sido detenido', 'info');
        }

        // Actualizar estado del GPS en la UI
        function actualizarEstadoGPS(activo) {
            const gpsControl = document.getElementById('gps-control');
            const estadoGps = document.getElementById('estado-gps');

            if (activo) {
                gpsControl.classList.remove('inactive');
                gpsControl.classList.add('active');
                estadoGps.classList.remove('offline');
                estadoGps.classList.add('online');
                estadoGps.innerHTML = '<i class="fas fa-circle"></i><span class="ms-2">GPS Activo</span>';
            } else {
                gpsControl.classList.remove('active');
                gpsControl.classList.add('inactive');
                estadoGps.classList.remove('online');
                estadoGps.classList.add('offline');
                estadoGps.innerHTML = '<i class="fas fa-circle"></i><span class="ms-2">GPS Inactivo</span>';
            }
        }

        // Manejar errores de GPS
        function manejarErrorGPS(error) {
            let mensaje = 'Error desconocido';

            switch (error.code) {
                case error.PERMISSION_DENIED:
                    mensaje = 'Has denegado el permiso de geolocalización. Actívalo en la configuración de tu navegador.';
                    break;
                case error.POSITION_UNAVAILABLE:
                    mensaje = 'La información de ubicación no está disponible.';
                    break;
                case error.TIMEOUT:
                    mensaje = 'Tiempo de espera agotado al obtener la ubicación.';
                    break;
            }

            actualizarEstadoGPS(false);
            mostrarNotificación('Error de GPS', mensaje, 'danger');
        }

        // Mostrar error en el mapa
        function mostrarErrorMapa(mensaje) {
            const elementoMapa = document.getElementById('mapa-viaje-curso');
            if (elementoMapa) {
                elementoMapa.innerHTML = `
                    <div class="d-flex flex-column align-items-center justify-content-center h-100 bg-light">
                        <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                        <h5 class="text-center">${mensaje}</h5>
                        <button onclick="location.reload()" class="btn btn-primary mt-3">
                            <i class="fas fa-redo"></i> Reintentar
                        </button>
                    </div>
                `;
            }
        }

        // Sistema de notificaciones
        function mostrarNotificación(titulo, mensaje, tipo = 'info') {
            const notificacion = document.createElement('div');
            notificacion.className = `alert alert-${tipo} alert-dismissible fade show position-fixed`;
            notificacion.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            notificacion.innerHTML = `
                <h6 class="mb-1"><i class="fas fa-info-circle me-2"></i>${titulo}</h6>
                <p class="mb-0">${mensaje}</p>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.body.appendChild(notificacion);

            setTimeout(() => {
                if (notificacion.parentNode) {
                    notificacion.remove();
                }
            }, 4000);
        }

        // Limpiar al salir de la página
        window.addEventListener('beforeunload', () => {
            if (watchId !== null) {
                navigator.geolocation.clearWatch(watchId);
            }
        });

        // Funciones existentes del viaje
        function completarViaje(viajeId) {
            if (!confirm('¿Confirmas que el viaje se ha completado exitosamente?')) {
                return;
            }

            fetch('<?= URL_APP ?>/04_api/viajes/completar.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ viaje_id: viajeId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.exito) {
                    alert(data.mensaje);
                    location.reload();
                } else {
                    alert(data.mensaje || 'Error al completar el viaje');
                }
            })
            .catch(error => alert('Error de conexión'));
        }

        function cancelarViaje(viajeId) {
            if (!confirm('¿Estás seguro de cancelar este viaje? Se notificará a todos los pasajeros.')) {
                return;
            }

            fetch('<?= URL_APP ?>/04_api/viajes/cancelar.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ viaje_id: viajeId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.exito) {
                    alert(data.mensaje);
                    window.location.href = '<?= URL_APP ?>/conductor/mis-viajes';
                } else {
                    alert(data.mensaje || 'Error al cancelar el viaje');
                }
            })
            .catch(error => alert('Error de conexión'));
        }
    </script>
</body>
</html>