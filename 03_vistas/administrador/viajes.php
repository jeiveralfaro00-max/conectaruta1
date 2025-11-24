<?php
/**
 * Gestión de Viajes - Administrador
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();

// Filtros
$filtroEstado = $_GET['estado'] ?? 'todos';
$filtroConductor = $_GET['conductor'] ?? '';

$whereCondiciones = [];
$parametros = [];

if ($filtroEstado !== 'todos') {
    $whereCondiciones[] = "v.estado = ?";
    $parametros[] = $filtroEstado;
}

if (!empty($filtroConductor)) {
    $whereCondiciones[] = "u.nombre LIKE ?";
    $parametros[] = "%$filtroConductor%";
}

$where = !empty($whereCondiciones) ? 'WHERE ' . implode(' AND ', $whereCondiciones) : '';

$sql = "SELECT v.*, u.nombre as conductor_nombre, u.email as conductor_email,
        ve.marca, ve.modelo, ve.placa,
        (SELECT COUNT(*) FROM reservas WHERE viaje_id = v.id AND estado = 'confirmada') as total_reservas,
        (SELECT SUM(cantidad_asientos) FROM reservas WHERE viaje_id = v.id AND estado = 'confirmada') as asientos_reservados
        FROM viajes v
        INNER JOIN usuarios u ON v.conductor_id = u.id
        LEFT JOIN vehiculos ve ON v.vehiculo_id = ve.id
        $where
        ORDER BY v.fecha_viaje DESC, v.hora_salida DESC";

$viajes = $bd->obtenerTodos($sql, $parametros);

$titulo = 'Gestión de Viajes';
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
                    <h2><i class="fas fa-route"></i> <?= $titulo ?></h2>
                    <p class="mb-0 opacity-75">Supervisión y gestión de todos los viajes del sistema</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="panel.php" class="btn" style="background: var(--admin-quaternary); color: white;">
                        <i class="fas fa-arrow-left"></i> Volver al Panel
                    </a>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-filter"></i> Filtros de Viajes</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Estado del Viaje</label>
                        <select name="estado" class="form-select">
                            <option value="todos">Todos</option>
                            <option value="activo" <?= $filtroEstado === 'activo' ? 'selected' : '' ?>>Activos</option>
                            <option value="completado" <?= $filtroEstado === 'completado' ? 'selected' : '' ?>>Completados</option>
                            <option value="cancelado" <?= $filtroEstado === 'cancelado' ? 'selected' : '' ?>>Cancelados</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Buscar Conductor</label>
                        <input type="text" name="conductor" class="form-control"
                               value="<?= htmlspecialchars($filtroConductor) ?>"
                               placeholder="Nombre del conductor">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-search"></i> Filtrar
                        </button>
                        <a href="viajes.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabla de viajes -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-list"></i> Lista de Viajes
                    <span class="badge" style="background: var(--admin-accent-blue);"><?= count($viajes) ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($viajes)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-route fa-3x mb-3" style="color: var(--admin-gray);"></i>
                        <h5 class="text-muted">No se encontraron viajes</h5>
                        <p class="text-muted">Intenta con otros filtros de búsqueda</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Ruta</th>
                                    <th>Conductor</th>
                                    <th>Fecha/Hora</th>
                                    <th>Asientos</th>
                                    <th>Precio</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($viajes as $viaje): ?>
                                    <tr>
                                        <td><?= $viaje['id'] ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($viaje['origen']) ?></strong>
                                            <i class="fas fa-arrow-right small text-muted mx-1"></i>
                                            <strong><?= htmlspecialchars($viaje['destino']) ?></strong>
                                            <?php if ($viaje['marca']): ?>
                                                <br><small class="text-muted">
                                                    <i class="fas fa-car"></i> <?= htmlspecialchars($viaje['marca'] . ' ' . $viaje['modelo']) ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($viaje['conductor_nombre']) ?></td>
                                        <td>
                                            <?= formatearFecha($viaje['fecha_viaje'], 'corto') ?><br>
                                            <small><?= date('g:i A', strtotime($viaje['hora_salida'])) ?></small>
                                        </td>
                                        <td>
                                            <?= $viaje['asientos_reservados'] ?? 0 ?>/<?= $viaje['asientos_totales'] ?><br>
                                            <small class="text-muted"><?= $viaje['total_reservas'] ?? 0 ?> reservas</small>
                                        </td>
                                        <td><?= formatearPrecio($viaje['precio_por_asiento']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $viaje['estado'] === 'activo' ? 'success' : ($viaje['estado'] === 'completado' ? 'secondary' : 'danger') ?>">
                                                <?= ucfirst($viaje['estado']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-info" onclick="verViaje(<?= $viaje['id'] ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($viaje['estado'] === 'activo'): ?>
                                                    <button class="btn btn-danger" onclick="cancelarViaje(<?= $viaje['id'] ?>)">
                                                        <i class="fas fa-times"></i>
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
        function verViaje(viajeId) {
            window.location.href = 'detalle-viaje.php?id=' + viajeId;
        }

        function cancelarViaje(viajeId) {
            if (!confirm('¿Estás seguro de cancelar este viaje? Se notificará a todos los pasajeros.')) return;
            
            fetch('../04_api/admin/cancelar-viaje.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({viaje_id: viajeId})
            })
            .then(response => response.json())
            .then(data => {
                alert(data.mensaje);
                if (data.exito) location.reload();
            });
        }
    </script>
</body>
</html>