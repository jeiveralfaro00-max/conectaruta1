<?php
/**
 * Historial de Viajes
 * Panel Pasajero - Adaptado a tu BD
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// ✅ SQL ADAPTADO A TU BASE DE DATOS
$sql = "SELECT r.*, 
        v.origen, v.destino, v.fecha_viaje, v.hora_salida,
        v.precio_por_asiento as precio,
        u.nombre as conductor_nombre,
        u.foto_perfil as conductor_foto,
        u.telefono as conductor_telefono,
        ve.marca, ve.modelo, ve.placa,
        val.calificacion, val.comentario
        FROM reservas r
        INNER JOIN viajes v ON r.viaje_id = v.id
        INNER JOIN usuarios u ON v.conductor_id = u.id
        LEFT JOIN vehiculos ve ON v.vehiculo_id = ve.id
        LEFT JOIN valoraciones val ON val.viaje_id = v.id AND val.pasajero_id = r.pasajero_id
        WHERE r.pasajero_id = ? 
        AND r.estado IN ('completada', 'cancelada')
        ORDER BY v.fecha_viaje DESC, v.hora_salida DESC";

$historial = $bd->obtenerTodos($sql, [$usuario['id']]);

$titulo = 'Historial de Viajes';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?> - <?= NOMBRE_APP ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Sistema de Temas Dark Moderno -->
    <link rel="stylesheet" href="<?= URL_APP ?>/08_publico/css/pasajero-dark-theme.css">
    <script src="<?= URL_APP ?>/08_publico/js/theme-manager.js"></script>

    <style>
        body { background: #f5f7fa; }
        .historial-item {
            border-left: 4px solid #6c757d;
            transition: all 0.3s;
        }
        .historial-item.completada {
            border-left-color: #28a745;
        }
        .historial-item.cancelada {
            border-left-color: #dc3545;
        }
        .historial-item:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .stars {
            color: #ffc107;
        }
        .rating-form {
            display: none;
        }
        .conductor-foto {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #667eea;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container mt-4 mb-5">
        <h2><i class="fas fa-history"></i> <?= $titulo ?></h2>
        <p class="text-muted">Revisa tus viajes anteriores</p>

        <?php if (empty($historial)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No tienes viajes en tu historial aún.
            </div>
        <?php else: ?>
            <!-- Estadísticas -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card text-center border-success">
                        <div class="card-body">
                            <h3 class="text-success">
                                <?= count(array_filter($historial, fn($h) => $h['estado'] === 'completada')) ?>
                            </h3>
                            <p class="text-muted mb-0">Viajes completados</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center border-danger">
                        <div class="card-body">
                            <h3 class="text-danger">
                                <?= count(array_filter($historial, fn($h) => $h['estado'] === 'cancelada')) ?>
                            </h3>
                            <p class="text-muted mb-0">Viajes cancelados</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center border-primary">
                        <div class="card-body">
                            <h3 class="text-primary">
                                <?php 
                                $total = array_sum(array_map(fn($h) => $h['precio_total'], 
                                    array_filter($historial, fn($h) => $h['estado'] === 'completada')));
                                echo formatearPrecio($total);
                                ?>
                            </h3>
                            <p class="text-muted mb-0">Total gastado</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lista de viajes -->
            <?php foreach ($historial as $item): 
                $fotoConductor = !empty($item['conductor_foto']) 
                    ? URL_SUBIDAS . htmlspecialchars($item['conductor_foto'])
                    : URL_APP . '/08_publico/img/avatar-default.png';
            ?>
                <div class="card historial-item <?= $item['estado'] ?> mb-3">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <!-- Estado -->
                                <?php if ($item['estado'] === 'completada'): ?>
                                    <span class="badge bg-success mb-2">
                                        <i class="fas fa-check"></i> Completado
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger mb-2">
                                        <i class="fas fa-times"></i> Cancelado
                                    </span>
                                <?php endif; ?>

                                <!-- Ruta -->
                                <h5>
                                    <i class="fas fa-map-marker-alt text-success"></i> 
                                    <?= htmlspecialchars($item['origen']) ?>
                                    <i class="fas fa-arrow-right mx-2 text-muted"></i>
                                    <i class="fas fa-map-marker-alt text-danger"></i> 
                                    <?= htmlspecialchars($item['destino']) ?>
                                </h5>

                                <!-- Fecha y hora -->
                                <p class="text-muted mb-2">
                                    <i class="fas fa-calendar"></i> <?= formatearFecha($item['fecha_viaje'], 'corto') ?>
                                    <i class="fas fa-clock ms-2"></i> <?= date('g:i A', strtotime($item['hora_salida'])) ?>
                                </p>

                                <!-- Conductor -->
                                <div class="d-flex align-items-center mb-2">
                                    <img src="<?= $fotoConductor ?>" alt="Conductor" class="conductor-foto me-2">
                                    <div>
                                        <strong><?= htmlspecialchars($item['conductor_nombre']) ?></strong><br>
                                        <small class="text-muted">
                                            <i class="fas fa-phone"></i> <?= htmlspecialchars($item['conductor_telefono']) ?>
                                        </small>
                                    </div>
                                </div>

                                <!-- Vehículo -->
                                <?php if ($item['marca']): ?>
                                    <p class="mb-2 small">
                                        <i class="fas fa-car"></i> 
                                        <?= htmlspecialchars($item['marca'] . ' ' . $item['modelo']) ?>
                                        (<?= htmlspecialchars($item['placa']) ?>)
                                    </p>
                                <?php endif; ?>

                                <!-- Asientos -->
                                <p class="mb-0">
                                    <i class="fas fa-users"></i> 
                                    <?= $item['cantidad_asientos'] ?> asiento(s)
                                </p>
                            </div>

                            <div class="col-md-4 text-end">
                                <!-- Precio -->
                                <div class="mb-3">
                                    <h4 class="text-success mb-0"><?= formatearPrecio($item['precio_total']) ?></h4>
                                    <small class="text-muted">Total pagado</small>
                                </div>

                                <!-- Valoración -->
                                <?php if ($item['estado'] === 'completada'): ?>
                                    <?php if ($item['calificacion']): ?>
                                        <!-- Ya valorado -->
                                        <div class="alert alert-success p-2">
                                            <div class="stars">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <?= $i <= $item['calificacion'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>' ?>
                                                <?php endfor; ?>
                                            </div>
                                            <small class="d-block mt-1">Tu valoración</small>
                                        </div>
                                    <?php else: ?>
                                        <!-- Botón para valorar -->
                                        <button class="btn btn-outline-primary btn-sm w-100" 
                                                onclick="mostrarFormularioValoracion(<?= $item['id'] ?>)">
                                            <i class="fas fa-star"></i> Valorar viaje
                                        </button>

                                        <!-- Formulario de valoración -->
                                        <div id="rating-form-<?= $item['id'] ?>" class="rating-form mt-3">
                                            <form onsubmit="enviarValoracion(event, <?= $item['id'] ?>, <?= $item['viaje_id'] ?>, <?= $item['conductor_nombre'] ?>)">
                                                <div class="mb-2">
                                                    <label class="form-label small">Calificación</label>
                                                    <div class="stars-input" id="stars-<?= $item['id'] ?>">
                                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                                            <i class="far fa-star" style="cursor:pointer; font-size: 24px;" data-rating="<?= $i ?>" 
                                                               onclick="seleccionarEstrellas(<?= $item['id'] ?>, <?= $i ?>)"></i>
                                                        <?php endfor; ?>
                                                    </div>
                                                    <input type="hidden" id="calificacion-<?= $item['id'] ?>" name="calificacion" required>
                                                </div>
                                                <div class="mb-2">
                                                    <textarea name="comentario" class="form-control form-control-sm" 
                                                              rows="2" placeholder="Comentario (opcional)"></textarea>
                                                </div>
                                                <button type="submit" class="btn btn-primary btn-sm w-100">Enviar</button>
                                                <button type="button" class="btn btn-secondary btn-sm w-100 mt-1" 
                                                        onclick="ocultarFormularioValoracion(<?= $item['id'] ?>)">Cancelar</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <!-- Código de reserva -->
                                <small class="text-muted d-block mt-2">
                                    Código: <strong><?= $item['codigo_reserva'] ?></strong>
                                </small>
                            </div>
                        </div>

                        <!-- Comentario de valoración -->
                        <?php if (!empty($item['comentario'])): ?>
                            <div class="alert alert-light mt-3 mb-0">
                                <small><strong>Tu comentario:</strong> <?= nl2br(htmlspecialchars($item['comentario'])) ?></small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php include __DIR__ . '/../includes/pie.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function mostrarFormularioValoracion(reservaId) {
            document.getElementById('rating-form-' + reservaId).style.display = 'block';
        }

        function ocultarFormularioValoracion(reservaId) {
            document.getElementById('rating-form-' + reservaId).style.display = 'none';
        }

        function seleccionarEstrellas(reservaId, rating) {
            const container = document.getElementById('stars-' + reservaId);
            const stars = container.querySelectorAll('i');
            
            stars.forEach((star, index) => {
                if (index < rating) {
                    star.classList.remove('far');
                    star.classList.add('fas');
                } else {
                    star.classList.remove('fas');
                    star.classList.add('far');
                }
            });

            document.getElementById('calificacion-' + reservaId).value = rating;
        }

        function enviarValoracion(event, reservaId, viajeId, conductorId) {
            event.preventDefault();
            
            const form = event.target;
            const formData = new FormData(form);
            formData.append('viaje_id', viajeId);
            formData.append('conductor_id', conductorId);

            fetch('<?= URL_APP ?>/04_api/valoraciones/crear.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.exito) {
                    alert('¡Valoración enviada exitosamente!');
                    location.reload();
                } else {
                    alert(data.mensaje || 'Error al enviar valoración');
                }
            })
            .catch(error => {
                alert('Error de conexión');
            });
        }
    </script>
</body>
</html>