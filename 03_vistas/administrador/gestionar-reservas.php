<?php
/**
 * Gestión de Reservas - Administrador 
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();

// Filtros
$filtroEstado = $_GET['estado'] ?? 'todos';

$whereCondiciones = [];
$parametros = [];

if ($filtroEstado !== 'todos') {
    $whereCondiciones[] = "r.estado = ?";
    $parametros[] = $filtroEstado;
}

$where = !empty($whereCondiciones) ? 'WHERE ' . implode(' AND ', $whereCondiciones) : '';

$sql = "SELECT r.*, 
        v.origen, v.destino, v.fecha_viaje, v.hora_salida,
        u.nombre as pasajero_nombre, u.email as pasajero_email,
        c.nombre as conductor_nombre
        FROM reservas r
        INNER JOIN viajes v ON r.viaje_id = v.id
        INNER JOIN usuarios u ON r.pasajero_id = u.id
        INNER JOIN usuarios c ON v.conductor_id = c.id
        $where
        ORDER BY r.fecha_reserva DESC";

$reservas = $bd->obtenerTodos($sql, $parametros);

// Estadísticas
$sqlStats = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN estado = 'confirmada' THEN 1 ELSE 0 END) as confirmadas,
    SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as completadas,
    SUM(CASE WHEN estado = 'cancelada' THEN 1 ELSE 0 END) as canceladas,
    SUM(CASE WHEN estado IN ('confirmada', 'completada') THEN precio_total ELSE 0 END) as ingresos_totales
    FROM reservas";

$stats = $bd->obtenerUno($sqlStats);

$titulo = 'Gestión de Reservas';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?> - <?= NOMBRE_APP ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= URL_APP ?>/08_publico/css/admin.css">
</head>
<body>
   <?php include __DIR__ . '/../includes/navbar-admin.php'; ?>

    <div class="container-fluid mt-4 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-ticket-alt"></i> <?= $titulo ?></h2>
            <a href="panel.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h3><?= $stats['total'] ?></h3>
                        <p class="text-muted mb-0">Total Reservas</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-warning"><?= $stats['confirmadas'] ?></h3>
                        <p class="text-muted mb-0">Confirmadas</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-success"><?= $stats['completadas'] ?></h3>
                        <p class="text-muted mb-0">Completadas</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-success"><?= formatearPrecio($stats['ingresos_totales']) ?></h3>
                        <p class="text-muted mb-0">Ingresos Totales</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Estado</label>
                        <select name="estado" class="form-select">
                            <option value="todos">Todos</option>
                            <option value="pendiente" <?= $filtroEstado === 'pendiente' ? 'selected' : '' ?>>Pendientes</option>
                            <option value="confirmada" <?= $filtroEstado === 'confirmada' ? 'selected' : '' ?>>Confirmadas</option>
                            <option value="completada" <?= $filtroEstado === 'completada' ? 'selected' : '' ?>>Completadas</option>
                            <option value="cancelada" <?= $filtroEstado === 'cancelada' ? 'selected' : '' ?>>Canceladas</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                        <a href="pagos.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabla -->
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">
                    <i class="fas fa-list"></i> Reservas
                    <span class="badge bg-light text-dark"><?= count($reservas) ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($reservas)): ?>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle"></i> No hay reservas.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Código</th>
                                    <th>Pasajero</th>
                                    <th>Viaje</th>
                                    <th>Conductor</th>
                                    <th>Fecha Viaje</th>
                                    <th>Asientos</th>
                                    <th>Total</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservas as $reserva): ?>
                                    <tr>
                                        <td><strong><?= $reserva['codigo_reserva'] ?></strong></td>
                                        <td><?= htmlspecialchars($reserva['pasajero_nombre']) ?></td>
                                        <td>
                                            <small>
                                                <?= htmlspecialchars($reserva['origen']) ?> →
                                                <?= htmlspecialchars($reserva['destino']) ?>
                                            </small>
                                        </td>
                                        <td><?= htmlspecialchars($reserva['conductor_nombre']) ?></td>
                                        <td><?= formatearFecha($reserva['fecha_viaje'], 'corto') ?></td>
                                        <td><span class="badge bg-primary"><?= $reserva['cantidad_asientos'] ?></span></td>
                                        <td><strong class="text-success"><?= formatearPrecio($reserva['precio_total']) ?></strong></td>
                                        <td>
                                            <span class="badge bg-<?= 
                                                $reserva['estado'] === 'confirmada' ? 'warning' :
                                                ($reserva['estado'] === 'completada' ? 'success' :
                                                ($reserva['estado'] === 'cancelada' ? 'danger' : 'secondary'))
                                            ?>">
                                                <?= ucfirst($reserva['estado']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="verReserva(<?= $reserva['id'] ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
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
        function verReserva(reservaId) {
            alert('Detalle de reserva #' + reservaId);
        }
    </script>
</body>
</html>