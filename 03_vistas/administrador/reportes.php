<?php
/**
 * Reportes y Estadísticas - Administrador
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();

// Período seleccionado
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

// Estadísticas del período
$sqlStats = "SELECT
    (SELECT COUNT(*) FROM usuarios WHERE DATE(fecha_registro) BETWEEN ? AND ?) as nuevos_usuarios,
    (SELECT COUNT(*) FROM viajes WHERE DATE(fecha_creacion) BETWEEN ? AND ?) as nuevos_viajes,
    (SELECT COUNT(*) FROM reservas WHERE DATE(fecha_reserva) BETWEEN ? AND ?) as nuevas_reservas,
    (SELECT SUM(precio_total) FROM reservas WHERE DATE(fecha_reserva) BETWEEN ? AND ? AND estado IN ('confirmada', 'completada')) as ingresos_periodo,
    (SELECT COUNT(*) FROM viajes WHERE DATE(fecha_viaje) BETWEEN ? AND ? AND estado = 'completado') as viajes_completados";

$parametros = [
    $fechaInicio, $fechaFin,
    $fechaInicio, $fechaFin,
    $fechaInicio, $fechaFin,
    $fechaInicio, $fechaFin,
    $fechaInicio, $fechaFin
];

$stats = $bd->obtenerUno($sqlStats, $parametros);

// Top conductores
$sqlTopConductores = "SELECT u.id, u.nombre, u.email,
    COUNT(DISTINCT v.id) as total_viajes,
    AVG(val.calificacion) as calificacion_promedio,
    SUM(r.precio_total) as ingresos_generados
    FROM usuarios u
    INNER JOIN viajes v ON u.id = v.conductor_id
    LEFT JOIN reservas r ON v.id = r.viaje_id AND r.estado IN ('confirmada', 'completada')
    LEFT JOIN valoraciones val ON val.conductor_id = u.id
    WHERE u.tipo_usuario = 'conductor'
    AND DATE(v.fecha_creacion) BETWEEN ? AND ?
    GROUP BY u.id
    ORDER BY ingresos_generados DESC
    LIMIT 5";

$topConductores = $bd->obtenerTodos($sqlTopConductores, [$fechaInicio, $fechaFin]);

// Rutas más populares
$sqlRutasPopulares = "SELECT
    origen, destino,
    COUNT(*) as cantidad_viajes,
    SUM(asientos_totales - asientos_disponibles) as asientos_vendidos,
    AVG(precio_por_asiento) as precio_promedio
    FROM viajes
    WHERE DATE(fecha_creacion) BETWEEN ? AND ?
    GROUP BY origen, destino
    ORDER BY cantidad_viajes DESC
    LIMIT 5";

$rutasPopulares = $bd->obtenerTodos($sqlRutasPopulares, [$fechaInicio, $fechaFin]);

// Datos para gráfica de línea temporal (últimos 7 días)
$sqlTemporal = "SELECT
    DATE(fecha_reserva) as fecha,
    COUNT(*) as cantidad,
    SUM(precio_total) as ingresos
    FROM reservas
    WHERE DATE(fecha_reserva) BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE()
    AND estado IN ('confirmada', 'completada')
    GROUP BY DATE(fecha_reserva)
    ORDER BY fecha";

$datosTemporal = $bd->obtenerTodos($sqlTemporal);

$titulo = 'Reportes y Estadísticas';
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

        .card-body {
            padding: 2rem;
        }

        /* Forms */
        .form-control, .form-select {
            background: var(--admin-white);
            border: 2px solid var(--admin-gray-light);
            border-radius: 12px;
            padding: 0.75rem 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--admin-accent-blue);
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        .form-label {
            font-weight: 600;
            color: var(--admin-secondary);
            margin-bottom: 0.5rem;
        }

        /* Buttons */
        .btn {
            border-radius: 12px;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            transition: all 0.3s ease;
            border: none;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .btn-primary {
            background: var(--admin-accent-blue);
        }

        .btn-success {
            background: var(--admin-accent-green);
        }

        .btn-danger {
            background: var(--admin-accent-red);
        }

        .btn-warning {
            background: var(--admin-accent-yellow);
            color: var(--admin-secondary);
        }

        .btn-secondary {
            background: var(--admin-quaternary);
        }

        /* Table */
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

        /* Stat cards */
        .stat-card {
            background: var(--admin-white);
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            border: 2px solid var(--admin-gray-light);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            border-color: var(--admin-accent-blue);
        }

        .stat-card .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--admin-primary);
            margin-bottom: 0.5rem;
        }

        .stat-card .stat-label {
            color: var(--admin-gray);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }

        .stat-card .stat-icon {
            font-size: 3rem;
            color: var(--admin-accent-blue);
            opacity: 0.3;
            margin-bottom: 1rem;
        }

        /* Chart container */
        .chart-container {
            position: relative;
            height: 300px;
            background: var(--admin-white);
            border-radius: 12px;
            padding: 1rem;
            border: 1px solid var(--admin-border);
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

            .stat-card .stat-number {
                font-size: 2rem;
            }
        }
    </style>
