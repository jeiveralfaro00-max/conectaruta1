<?php
/**
 * Penalizaciones - Administrador
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();

// Crear tabla de penalizaciones si no existe
$bd->obtenerConexion()->exec("CREATE TABLE IF NOT EXISTS penalizaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    tipo ENUM('cancelacion', 'no_show', 'conducta', 'otro') NOT NULL,
    motivo TEXT NOT NULL,
    puntos INT DEFAULT 1,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_expiracion DATE,
    estado ENUM('activa', 'expirada', 'perdonada') DEFAULT 'activa',
    admin_id INT NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Procesar nueva penalización
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_penalizacion'])) {
    $usuarioId = (int)$_POST['usuario_id'];
    $tipo = limpiar($_POST['tipo']);
    $motivo = limpiar($_POST['motivo']);
    $puntos = (int)$_POST['puntos'];
    $dias = (int)$_POST['dias_expiracion'];
    
    $fechaExpiracion = date('Y-m-d', strtotime("+$dias days"));
    
    $sql = "INSERT INTO penalizaciones (usuario_id, tipo, motivo, puntos, fecha_expiracion, admin_id) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $bd->ejecutar($sql, [$usuarioId, $tipo, $motivo, $puntos, $fechaExpiracion, obtenerUsuarioActual()['id']]);
    
    $_SESSION['mensaje_exito'] = 'Penalización aplicada correctamente';
    registrarLog("Admin: Penalización aplicada a usuario #$usuarioId - $motivo", 'warning');
    redirigir('/admin/penalizaciones.php');
}

// Obtener penalizaciones
$sql = "SELECT p.*, u.nombre as usuario_nombre, u.email as usuario_email, u.tipo_usuario,
        a.nombre as admin_nombre
        FROM penalizaciones p
        INNER JOIN usuarios u ON p.usuario_id = u.id
        INNER JOIN usuarios a ON p.admin_id = a.id
        ORDER BY p.fecha_creacion DESC";

$penalizaciones = $bd->obtenerTodos($sql);

// Obtener usuarios para el selector
$sqlUsuarios = "SELECT id, nombre, email, tipo_usuario FROM usuarios WHERE estado = 'activo' ORDER BY nombre";
$usuarios = $bd->obtenerTodos($sqlUsuarios);

$titulo = 'Gestión de Penalizaciones';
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
  <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container-fluid mt-4 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-exclamation-triangle"></i> <?= $titulo ?></h2>
            <div>
                <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#modalAgregar">
                    <i class="fas fa-plus"></i> Nueva Penalización
                </button>
                <a href="panel.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>

        <?php if (isset($_SESSION['mensaje_exito'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?= $_SESSION['mensaje_exito'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['mensaje_exito']); ?>
        <?php endif; ?>

        <!-- Información -->
        <div class="alert alert-warning">
            <i class="fas fa-info-circle"></i>
            <strong>Sistema de Penalizaciones:</strong> Permite aplicar sanciones temporales a usuarios por mal comportamiento.
            Las penalizaciones se aplican por puntos y pueden expirar automáticamente.
        </div>

        <!-- Tabla -->
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">
                    <i class="fas fa-list"></i> Penalizaciones Registradas
                    <span class="badge bg-light text-dark"><?= count($penalizaciones) ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($penalizaciones)): ?>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle"></i> No hay penalizaciones registradas.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Usuario</th>
                                    <th>Tipo</th>
                                    <th>Motivo</th>
                                    <th>Puntos</th>
                                    <th>Fecha</th>
                                    <th>Expira</th>
                                    <th>Estado</th>
                                    <th>Admin</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($penalizaciones as $pen): ?>
                                    <tr>
                                        <td><?= $pen['id'] ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($pen['usuario_nombre']) ?></strong>
                                            <br><small class="text-muted"><?= htmlspecialchars($pen['usuario_email']) ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-warning">
                                                <?= ucfirst($pen['tipo']) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($pen['motivo']) ?></td>
                                        <td><span class="badge bg-danger"><?= $pen['puntos'] ?></span></td>
                                        <td><small><?= formatearFecha($pen['fecha_creacion'], 'corto') ?></small></td>
                                        <td><small><?= formatearFecha($pen['fecha_expiracion'], 'corto') ?></small></td>
                                        <td>
                                            <span class="badge bg-<?= 
                                                $pen['estado'] === 'activa' ? 'danger' :
                                                ($pen['estado'] === 'perdonada' ? 'success' : 'secondary')
                                            ?>">
                                                <?= ucfirst($pen['estado']) ?>
                                            </span>
                                        </td>
                                        <td><small><?= htmlspecialchars($pen['admin_nombre']) ?></small></td>
                                        <td>
                                            <?php if ($pen['estado'] === 'activa'): ?>
                                                <button class="btn btn-sm btn-success" onclick="perdonarPenalizacion(<?= $pen['id'] ?>)">
                                                    <i class="fas fa-heart"></i> Perdonar
                                                </button>
                                            <?php endif; ?>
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

    <!-- Modal Agregar -->
    <div class="modal fade" id="modalAgregar" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Nueva Penalización</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Usuario *</label>
                            <select name="usuario_id" class="form-select" required>
                                <option value="">Seleccionar...</option>
                                <?php foreach ($usuarios as $usr): ?>
                                    <option value="<?= $usr['id'] ?>">
                                        <?= htmlspecialchars($usr['nombre']) ?> - <?= htmlspecialchars($usr['email']) ?>
                                        (<?= ucfirst($usr['tipo_usuario']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tipo *</label>
                            <select name="tipo" class="form-select" required>
                                <option value="cancelacion">Cancelación de viaje</option>
                                <option value="no_show">No presentarse</option>
                                <option value="conducta">Mala conducta</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Motivo *</label>
                            <textarea name="motivo" class="form-control" rows="3" required 
                                      placeholder="Descripción detallada del motivo"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Puntos de penalización *</label>
                            <input type="number" name="puntos" class="form-control" value="1" min="1" max="10" required>
                            <small class="text-muted">1 = Leve, 5 = Grave, 10 = Muy grave</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Días hasta expiración *</label>
                            <input type="number" name="dias_expiracion" class="form-control" value="30" min="1" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="agregar_penalizacion" class="btn btn-danger">
                            <i class="fas fa-exclamation-triangle"></i> Aplicar Penalización
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php include __DIR__ . '/../includes/pie.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function perdonarPenalizacion(penId) {
            if (!confirm('¿Perdonar esta penalización?')) return;
            
            fetch('../04_api/admin/perdonar-penalizacion.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({penalizacion_id: penId})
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