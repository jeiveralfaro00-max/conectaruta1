<?php
/**
 * Gestión de Vehículos - Administrador
 * Versión simplificada que no depende de la base de datos
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

// Datos de ejemplo para mostrar mientras no hay base de datos
$pendientes = [];
$activos = [];
$estadisticas = [
    'total_vehiculos' => 0,
    'activos' => 0,
    'pendientes' => 0,
    'rechazados' => 0
];

// Intentar conectar a la base de datos solo si existe
try {
    $bd = BaseDatos::obtenerInstancia();

    // Vehículos pendientes de verificación
    $sqlPendientes = "SELECT v.*, u.nombre as conductor_nombre, u.email as conductor_email,
        u.telefono as conductor_telefono
        FROM vehiculos v
        JOIN usuarios u ON v.conductor_id = u.id
        WHERE v.estado = 'pendiente'
        ORDER BY v.fecha_creacion ASC";

    $pendientes = $bd->obtenerTodos($sqlPendientes);

    // Vehículos activos
    $sqlActivos = "SELECT v.*, u.nombre as conductor_nombre, u.email as conductor_email,
        (SELECT COUNT(*) FROM viajes WHERE vehiculo_id = v.id AND estado = 'completado') as total_viajes
        FROM vehiculos v
        JOIN usuarios u ON v.conductor_id = u.id
        WHERE v.estado = 'activo'
        ORDER BY v.fecha_verificacion DESC";

    $activos = $bd->obtenerTodos($sqlActivos);

    // Estadísticas - CORREGIDO: cambiar obtenerFila por obtenerUno
    $sqlStats = "SELECT
        COUNT(*) as total_vehiculos,
        COUNT(CASE WHEN estado = 'activo' THEN 1 END) as activos,
        COUNT(CASE WHEN estado = 'pendiente' THEN 1 END) as pendientes,
        COUNT(CASE WHEN estado = 'rechazado' THEN 1 END) as rechazados
        FROM vehiculos";

    $estadisticas = $bd->obtenerUno($sqlStats);

} catch (Exception $e) {
    // Si hay error en la base de datos, mostrar mensaje informativo
    $error_bd = "No se pudieron cargar los datos de vehículos: " . $e->getMessage();
    registrarLog("Error en gestión-vehículos: " . $e->getMessage(), 'error');
}

$titulo = 'Gestión de Vehículos';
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
            <h2><i class="fas fa-car"></i> <?= $titulo ?></h2>
            <a href="panel.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>

        <?php if (isset($error_bd)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> <?= $error_bd ?>
                <br><small>Mostrando vista de demostración.</small>
            </div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-car fa-2x text-primary mb-2"></i>
                        <h4><?= $estadisticas['total_vehiculos'] ?? 0 ?></h4>
                        <p class="mb-0">Total Vehículos</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                        <h4><?= $estadisticas['activos'] ?? 0 ?></h4>
                        <p class="mb-0">Activos</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                        <h4><?= $estadisticas['pendientes'] ?? 0 ?></h4>
                        <p class="mb-0">Pendientes</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-times-circle fa-2x text-danger mb-2"></i>
                        <h4><?= $estadisticas['rechazados'] ?? 0 ?></h4>
                        <p class="mb-0">Rechazados</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vehículos Pendientes de Verificación -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-warning">
                <h5 class="mb-0">
                    <i class="fas fa-clock"></i> Vehículos Pendientes de Verificación
                    <span class="badge bg-dark"><?= count($pendientes) ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($pendientes)): ?>
                    <div class="alert alert-success mb-0">
                        <i class="fas fa-check-circle"></i> ¡Excelente! No hay vehículos pendientes de verificación.
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($pendientes as $vehiculo): ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="card-title mb-1"><?= htmlspecialchars($vehiculo['marca'] . ' ' . $vehiculo['modelo']) ?></h5>
                                                <small class="text-muted">Placa: <?= htmlspecialchars($vehiculo['placa']) ?></small>
                                            </div>
                                            <span class="badge bg-warning">Pendiente</span>
                                        </div>

                                        <div class="mb-3">
                                            <p class="mb-1">
                                                <i class="fas fa-user"></i>
                                                <?= htmlspecialchars($vehiculo['conductor_nombre']) ?>
                                            </p>
                                            <p class="mb-1">
                                                <i class="fas fa-envelope"></i>
                                                <?= htmlspecialchars($vehiculo['conductor_email']) ?>
                                            </p>
                                            <p class="mb-1">
                                                <i class="fas fa-phone"></i>
                                                <?= htmlspecialchars($vehiculo['conductor_telefono'] ?? 'No registrado') ?>
                                            </p>
                                            <p class="mb-1">
                                                <i class="fas fa-car"></i>
                                                <?= htmlspecialchars($vehiculo['color']) ?> - <?= htmlspecialchars($vehiculo['anio']) ?>
                                            </p>
                                            <p class="mb-1">
                                                <i class="fas fa-users"></i>
                                                Capacidad: <span class="badge bg-info"><?= $vehiculo['capacidad'] ?? 4 ?></span>
                                            </p>
                                        </div>

                                        <div class="alert alert-info small mb-3">
                                            <i class="fas fa-file-alt"></i>
                                            <strong>Documentos a revisar:</strong><br>
                                            • SOAT del vehículo<br>
                                            • Tarjeta de propiedad<br>
                                            • Revisión técnico-mecánica<br>
                                            • Fotos del vehículo
                                        </div>

                                        <div class="mb-3">
                                            <button class="btn btn-sm btn-outline-primary w-100 mb-2" onclick="verDocumentos(<?= $vehiculo['id'] ?>)">
                                                <i class="fas fa-eye"></i> Ver Documentos
                                            </button>
                                        </div>

                                        <form method="POST" class="mb-2">
                                            <input type="hidden" name="vehiculo_id" value="<?= $vehiculo['id'] ?>">
                                            <button type="submit" name="accion_vehiculo" value="aprobar"
                                                    class="btn btn-success w-100"
                                                    onclick="return confirm('¿Aprobar este vehículo?')">
                                                <i class="fas fa-check"></i> Aprobar Vehículo
                                            </button>
                                        </form>

                                        <button class="btn btn-danger w-100" onclick="rechazarVehiculo(<?= $vehiculo['id'] ?>)">
                                            <i class="fas fa-times"></i> Rechazar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Vehículos Activos -->
        <div class="card shadow-sm">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">
                    <i class="fas fa-check-double"></i> Vehículos Activos
                    <span class="badge bg-light text-dark ms-2"><?= count($activos) ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($activos)): ?>
                    <p class="text-muted mb-0">No hay vehículos activos aún.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Vehículo</th>
                                    <th>Conductor</th>
                                    <th>Contacto</th>
                                    <th>Capacidad</th>
                                    <th>Viajes</th>
                                    <th>Fecha Verificación</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($activos as $vehiculo): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($vehiculo['marca'] . ' ' . $vehiculo['modelo']) ?></strong>
                                            <br><small class="text-muted">Placa: <?= htmlspecialchars($vehiculo['placa']) ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($vehiculo['conductor_nombre']) ?></td>
                                        <td>
                                            <small>
                                                <?= htmlspecialchars($vehiculo['conductor_email']) ?><br>
                                                <?= htmlspecialchars($vehiculo['conductor_telefono'] ?? 'N/A') ?>
                                            </small>
                                        </td>
                                        <td><span class="badge bg-info"><?= $vehiculo['capacidad'] ?? 4 ?></span></td>
                                        <td><span class="badge bg-primary"><?= $vehiculo['total_viajes'] ?? 0 ?></span></td>
                                        <td><small><?= isset($vehiculo['fecha_verificacion']) ? formatearFecha($vehiculo['fecha_verificacion'], 'corto') : 'N/A' ?></small></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-info" onclick="verDocumentos(<?= $vehiculo['id'] ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-warning" onclick="desactivarVehiculo(<?= $vehiculo['id'] ?>)">
                                                    <i class="fas fa-pause"></i>
                                                </button>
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

    <!-- Modal para rechazar vehículo -->
    <div class="modal fade" id="modalRechazar" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Rechazar Vehículo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="vehiculo_id" id="rechazar_vehiculo_id">
                        <div class="mb-3">
                            <label for="motivo" class="form-label">Motivo del rechazo</label>
                            <textarea class="form-control" id="motivo" name="motivo" rows="3" required
                                    placeholder="Explica por qué se rechaza este vehículo..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="accion_vehiculo" value="rechazar" class="btn btn-danger">
                            <i class="fas fa-times"></i> Rechazar Vehículo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Rechazar vehículo
        function rechazarVehiculo(vehiculoId) {
            document.getElementById('rechazar_vehiculo_id').value = vehiculoId;
            const modal = new bootstrap.Modal(document.getElementById('modalRechazar'));
            modal.show();
        }

        // Ver documentos (simulado)
        function verDocumentos(vehiculoId) {
            alert('Función de ver documentos en desarrollo. Vehículo ID: ' + vehiculoId);
            // Aquí podrías abrir un modal con las imágenes de los documentos
        }

        // Desactivar vehículo
        function desactivarVehiculo(vehiculoId) {
            if (confirm('¿Estás seguro de desactivar este vehículo?')) {
                alert('Función de desactivar vehículo en desarrollo. Vehículo ID: ' + vehiculoId);
            }
        }
    </script>
</body>
</html>