</head>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?> - <?= NOMBRE_APP ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
   <?php include __DIR__ . '/../includes/navbar-admin.php'; ?>

    <div class="container mt-4 mb-5">
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><i class="fas fa-chart-bar"></i> <?= $titulo ?></h2>
                    <p class="mb-0 opacity-75">Análisis completo del rendimiento del sistema</p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="no-print">
                        <button onclick="window.print()" class="btn btn-secondary me-2" style="background: var(--admin-quaternary); color: white;">
                            <i class="fas fa-print"></i> Imprimir
                        </button>
                        <button onclick="exportarDatos()" class="btn btn-success me-2">
                            <i class="fas fa-file-excel"></i> Exportar
                        </button>
                        <a href="panel.php" class="btn btn-secondary" style="background: var(--admin-quaternary); color: white;">
                            <i class="fas fa-arrow-left"></i> Volver
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Selector de período -->
        <div class="card mb-4 no-print">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-calendar"></i> Período de Análisis</h5>
            </div>
            <div class="card-body">
                <div class="btn-group" role="group">
                    <a href="?periodo=hoy" class="btn btn-outline-primary <?= $periodo === 'hoy' ? 'active' : '' ?>">
                        Hoy
                    </a>
                    <a href="?periodo=semana" class="btn btn-outline-primary <?= $periodo === 'semana' ? 'active' : '' ?>">
                        Última Semana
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
                <span class="ms-3 text-muted">
                    Período: <?= formatearFecha($fechaInicio, 'corto') ?> - <?= formatearFecha($fechaFin, 'corto') ?>
                </span>
            </div>
        </div>

        <!-- Estadísticas del período -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card" onclick="animarTarjeta(this)">
                    <div class="card-body text-center">
                        <i class="fas fa-user-plus stat-icon"></i>
                        <h3 class="stat-number" data-target="<?= $stats['nuevos_usuarios'] ?? 0 ?>">0</h3>
                        <p class="stat-label">Nuevos Usuarios</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card" onclick="animarTarjeta(this)">
                    <div class="card-body text-center">
                        <i class="fas fa-route stat-icon" style="color: var(--admin-accent-yellow);"></i>
                        <h3 class="stat-number" data-target="<?= $stats['nuevos_viajes'] ?? 0 ?>" style="color: var(--admin-accent-yellow);">0</h3>
                        <p class="stat-label">Nuevos Viajes</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card" onclick="animarTarjeta(this)">
                    <div class="card-body text-center">
                        <i class="fas fa-ticket-alt stat-icon" style="color: var(--admin-accent-purple);"></i>
                        <h3 class="stat-number" data-target="<?= $stats['nuevas_reservas'] ?? 0 ?>" style="color: var(--admin-accent-purple);">0</h3>
                        <p class="stat-label">Nuevas Reservas</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card" onclick="animarTarjeta(this)">
                    <div class="card-body text-center">
                        <i class="fas fa-dollar-sign stat-icon" style="color: var(--admin-accent-green);"></i>
                        <h3 class="stat-number" data-target="<?= $stats['ingresos_periodo'] ?? 0 ?>" style="color: var(--admin-accent-green);"><?= formatearPrecio($stats['ingresos_periodo'] ?? 0) ?></h3>
                        <p class="stat-label">Ingresos Generados</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficas Interactivas -->
        <div class="row mb-4">
            <!-- Gráfica de Barras -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Resumen General</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="chartBarras"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gráfica de Dona -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-pie"></i> Distribución de Actividad</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="chartDona"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráfica de Línea Temporal -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-chart-line"></i> Tendencia de Reservas (Últimos 7 días)</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="chartLinea"></canvas>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Top Conductores -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0"><i class="fas fa-trophy"></i> Top 5 Conductores</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($topConductores)): ?>
                            <p class="text-muted mb-0">No hay datos en este período</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Conductor</th>
                                            <th>Viajes</th>
                                            <th>Calificación</th>
                                            <th>Ingresos</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $posicion = 1; ?>
                                        <?php foreach ($topConductores as $conductor): ?>
                                            <tr class="tabla-hover-efecto">
                                                <td>
                                                    <?php if ($posicion === 1): ?>
                                                        <i class="fas fa-trophy text-warning fa-lg"></i>
                                                    <?php elseif ($posicion === 2): ?>
                                                        <i class="fas fa-medal text-secondary fa-lg"></i>
                                                    <?php elseif ($posicion === 3): ?>
                                                        <i class="fas fa-medal text-danger fa-lg"></i>
                                                    <?php else: ?>
                                                        <?= $posicion ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td><strong><?= htmlspecialchars($conductor['nombre']) ?></strong></td>
                                                <td><span class="badge bg-primary"><?= $conductor['total_viajes'] ?></span></td>
                                                <td>
                                                    <span class="text-warning">
                                                        <?= $conductor['calificacion_promedio'] ? number_format($conductor['calificacion_promedio'], 1) : 'N/A' ?>
                                                        <i class="fas fa-star"></i>
                                                    </span>
                                                </td>
                                                <td class="text-success"><strong><?= formatearPrecio($conductor['ingresos_generados'] ?? 0) ?></strong></td>
                                            </tr>
                                            <?php $posicion++; ?>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Rutas más populares -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-map-marked-alt"></i> Rutas Más Populares</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($rutasPopulares)): ?>
                            <p class="text-muted mb-0">No hay datos en este período</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Ruta</th>
                                            <th>Viajes</th>
                                            <th>Asientos</th>
                                            <th>Precio Prom.</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($rutasPopulares as $ruta): ?>
                                            <tr class="tabla-hover-efecto">
                                                <td>
                                                    <strong><?= htmlspecialchars($ruta['origen']) ?></strong>
                                                    <i class="fas fa-arrow-right small mx-1"></i>
                                                    <strong><?= htmlspecialchars($ruta['destino']) ?></strong>
                                                </td>
                                                <td><span class="badge bg-info"><?= $ruta['cantidad_viajes'] ?></span></td>
                                                <td><span class="badge bg-warning"><?= $ruta['asientos_vendidos'] ?? 0 ?></span></td>
                                                <td class="text-success"><strong><?= formatearPrecio($ruta['precio_promedio'] ?? 0) ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php include __DIR__ . '/../includes/pie-admin.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Animación de contador
        document.addEventListener('DOMContentLoaded', function() {
            const contadores = document.querySelectorAll('.contador');
            
            contadores.forEach(contador => {
                const target = parseInt(contador.getAttribute('data-target'));
                const duration = 2000;
                const increment = target / (duration / 16);
                let current = 0;
                
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        contador.textContent = target;
                        clearInterval(timer);
                    } else {
                        contador.textContent = Math.floor(current);
                    }
                }, 16);
            });
        });

        // Función para animar tarjetas
        function animarTarjeta(element) {
            element.style.transform = 'scale(1.05)';
            setTimeout(() => {
                element.style.transform = 'scale(1)';
            }, 200);
        }

        // Gráfica de Barras
        const ctxBarras = document.getElementById('chartBarras').getContext('2d');
        new Chart(ctxBarras, {
            type: 'bar',
            data: {
                labels: ['Usuarios', 'Viajes', 'Reservas', 'Completados'],
                datasets: [{
                    label: 'Cantidad',
                    data: [
                        <?= $stats['nuevos_usuarios'] ?? 0 ?>,
                        <?= $stats['nuevos_viajes'] ?? 0 ?>,
                        <?= $stats['nuevas_reservas'] ?? 0 ?>,
                        <?= $stats['viajes_completados'] ?? 0 ?>
                    ],
                    backgroundColor: [
                        'rgba(13, 110, 253, 0.8)',
                        'rgba(255, 193, 7, 0.8)',
                        'rgba(13, 202, 240, 0.8)',
                        'rgba(25, 135, 84, 0.8)'
                    ],
                    borderColor: [
                        'rgb(13, 110, 253)',
                        'rgb(255, 193, 7)',
                        'rgb(13, 202, 240)',
                        'rgb(25, 135, 84)'
                    ],
                    borderWidth: 2,
                    borderRadius: 10,
                    hoverBackgroundColor: [
                        'rgba(13, 110, 253, 1)',
                        'rgba(255, 193, 7, 1)',
                        'rgba(13, 202, 240, 1)',
                        'rgba(25, 135, 84, 1)'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        titleFont: { size: 16 },
                        bodyFont: { size: 14 },
                        padding: 15,
                        cornerRadius: 10
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.05)' }
                    },
                    x: {
                        grid: { display: false }
                    }
                },
                animation: {
                    duration: 2000,
                    easing: 'easeInOutQuart'
                }
            }
        });

        // Gráfica de Dona
        const ctxDona = document.getElementById('chartDona').getContext('2d');
        new Chart(ctxDona, {
            type: 'doughnut',
            data: {
                labels: ['Usuarios', 'Viajes', 'Reservas', 'Completados'],
                datasets: [{
                    data: [
                        <?= $stats['nuevos_usuarios'] ?? 0 ?>,
                        <?= $stats['nuevos_viajes'] ?? 0 ?>,
                        <?= $stats['nuevas_reservas'] ?? 0 ?>,
                        <?= $stats['viajes_completados'] ?? 0 ?>
                    ],
                    backgroundColor: [
                        'rgba(13, 110, 253, 0.8)',
                        'rgba(255, 193, 7, 0.8)',
                        'rgba(13, 202, 240, 0.8)',
                        'rgba(25, 135, 84, 0.8)'
                    ],
                    borderWidth: 3,
                    borderColor: '#fff',
                    hoverOffset: 20
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            padding: 20,
                            font: { size: 14 },
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        titleFont: { size: 16 },
                        bodyFont: { size: 14 },
                        padding: 15,
                        cornerRadius: 10
                    }
                },
                animation: {
                    animateRotate: true,
                    animateScale: true,
                    duration: 2000
                }
            }
        });

        // Gráfica de Línea Temporal
        const ctxLinea = document.getElementById('chartLinea').getContext('2d');
        new Chart(ctxLinea, {
            type: 'line',
            data: {
                labels: [
                    <?php foreach ($datosTemporal as $dia): ?>
                        '<?= date('d/m', strtotime($dia['fecha'])) ?>',
                    <?php endforeach; ?>
                ],
                datasets: [{
                    label: 'Reservas',
                    data: [
                        <?php foreach ($datosTemporal as $dia): ?>
                            <?= $dia['cantidad'] ?>,
                        <?php endforeach; ?>
                    ],
                    backgroundColor: 'rgba(13, 202, 240, 0.2)',
                    borderColor: 'rgb(13, 202, 240)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 6,
                    pointHoverRadius: 10,
                    pointBackgroundColor: 'rgb(13, 202, 240)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        titleFont: { size: 16 },
                        bodyFont: { size: 14 },
                        padding: 15,
                        cornerRadius: 10
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.05)' }
                    },
                    x: {
                        grid: { display: false }
                    }
                },
                animation: {
                    duration: 2000,
                    easing: 'easeInOutQuart'
                }
            }
        });

        // Función para exportar datos
        function exportarDatos() {
            alert('Función de exportación en desarrollo. Por ahora usa el botón Imprimir.');
        }

        // Efecto hover en tablas
        const filas = document.querySelectorAll('.tabla-hover-efecto');
        filas.forEach(fila => {
            fila.addEventListener('mouseenter', function() {
                this.style.backgroundColor = 'rgba(13, 110, 253, 0.1)';
                this.style.transition = 'all 0.3s ease';
            });
            fila.addEventListener('mouseleave', function() {
                this.style.backgroundColor = '';
            });
        });
    </script>
</body>
</html>