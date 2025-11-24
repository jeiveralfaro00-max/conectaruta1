<?php
/**
 * Verificación de Conductores - Administrador
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();

// Procesar verificación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verificar_conductor'])) {
    $conductorId = (int)$_POST['conductor_id'];
    
    $sql = "UPDATE usuarios SET verificado = 1 WHERE id = ? AND tipo_usuario = 'conductor'";
    $bd->ejecutar($sql, [$conductorId]);
    
    $_SESSION['mensaje_exito'] = 'Conductor verificado exitosamente';
    registrarLog("Admin: Conductor #$conductorId verificado", 'info');
    redirigir('/admin/verificacion.php');
}

// Conductores pendientes de verificación
$sqlPendientes = "SELECT u.*, 
    (SELECT COUNT(*) FROM vehiculos WHERE conductor_id = u.id AND estado = 'activo') as vehiculos_registrados,
    (SELECT COUNT(*) FROM viajes WHERE conductor_id = u.id) as total_viajes
    FROM usuarios u
    WHERE u.tipo_usuario = 'conductor' 
    AND u.verificado = 0
    AND u.estado = 'activo'
    ORDER BY u.fecha_registro ASC";

$pendientes = $bd->obtenerTodos($sqlPendientes);

// Conductores verificados recientemente
$sqlVerificados = "SELECT u.*, 
    (SELECT COUNT(*) FROM vehiculos WHERE conductor_id = u.id AND estado = 'activo') as vehiculos_registrados,
    (SELECT COUNT(*) FROM viajes WHERE conductor_id = u.id) as total_viajes,
    (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = u.id) as calificacion_promedio
    FROM usuarios u
    WHERE u.tipo_usuario = 'conductor' 
    AND u.verificado = 1
    ORDER BY u.fecha_registro DESC
    LIMIT 10";

$verificados = $bd->obtenerTodos($sqlVerificados);

$titulo = 'Verificación de Conductores';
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
            <h2><i class="fas fa-check-circle"></i> <?= $titulo ?></h2>
            <a href="panel.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>

        <?php if (isset($_SESSION['mensaje_exito'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?= $_SESSION['mensaje_exito'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['mensaje_exito']); ?>
        <?php endif; ?>

        <!-- Información -->
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>Proceso de Verificación:</strong> Revisa los datos del conductor y sus documentos antes de verificarlo.
            Los conductores verificados inspiran más confianza a los pasajeros.
        </div>

        <!-- Conductores Pendientes -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-warning">
                <h5 class="mb-0">
                    <i class="fas fa-clock"></i> Conductores Pendientes de Verificación
                    <span class="badge bg-dark"><?= count($pendientes) ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($pendientes)): ?>
                    <div class="alert alert-success mb-0">
                        <i class="fas fa-check-circle"></i> ¡Excelente! No hay conductores pendientes de verificación.
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($pendientes as $conductor): ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="card-title mb-1"><?= htmlspecialchars($conductor['nombre']) ?></h5>
                                                <small class="text-muted"><?= htmlspecialchars($conductor['email']) ?></small>
                                            </div>
                                            <span class="badge bg-warning">Pendiente</span>
                                        </div>

                                        <div class="mb-3">
                                            <p class="mb-1">
                                                <i class="fas fa-phone"></i> 
                                                <?= htmlspecialchars($conductor['telefono'] ?? 'No registrado') ?>
                                            </p>
                                            <p class="mb-1">
                                                <i class="fas fa-calendar"></i> 
                                                Registro: <?= formatearFecha($conductor['fecha_registro'], 'corto') ?>
                                            </p>
                                            <p class="mb-1">
                                                <i class="fas fa-car"></i> 
                                                Vehículos: <span class="badge bg-info"><?= $conductor['vehiculos_registrados'] ?></span>
                                            </p>
                                            <p class="mb-0">
                                                <i class="fas fa-route"></i> 
                                                Viajes: <span class="badge bg-secondary"><?= $conductor['total_viajes'] ?></span>
                                            </p>
                                        </div>

                                        <div class="alert alert-warning small mb-3">
                                            <i class="fas fa-exclamation-triangle"></i>
                                            <strong>Documentos a revisar:</strong><br>
                                            • Licencia de conducir<br>
                                            • Documento de identidad<br>
                                            • SOAT del vehículo<br>
                                            • Tarjeta de propiedad
                                        </div>

                                        <form method="POST" onsubmit="return confirm('¿Verificar a este conductor?')">
                                            <input type="hidden" name="conductor_id" value="<?= $conductor['id'] ?>">
                                            <button type="submit" name="verificar_conductor" class="btn btn-success w-100">
                                                <i class="fas fa-check"></i> Verificar Conductor
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Conductores Verificados Recientemente -->
        <div class="card shadow-sm">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">
                    <i class="fas fa-check-double"></i> Conductores Verificados Recientemente
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($verificados)): ?>
                    <p class="text-muted mb-0">No hay conductores verificados aún.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Conductor</th>
                                    <th>Contacto</th>
                                    <th>Vehículos</th>
                                    <th>Viajes</th>
                                    <th>Calificación</th>
                                    <th>Fecha Registro</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($verificados as $conductor): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($conductor['nombre']) ?></strong>
                                            <i class="fas fa-check-circle text-success" title="Verificado"></i>
                                        </td>
                                        <td>
                                            <small>
                                                <?= htmlspecialchars($conductor['email']) ?><br>
                                                <?= htmlspecialchars($conductor['telefono'] ?? 'N/A') ?>
                                            </small>
                                        </td>
                                        <td><span class="badge bg-info"><?= $conductor['vehiculos_registrados'] ?></span></td>
                                        <td><span class="badge bg-primary"><?= $conductor['total_viajes'] ?></span></td>
                                        <td>
                                            <?php if ($conductor['calificacion_promedio']): ?>
                                                <span class="text-warning">
                                                    <?= number_format($conductor['calificacion_promedio'], 1) ?>
                                                    <i class="fas fa-star"></i>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><small><?= formatearFecha($conductor['fecha_registro'], 'corto') ?></small></td>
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
</body>
</html>