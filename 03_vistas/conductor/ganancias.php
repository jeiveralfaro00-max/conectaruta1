<?php
/**
 * Ganancias - Conductor
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar que esté logueado y sea conductor
if (!estaLogueado() || !esConductor()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// Filtros
$periodo = $_GET['periodo'] ?? 'mes';
$fechaInicio = '';
$fechaFin = date('Y-m-d');

switch ($periodo) {
    case 'hoy':
        $fechaInicio = date('Y-m-d');
        break;
    case 'semana':
        $fechaInicio = date('Y-m-d', strtotime('-7 days'));
        break;
    case 'mes':
        $fechaInicio = date('Y-m-01');
        break;
    case 'año':
        $fechaInicio = date('Y-01-01');
        break;
    case 'todo':
        $fechaInicio = '2000-01-01';
        break;
}

// Estadísticas generales
$sqlEstadisticas = "SELECT 
    SUM(r.precio_total) as total_ganancias,
    COUNT(DISTINCT r.viaje_id) as total_viajes,
    COUNT(r.id) as total_reservas,
    SUM(r.cantidad_asientos) as total_asientos
    FROM reservas r
    INNER JOIN viajes v ON r.viaje_id = v.id
    WHERE v.conductor_id = ?
    AND r.estado IN ('confirmada', 'completada')
    AND v.fecha_viaje BETWEEN ? AND ?";

$estadisticas = $bd->obtenerUno($sqlEstadisticas, [$usuario['id'], $fechaInicio, $fechaFin]);

// Detalle de ganancias por viaje
$sqlDetalle = "SELECT v.*, 
    SUM(r.precio_total) as ingresos_viaje,
    COUNT(r.id) as reservas_viaje,
    SUM(r.cantidad_asientos) as asientos_vendidos
    FROM viajes v
    INNER JOIN reservas r ON v.id = r.viaje_id
    WHERE v.conductor_id = ?
    AND r.estado IN ('confirmada', 'completada')
    AND v.fecha_viaje BETWEEN ? AND ?
    GROUP BY v.id
    ORDER BY v.fecha_viaje DESC";

$detalleViajes = $bd->obtenerTodos($sqlDetalle, [$usuario['id'], $fechaInicio, $fechaFin]);

// Ganancias por mes (últimos 6 meses)
$sqlMensual = "SELECT 
    DATE_FORMAT(v.fecha_viaje, '%Y-%m') as mes,
    SUM(r.precio_total) as total
    FROM reservas r
    INNER JOIN viajes v ON r.viaje_id = v.id
    WHERE v.conductor_id = ?
    AND r.estado IN ('confirmada', 'completada')
    AND v.fecha_viaje >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY mes
    ORDER BY mes ASC";

$gananciasMensuales = $bd->obtenerTodos($sqlMensual, [$usuario['id']]);

$titulo = 'Mis Ganancias';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?> - <?= NOMBRE_APP ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        .page-header {
            background: var(--gradient-conductor);
            border-radius: 20px;
            padding: 2.5rem;
            color: white;
            box-shadow: var(--shadow-conductor);
            position: relative;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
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
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .page-header p {
            opacity: 0.9;
            margin: 0.5rem 0 0 0;
            position: relative;
            z-index: 1;
            font-size: 1.1rem;
        }

        .card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-conductor);
            transition: all 0.3s ease;
            overflow: hidden;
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

        .btn-group {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-conductor);
            padding: 0.8rem;
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .btn-group .btn {
            border-radius: 12px;
            padding: 0.8rem 1.2rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-group .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(30, 58, 138, 0.2);
        }

        .btn-outline-primary {
            color: var(--conductor-primary);
            border-color: var(--conductor-primary);
        }

        .btn-outline-primary:hover {
            background: var(--conductor-primary);
            color: white;
            border-color: var(--conductor-primary);
        }

        .btn-outline-primary.active {
            background: var(--conductor-primary);
            color: white;
            border-color: var(--conductor-primary);
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-conductor);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            border-left: 5px solid;
        }

        .stat-card::before {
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

        .stat-card:hover::before {
            opacity: 1;
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 35px rgba(30, 58, 138, 0.2);
        }

        .stat-card.success {
            border-left-color: var(--conductor-success);
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.02) 0%, rgba(16, 185, 129, 0.01) 100%);
        }

        .stat-card.primary {
            border-left-color: var(--conductor-primary);
            background: linear-gradient(135deg, rgba(30, 58, 138, 0.02) 0%, rgba(30, 58, 138, 0.01) 100%);
        }

        .stat-card.warning {
            border-left-color: var(--conductor-warning);
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.02) 0%, rgba(245, 158, 11, 0.01) 100%);
        }

        .stat-card.info {
            border-left-color: var(--conductor-secondary);
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.02) 0%, rgba(59, 130, 246, 0.01) 100%);
        }

        .stat-card .card-body {
            padding: 2rem;
            text-align: center;
        }

        .stat-card h3 {
            font-weight: 800;
            margin-bottom: 0.5rem;
            font-size: 2.5rem;
            color: var(--conductor-dark);
        }

        .stat-card.text-success h3 {
            color: var(--conductor-success);
        }

        .stat-card.text-primary h3 {
            color: var(--conductor-primary);
        }

        .stat-card.text-warning h3 {
            color: var(--conductor-warning);
        }

        .stat-card.text-info h3 {
            color: var(--conductor-secondary);
        }

        .stat-card p {
            color: var(--conductor-gray);
            font-weight: 600;
            margin: 0;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        .table-responsive {
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background: var(--gradient-conductor);
            color: white;
            border: none;
            padding: 1rem;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        .table tbody tr {
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background: rgba(30, 58, 138, 0.05);
            transform: scale(1.01);
        }

        .table tbody td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #e5e7eb;
        }

        .badge {
            padding: 0.5rem 0.8rem;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge.bg-primary {
            background: var(--conductor-primary) !important;
        }

        .text-success {
            color: var(--conductor-success) !important;
            font-weight: 700;
        }

        .text-primary {
            color: var(--conductor-primary) !important;
            font-weight: 700;
        }

        .text-warning {
            color: var(--conductor-warning) !important;
            font-weight: 700;
        }

        .text-info {
            color: var(--conductor-secondary) !important;
            font-weight: 700;
        }

        .text-muted {
            color: var(--conductor-gray) !important;
            font-weight: 500;
        }

        .text-end {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .mb-0 {
            margin-bottom: 0;
        }

        .mb-3 {
            margin-bottom: 1.5rem;
        }

        .mb-4 {
            margin-bottom: 2rem;
        }

        .shadow-sm {
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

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

            .page-header p {
                font-size: 1rem;
            }

            .btn-group {
                justify-content: center;
            }

            .btn-group .btn {
                flex: 1;
                min-width: 100px;
                font-size: 0.9rem;
            }

            .stat-card {
                margin-bottom: 1.5rem;
            }

            .stat-card h3 {
                font-size: 2rem;
            }

            .card-body {
                padding: 1.5rem;
            }

            .table thead th {
                padding: 0.8rem;
                font-size: 0.8rem;
            }

            .table tbody td {
                padding: 0.8rem;
                font-size: 0.9rem;
            }
        }

        /* Animaciones */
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

        .stat-card {
            animation: slideInUp 0.6s ease-out;
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }

        .card {
            animation: slideInUp 0.6s ease-out;
        }

        .card:nth-child(1) { animation-delay: 0.2s; }
        .card:nth-child(2) { animation-delay: 0.3s; }
        .card:nth-child(3) { animation-delay: 0.4s; }
    </style>
