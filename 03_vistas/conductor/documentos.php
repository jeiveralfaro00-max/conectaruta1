<?php
/**
 * Documentos y Vehículos - Conductor
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar que esté logueado y sea conductor
if (!estaLogueado() || !esConductor()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// Obtener vehículos del conductor
$sqlVehiculos = "SELECT * FROM vehiculos WHERE conductor_id = ? ORDER BY fecha_registro DESC";
$vehiculos = $bd->obtenerTodos($sqlVehiculos, [$usuario['id']]);

// Procesar formulario de agregar vehículo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_vehiculo'])) {
    $marca = limpiar($_POST['marca']);
    $modelo = limpiar($_POST['modelo']);
    $placa = strtoupper(limpiar($_POST['placa']));
    $color = limpiar($_POST['color']);
    $ano = (int)limpiar($_POST['ano']);
    
    $errores = [];
    
    if (empty($marca)) $errores[] = 'La marca es obligatoria';
    if (empty($modelo)) $errores[] = 'El modelo es obligatorio';
    if (empty($placa)) $errores[] = 'La placa es obligatoria';
    if (!preg_match('/^[A-Z]{3}\d{3}$/', $placa)) $errores[] = 'Formato de placa inválido (ej: ABC123)';
    if ($ano < 1990 || $ano > date('Y') + 1) $errores[] = 'Año inválido';
    
    // Verificar si la placa ya existe
    if (empty($errores)) {
        $sqlPlaca = "SELECT id FROM vehiculos WHERE placa = ? AND conductor_id != ?";
        $placaExiste = $bd->obtenerUno($sqlPlaca, [$placa, $usuario['id']]);
        if ($placaExiste) {
            $errores[] = 'Esta placa ya está registrada';
        }
    }
    
    if (empty($errores)) {
        $sql = "INSERT INTO vehiculos (conductor_id, marca, modelo, placa, color, ano, estado) 
                VALUES (?, ?, ?, ?, ?, ?, 'activo')";
        $resultado = $bd->ejecutar($sql, [$usuario['id'], $marca, $modelo, $placa, $color, $ano]);
        
        if ($resultado) {
            $_SESSION['mensaje_exito'] = 'Vehículo agregado exitosamente';
            registrarLog("Vehículo agregado - Conductor: {$usuario['id']} - Placa: $placa", 'info');
            redirigir('/conductor/documentos.php');
        } else {
            $errores[] = 'Error al agregar el vehículo';
        }
    }
}

$titulo = 'Documentos y Vehículos';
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
        .vehiculo-card {
            border-left: 4px solid #28a745;
            transition: transform 0.2s;
        }
        .vehiculo-card:hover {
            transform: translateY(-3px);
        }
        .vehiculo-card.inactivo {
            border-left-color: #dc3545;
            opacity: 0.7;
        }
    </style>
</head>
<body>
 <?php include __DIR__ . '/../includes/navbar-conductor.php'; ?>


    <div class="container mt-4 mb-5">
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><i class="fas fa-file-alt"></i> <?= $titulo ?></h2>
                    <p class="lead mb-0">Administra tus vehículos y documentos</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="<?= URL_APP ?>/conductor/mis-viajes" class="btn-primary-header">
                        <i class="fas fa-car"></i> Ver Viajes
                    </a>
                </div>
            </div>
        </div>

        <!-- Mensajes -->
        <?php if (isset($_SESSION['mensaje_exito'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?= $_SESSION['mensaje_exito'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['mensaje_exito']); ?>
        <?php endif; ?>

        <?php if (isset($errores) && !empty($errores)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle"></i> <strong>Errores:</strong>
                <ul class="mb-0 mt-2">
                    <?php foreach ($errores as $error): ?>
                        <li><?= $error ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Formulario agregar vehículo -->
            <div class="col-lg-4 mb-4">
                <div class="card shadow-sm sticky-top" style="top: 20px;">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-plus"></i> Agregar Vehículo</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Marca *</label>
                                <input type="text" name="marca" class="form-control" 
                                       value="<?= $_POST['marca'] ?? '' ?>" 
                                       placeholder="Ej: Chevrolet" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Modelo *</label>
                                <input type="text" name="modelo" class="form-control" 
                                       value="<?= $_POST['modelo'] ?? '' ?>"
                                       placeholder="Ej: Spark GT" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Placa *</label>
                                <input type="text" name="placa" class="form-control text-uppercase" 
                                       value="<?= $_POST['placa'] ?? '' ?>"
                                       placeholder="ABC123" 
                                       maxlength="6"
                                       pattern="[A-Za-z]{3}[0-9]{3}" required>
                                <small class="text-muted">Formato: ABC123</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Color *</label>
                                <select name="color" class="form-select" required>
                                    <option value="">Seleccionar...</option>
                                    <option value="Blanco">Blanco</option>
                                    <option value="Negro">Negro</option>
                                    <option value="Gris">Gris</option>
                                    <option value="Plata">Plata</option>
                                    <option value="Rojo">Rojo</option>
                                    <option value="Azul">Azul</option>
                                    <option value="Verde">Verde</option>
                                    <option value="Amarillo">Amarillo</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Año *</label>
                                <input type="number" name="ano" class="form-control" 
                                       value="<?= $_POST['ano'] ?? date('Y') ?>"
                                       min="1990" max="<?= date('Y') + 1 ?>" required>
                            </div>

                            <button type="submit" name="agregar_vehiculo" class="btn btn-primary w-100">
                                <i class="fas fa-save"></i> Agregar Vehículo
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Lista de vehículos -->
            <div class="col-lg-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-car"></i> Mis Vehículos 
                            <span class="badge bg-light text-dark"><?= count($vehiculos) ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($vehiculos)): ?>
                            <div class="alert alert-info mb-0">
                                <i class="fas fa-info-circle"></i> 
                                No tienes vehículos registrados. Agrega tu primer vehículo usando el formulario.
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($vehiculos as $vehiculo): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card vehiculo-card <?= $vehiculo['estado'] === 'inactivo' ? 'inactivo' : '' ?> h-100">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h5 class="card-title mb-0">
                                                        <i class="fas fa-car"></i> 
                                                        <?= htmlspecialchars($vehiculo['marca']) ?>
                                                    </h5>
                                                    <span class="badge bg-<?= $vehiculo['estado'] === 'activo' ? 'success' : 'danger' ?>">
                                                        <?= ucfirst($vehiculo['estado']) ?>
                                                    </span>
                                                </div>

                                                <p class="mb-2">
                                                    <strong>Modelo:</strong> <?= htmlspecialchars($vehiculo['modelo']) ?>
                                                </p>

                                                <p class="mb-2">
                                                    <strong>Placa:</strong> 
                                                    <span class="badge bg-dark"><?= htmlspecialchars($vehiculo['placa']) ?></span>
                                                </p>

                                                <p class="mb-2">
                                                    <strong>Color:</strong> <?= htmlspecialchars($vehiculo['color']) ?>
                                                </p>

                                                <p class="mb-3">
                                                    <strong>Año:</strong> <?= htmlspecialchars($vehiculo['ano']) ?>
                                                </p>

                                                <small class="text-muted d-block mb-3">
                                                    Registrado <?= tiempoTranscurrido($vehiculo['fecha_registro']) ?>
                                                </small>

                                                <div class="d-grid gap-2">
                                                    <?php if ($vehiculo['estado'] === 'activo'): ?>
                                                        <button class="btn btn-sm btn-outline-danger" 
                                                                onclick="cambiarEstadoVehiculo(<?= $vehiculo['id'] ?>, 'inactivo')">
                                                            <i class="fas fa-ban"></i> Desactivar
                                                        </button>
                                                    <?php else: ?>
                                                        <button class="btn btn-sm btn-outline-success" 
                                                                onclick="cambiarEstadoVehiculo(<?= $vehiculo['id'] ?>, 'activo')">
                                                            <i class="fas fa-check"></i> Activar
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Información importante -->
                <div class="card shadow-sm">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-info-circle"></i> Información Importante</h5>
                    </div>
                    <div class="card-body">
                        <h6>Documentos requeridos:</h6>
                        <ul>
                            <li>Licencia de conducción vigente</li>
                            <li>SOAT del vehículo</li>
                            <li>Tarjeta de propiedad del vehículo</li>
                            <li>Revisión tecnomecánica vigente</li>
                        </ul>

                        <div class="alert alert-warning mb-0">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Nota:</strong> Los vehículos inactivos no podrán ser asignados a nuevos viajes.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php include __DIR__ . '/../includes/pie-conductor.php'; ?>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function cambiarEstadoVehiculo(vehiculoId, nuevoEstado) {
            const accion = nuevoEstado === 'activo' ? 'activar' : 'desactivar';
            
            if (!confirm(`¿Estás seguro de ${accion} este vehículo?`)) {
                return;
            }

            fetch('../04_api/vehiculos/cambiar-estado.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    vehiculo_id: vehiculoId,
                    estado: nuevoEstado 
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.exito) {
                    location.reload();
                } else {
                    alert(data.mensaje || 'Error al cambiar el estado');
                }
            })
            .catch(error => alert('Error de conexión'));
        }
    </script>
</body>
</html>