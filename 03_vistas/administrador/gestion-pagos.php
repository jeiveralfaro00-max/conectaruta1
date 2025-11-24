<?php
/**
 * Gestión de Pagos - Administrador
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();

// Filtros
$estadoFiltro = $_GET['estado'] ?? 'todos';
$periodo = $_GET['periodo'] ?? 'mes';
$busqueda = $_GET['busqueda'] ?? '';

$whereCondiciones = [];
$parametros = [];

if ($estadoFiltro !== 'todos') {
    $whereCondiciones[] = "r.estado = ?";
    $parametros[] = $estadoFiltro;
}

if (!empty($busqueda)) {
    $whereCondiciones[] = "(u.nombre LIKE ? OR u.email LIKE ? OR v.origen LIKE ? OR v.destino LIKE ?)";
    $busquedaLike = "%$busqueda%";
    $parametros[] = $busquedaLike;
    $parametros[] = $busquedaLike;
    $parametros[] = $busquedaLike;
    $parametros[] = $busquedaLike;
}

if ($periodo !== 'todos') {
    switch ($periodo) {
        case 'hoy':
            $whereCondiciones[] = "DATE(r.fecha_pago) = CURDATE()";
            break;
        case 'semana':
            $whereCondiciones[] = "DATE(r.fecha_pago) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            break;
        case 'mes':
            $whereCondiciones[] = "DATE(r.fecha_pago) >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)";
            break;
        case 'año':
            $whereCondiciones[] = "DATE(r.fecha_pago) >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)";
            break;
    }
}

$where = !empty($whereCondiciones) ? 'WHERE ' . implode(' AND ', $whereCondiciones) : '';

$sql = "SELECT r.*,
    v.origen, v.destino, v.fecha_viaje, v.hora_salida,
    u.nombre as pasajero_nombre, u.email as pasajero_email,
    u.telefono as pasajero_telefono,
    c.nombre as conductor_nombre, c.email as conductor_email
    FROM reservas r
    INNER JOIN viajes v ON r.viaje_id = v.id
    INNER JOIN usuarios u ON r.pasajero_id = u.id
    INNER JOIN usuarios c ON v.conductor_id = c.id
    $where
    ORDER BY r.fecha_pago DESC
    LIMIT 50";

$pagos = $bd->obtenerTodos($sql, $parametros);

// Estadísticas de pagos
$sqlStats = "SELECT
    COUNT(*) as total_pagos,
    SUM(r.precio_total) as total_ingresos,
    AVG(r.precio_total) as promedio_pago,
    (SELECT COUNT(*) FROM reservas WHERE estado = 'pendiente_pago') as pendientes,
    (SELECT COUNT(*) FROM reservas WHERE estado = 'fallido') as fallidos
    FROM reservas";

$stats = $bd->obtenerUno($sqlStats);

$titulo = 'Gestión de Pagos';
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

        /* Payment status */
        .payment-status {
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .payment-status.pendiente {
            background: var(--admin-accent-yellow);
            color: var(--admin-secondary);
        }

        .payment-status.completado {
            background: var(--admin-accent-green);
            color: var(--admin-white);
        }

        .payment-status.fallido {
            background: var(--admin-accent-red);
            color: var(--admin-white);
        }

        /* Amount display */
        .amount {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--admin-primary);
        }

        .amount-success {
            color: var(--admin-accent-green);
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
<body>
    <?php include __DIR__ . '/../includes/navbar-admin.php'; ?>

    <div class="container mt-4 mb-5">
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><i class="fas fa-credit-card"></i> <?= $titulo ?></h2>
                    <p class="mb-0 opacity-75">Administración completa de pagos y transacciones</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="panel.php" class="btn" style="background: var(--admin-quaternary); color: white;">
                        <i class="fas fa-arrow-left"></i> Volver al Panel
                    </a>
                </div>
            </div>
        </div>

        <!-- Estadísticas principales -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="card-body text-center">
                        <i class="fas fa-dollar-sign stat-icon"></i>
                        <h3 class="stat-number"><?= number_format($stats['total_ingresos'] ?? 0, 0) ?></h3>
                        <p class="stat-label">Total Ingresos</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="card-body text-center">
                        <i class="fas fa-check-circle stat-icon" style="color: var(--admin-accent-green);"></i>
                        <h3 class="stat-number"><?= $stats['total_pagos'] ?? 0 ?></h3>
                        <p class="stat-label">Pagos Totales</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="card-body text-center">
                        <i class="fas fa-clock stat-icon" style="color: var(--admin-accent-yellow);"></i>
                        <h3 class="stat-number"><?= $stats['pendientes'] ?? 0 ?></h3>
                        <p class="stat-label">Pendientes</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="card-body text-center">
                        <i class="fas fa-exclamation-triangle stat-icon" style="color: var(--admin-accent-red);"></i>
                        <h3 class="stat-number"><?= $stats['fallidos'] ?? 0 ?></h3>
                        <p class="stat-label">Fallidos</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-filter"></i> Filtros de Pagos</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Estado del Pago</label>
                        <select name="estado" class="form-select">
                            <option value="todos" <?= $estadoFiltro === 'todos' ? 'selected' : '' ?>>Todos</option>
                            <option value="pendiente" <?= $estadoFiltro === 'pendiente' ? 'selected' : '' ?>>Pendientes</option>
                            <option value="completado" <?= $estadoFiltro === 'completado' ? 'selected' : '' ?>>Completados</option>
                            <option value="fallido" <?= $estadoFiltro === 'fallido' ? 'selected' : '' ?>>Fallidos</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Período</label>
                        <select name="periodo" class="form-select">
                            <option value="todos" <?= $periodo === 'todos' ? 'selected' : '' ?>>Todos</option>
                            <option value="hoy" <?= $periodo === 'hoy' ? 'selected' : '' ?>>Hoy</option>
                            <option value="semana" <?= $periodo === 'semana' ? 'selected' : '' ?>>Última Semana</option>
                            <option value="mes" <?= $periodo === 'mes' ? 'selected' : '' ?>>Este Mes</option>
                            <option value="año" <?= $periodo === 'año' ? 'selected' : '' ?>>Este Año</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Buscar</label>
                        <input type="text" name="busqueda" class="form-control"
                               value="<?= htmlspecialchars($busqueda) ?>"
                               placeholder="Nombre, email o ruta">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filtrar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Lista de pagos -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-list"></i> Lista de Pagos
                    <span class="badge bg-light text-dark"><?= count($pagos) ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($pagos)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-credit-card fa-3x mb-3" style="color: var(--admin-gray);"></i>
                        <h5 class="text-muted">No se encontraron pagos</h5>
                        <p class="text-muted">Intenta con otros filtros de búsqueda</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Pasajero</th>
                                    <th>Conductor</th>
                                    <th>Ruta</th>
                                    <th>Fecha Viaje</th>
                                    <th>Monto</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pagos as $pago): ?>
                                    <tr>
                                        <td><?= $pago['id'] ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($pago['pasajero_nombre']) ?></strong><br>
                                            <small><?= htmlspecialchars($pago['pasajero_email']) ?></small>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($pago['conductor_nombre']) ?></strong><br>
                                            <small><?= htmlspecialchars($pago['conductor_email']) ?></small>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($pago['origen']) ?></strong><br>
                                            <i class="fas fa-arrow-right small"></i>
                                            <strong><?= htmlspecialchars($pago['destino']) ?></strong>
                                        </td>
                                        <td>
                                            <?= formatearFecha($pago['fecha_viaje'], 'corto') ?><br>
                                            <small><?= $pago['hora_salida'] ?></small>
                                        </td>
                                        <td class="amount amount-success">
                                            <?= formatearPrecio($pago['precio_total']) ?>
                                        </td>
                                        <td>
                                            <span class="payment-status <?= $pago['estado'] ?>">
                                                <?= ucfirst($pago['estado']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-sm btn-info" onclick="verDetallePago(<?= $pago['id'] ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($pago['estado'] === 'pendiente'): ?>
                                                    <button class="btn btn-sm btn-success" onclick="confirmarPago(<?= $pago['id'] ?>)">
                                                        <i class="fas fa-check"></i> Confirmar
                                                    </button>
                                                <?php endif; ?>
                                            </div>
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

    <?php include __DIR__ . '/../includes/pie-admin.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function verDetallePago(pagoId) {
            // Mostrar detalles completos del pago
            alert('Función de detalles de pago en desarrollo. ID: ' + pagoId);
        }

        function confirmarPago(pagoId) {
            if (!confirm('¿Confirmar el pago #' + pagoId + '? Esta acción es permanente.')) {
                // Aquí iría la lógica para confirmar el pago
                alert('Función de confirmación de pago en desarrollo. ID: ' + pagoId);
            }
        }

        // Auto-refresh cada 30 segundos para pagos en tiempo real
        setInterval(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>