</head>
<body>
  <?php include __DIR__ . '/../includes/navbar-conductor.php'; ?>


    <div class="container mt-4 mb-5">
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><i class="fas fa-chart-line"></i> <?= $titulo ?></h2>
                    <p class="lead mb-0">Revisa tus ingresos y estadísticas financieras</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="<?= URL_APP ?>/conductor/mis-viajes" class="btn-primary-header">
                        <i class="fas fa-route"></i> Ver Viajes
                    </a>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="btn-group" role="group">
                    <a href="?periodo=hoy" class="btn btn-outline-primary <?= $periodo === 'hoy' ? 'active' : '' ?>">
                        Hoy
                    </a>
                    <a href="?periodo=semana" class="btn btn-outline-primary <?= $periodo === 'semana' ? 'active' : '' ?>">
                        Esta Semana
                    </a>
                    <a href="?periodo=mes" class="btn btn-outline-primary <?= $periodo === 'mes' ? 'active' : '' ?>">
                        Este Mes
                    </a>
                    <a href="?periodo=año" class="btn btn-outline-primary <?= $periodo === 'año' ? 'active' : '' ?>">
                        Este Año
                    </a>
                    <a href="?periodo=todo" class="btn btn-outline-primary <?= $periodo === 'todo' ? 'active' : '' ?>">
                        Todo el Tiempo
                    </a>
                </div>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stat-card success shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-success"><?= formatearPrecio($estadisticas['total_ganancias'] ?? 0) ?></h3>
                        <p class="text-muted mb-0">Ganancias Totales</p>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-3">
                <div class="card stat-card primary shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-primary"><?= $estadisticas['total_viajes'] ?? 0 ?></h3>
                        <p class="text-muted mb-0">Viajes Realizados</p>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-3">
                <div class="card stat-card warning shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-warning"><?= $estadisticas['total_reservas'] ?? 0 ?></h3>
                        <p class="text-muted mb-0">Reservas</p>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-3">
                <div class="card stat-card info shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-info"><?= $estadisticas['total_asientos'] ?? 0 ?></h3>
                        <p class="text-muted mb-0">Asientos Vendidos</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Gráfica mensual -->
            <div class="col-lg-8 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Ganancias Mensuales (Últimos 6 meses)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($gananciasMensuales)): ?>
                            <canvas id="chartGanancias" height="100"></canvas>
                        <?php else: ?>
                            <p class="text-muted mb-0">No hay datos para mostrar</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Promedio por viaje -->
            <div class="col-lg-4 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-calculator"></i> Promedios</h5>
                    </div>
                    <div class="card-body">
                        <?php 
                        $promedioViaje = $estadisticas['total_viajes'] > 0 
                            ? $estadisticas['total_ganancias'] / $estadisticas['total_viajes'] 
                            : 0;
                        $promedioReserva = $estadisticas['total_reservas'] > 0 
                            ? $estadisticas['total_ganancias'] / $estadisticas['total_reservas'] 
                            : 0;
                        ?>
                        
                        <div class="mb-4">
                            <h4 class="text-success"><?= formatearPrecio($promedioViaje) ?></h4>
                            <small class="text-muted">Promedio por viaje</small>
                        </div>

                        <div class="mb-4">
                            <h4 class="text-success"><?= formatearPrecio($promedioReserva) ?></h4>
                            <small class="text-muted">Promedio por reserva</small>
                        </div>

                        <div>
                            <h4 class="text-success">
                                <?= $estadisticas['total_viajes'] > 0 
                                    ? number_format($estadisticas['total_asientos'] / $estadisticas['total_viajes'], 1) 
                                    : 0 ?>
                            </h4>
                            <small class="text-muted">Asientos promedio por viaje</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detalle de viajes -->
        <div class="card shadow-sm">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-list"></i> Detalle de Viajes</h5>
            </div>
            <div class="card-body">
                <?php if (empty($detalleViajes)): ?>
                    <p class="text-muted mb-0">No hay viajes en este período</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Ruta</th>
                                    <th class="text-center">Reservas</th>
                                    <th class="text-center">Asientos</th>
                                    <th class="text-end">Ingresos</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($detalleViajes as $viaje): ?>
                                    <tr>
                                        <td><?= formatearFecha($viaje['fecha_viaje'], 'corto') ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($viaje['origen']) ?></strong>
                                            <i class="fas fa-arrow-right small text-muted mx-1"></i>
                                            <strong><?= htmlspecialchars($viaje['destino']) ?></strong>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-primary"><?= $viaje['reservas_viaje'] ?></span>
                                        </td>
                                        <td class="text-center">
                                            <?= $viaje['asientos_vendidos'] ?>/<?= $viaje['asientos_totales'] ?>
                                        </td>
                                        <td class="text-end">
                                            <strong class="text-success"><?= formatearPrecio($viaje['ingresos_viaje']) ?></strong>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="table-active">
                                    <td colspan="2"><strong>TOTAL</strong></td>
                                    <td class="text-center">
                                        <strong><?= $estadisticas['total_reservas'] ?></strong>
                                    </td>
                                    <td class="text-center">
                                        <strong><?= $estadisticas['total_asientos'] ?></strong>
                                    </td>
                                    <td class="text-end">
                                        <strong class="text-success fs-5">
                                            <?= formatearPrecio($estadisticas['total_ganancias']) ?>
                                        </strong>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

   <?php include __DIR__ . '/../includes/pie-conductor.php'; ?>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <?php if (!empty($gananciasMensuales)): ?>
    <script>
        // Gráfica de ganancias mensuales
        const ctx = document.getElementById('chartGanancias').getContext('2d');
        
        const meses = <?= json_encode(array_map(function($g) {
            $fecha = DateTime::createFromFormat('Y-m', $g['mes']);
            return $fecha->format('M Y');
        }, $gananciasMensuales)) ?>;
        
        const ganancias = <?= json_encode(array_map(function($g) {
            return $g['total'];
        }, $gananciasMensuales)) ?>;
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: meses,
                datasets: [{
                    label: 'Ganancias ($)',
                    data: ganancias,
                    backgroundColor: 'rgba(40, 167, 69, 0.5)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return ' + value.toLocaleString('es-CO');
                            }
                        }
                    }
                }
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>