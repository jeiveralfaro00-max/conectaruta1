<?php
/**
 * Perfil Público del Conductor
 * Vista pública para que pasajeros vean el perfil del conductor
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$conductorId = $_GET['id'] ?? 0;

// Obtener información del conductor
$sql = "SELECT u.*, 
        (SELECT COUNT(*) FROM viajes WHERE conductor_id = u.id AND estado = 'completado') as viajes_completados,
        (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = u.id) as calificacion_promedio,
        (SELECT COUNT(*) FROM valoraciones WHERE conductor_id = u.id) as total_valoraciones
        FROM usuarios u
        WHERE u.id = ? AND u.tipo_usuario = 'conductor' AND u.estado = 'activo'";

$conductor = $bd->obtenerUno($sql, [$conductorId]);

if (!$conductor) {
    $_SESSION['error'] = 'Conductor no encontrado';
    header('Location: ' . $_SERVER['HTTP_REFERER'] ?? URL_APP);
    exit;
}

// Debugging para verificar el problema de redirección
error_log("=== PERFIL CONDUCTOR DEBUG ===");
error_log("ID del conductor: " . $conductorId);
error_log("ID del admin logueado: " . ($_SESSION['id_usuario'] ?? 'no definido'));
error_log("URL_APP: " . URL_APP);
error_log("HTTP_REFERER: " . ($_SERVER['HTTP_REFERER'] ?? 'no definido'));

// Obtener vehículos del conductor
$sqlVehiculos = "SELECT * FROM vehiculos WHERE conductor_id = ? AND estado = 'activo'";
$vehiculos = $bd->obtenerTodos($sqlVehiculos, [$conductorId]);

// Obtener valoraciones recientes
$sqlValoraciones = "SELECT val.*, v.origen, v.destino, v.fecha_viaje,
    u.nombre as pasajero_nombre
    FROM valoraciones val
    INNER JOIN viajes v ON val.viaje_id = v.id
    INNER JOIN usuarios u ON val.pasajero_id = u.id
    WHERE val.conductor_id = ?
    ORDER BY val.fecha_valoracion DESC
    LIMIT 10";
$valoraciones = $bd->obtenerTodos($sqlValoraciones, [$conductorId]);

// Estadísticas de valoraciones
$sqlEstadisticas = "SELECT 
    SUM(CASE WHEN calificacion = 5 THEN 1 ELSE 0 END) as cinco_estrellas,
    SUM(CASE WHEN calificacion = 4 THEN 1 ELSE 0 END) as cuatro_estrellas,
    SUM(CASE WHEN calificacion = 3 THEN 1 ELSE 0 END) as tres_estrellas,
    SUM(CASE WHEN calificacion = 2 THEN 1 ELSE 0 END) as dos_estrellas,
    SUM(CASE WHEN calificacion = 1 THEN 1 ELSE 0 END) as una_estrella
    FROM valoraciones 
    WHERE conductor_id = ?";
$estadisticas = $bd->obtenerUno($sqlEstadisticas, [$conductorId]);

$titulo = 'Perfil del Conductor';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($conductor['nombre']) ?> - <?= NOMBRE_APP ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .perfil-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 3rem 0;
            border-radius: 15px;
            margin-bottom: 2rem;
        }
        .avatar-grande {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 5px solid white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            object-fit: cover;
        }
        .avatar-placeholder {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 5px solid white;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            color: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .stars { color: #ffc107; }
        .stat-card {
            border-left: 4px solid #667eea;
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .rating-bar {
            height: 20px;
            background: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
        }
        .rating-bar-fill {
            height: 100%;
            background: #ffc107;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container mt-4 mb-5">
        <!-- Header del perfil -->
        <div class="perfil-header">
            <div class="container text-center">
                <?php if (!empty($conductor['foto_perfil'])): ?>
                    <img src="<?= URL_SUBIDAS . htmlspecialchars($conductor['foto_perfil']) ?>" 
                         alt="Foto" class="avatar-grande mb-3">
                <?php else: ?>
                    <div class="avatar-placeholder mx-auto mb-3">
                        <i class="fas fa-user"></i>
                    </div>
                <?php endif; ?>
                
                <h2 class="mb-2"><?= htmlspecialchars($conductor['nombre']) ?></h2>
                <span class="badge bg-warning text-dark fs-6">
                    <i class="fas fa-steering-wheel"></i> Conductor Verificado
                </span>
                
                <?php if ($conductor['calificacion_promedio']): ?>
                    <div class="mt-3">
                        <div class="stars fs-3">
                            <?php 
                            $rating = round($conductor['calificacion_promedio']);
                            for ($i = 1; $i <= 5; $i++): 
                                echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                            endfor;
                            ?>
                        </div>
                        <p class="mb-0">
                            <?= number_format($conductor['calificacion_promedio'], 1) ?> 
                            (<?= $conductor['total_valoraciones'] ?> valoraciones)
                        </p>
                    </div>
                <?php endif; ?>
                
                <p class="mt-2 mb-0">
                    <small>Miembro desde <?= formatearFecha($conductor['fecha_registro'], 'corto') ?></small>
                </p>
            </div>
        </div>

        <div class="row">
            <!-- Columna principal -->
            <div class="col-lg-8">
                <!-- Estadísticas -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <div class="card stat-card shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-primary"><?= $conductor['viajes_completados'] ?></h3>
                                <p class="text-muted mb-0">Viajes Completados</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card stat-card shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-success"><?= count($vehiculos) ?></h3>
                                <p class="text-muted mb-0">Vehículos Registrados</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Vehículos -->
                <?php if (!empty($vehiculos)): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-car"></i> Vehículos</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($vehiculos as $vehiculo): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6 class="card-title">
                                                <i class="fas fa-car"></i> 
                                                <?= htmlspecialchars($vehiculo['marca']) ?>
                                            </h6>
                                            <p class="mb-1">
                                                <strong>Modelo:</strong> <?= htmlspecialchars($vehiculo['modelo']) ?>
                                            </p>
                                            <p class="mb-1">
                                                <strong>Placa:</strong> 
                                                <span class="badge bg-dark"><?= htmlspecialchars($vehiculo['placa']) ?></span>
                                            </p>
                                            <p class="mb-1">
                                                <strong>Color:</strong> <?= htmlspecialchars($vehiculo['color']) ?>
                                            </p>
                                            <p class="mb-0">
                                                <strong>Año:</strong> <?= htmlspecialchars($vehiculo['año']) ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Valoraciones -->
                <?php if (!empty($valoraciones)): ?>
                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-comments"></i> Valoraciones Recientes</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($valoraciones as $val): ?>
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between mb-2">
                                        <div>
                                            <strong><?= htmlspecialchars($val['pasajero_nombre']) ?></strong>
                                            <div class="stars">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <?= $i <= $val['calificacion'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>' ?>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        <small class="text-muted">
                                            <?= tiempoTranscurrido($val['fecha_valoracion']) ?>
                                        </small>
                                    </div>
                                    <small class="text-muted">
                                        <i class="fas fa-route"></i> 
                                        <?= htmlspecialchars($val['origen']) ?> → <?= htmlspecialchars($val['destino']) ?>
                                    </small>
                                    <?php if (!empty($val['comentario'])): ?>
                                        <p class="mb-0 mt-2">
                                            <em>"<?= nl2br(htmlspecialchars($val['comentario'])) ?>"</em>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Columna lateral -->
            <div class="col-lg-4">
                <!-- Resumen de calificaciones -->
                <?php if ($conductor['total_valoraciones'] > 0): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-warning">
                        <h5 class="mb-0"><i class="fas fa-star"></i> Calificaciones</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <h1 class="display-4 mb-0">
                                <?= number_format($conductor['calificacion_promedio'], 1) ?>
                            </h1>
                            <div class="stars fs-4 mb-2">
                                <?php 
                                $rating = round($conductor['calificacion_promedio']);
                                for ($i = 1; $i <= 5; $i++): 
                                    echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                endfor;
                                ?>
                            </div>
                            <p class="text-muted mb-0"><?= $conductor['total_valoraciones'] ?> valoraciones</p>
                        </div>

                        <h6 class="mb-3">Distribución</h6>
                        <?php 
                        $distribuciones = [
                            5 => $estadisticas['cinco_estrellas'],
                            4 => $estadisticas['cuatro_estrellas'],
                            3 => $estadisticas['tres_estrellas'],
                            2 => $estadisticas['dos_estrellas'],
                            1 => $estadisticas['una_estrella']
                        ];
                        
                        foreach ($distribuciones as $estrellas => $cantidad):
                            $porcentaje = ($cantidad / $conductor['total_valoraciones']) * 100;
                        ?>
                            <div class="row align-items-center mb-2">
                                <div class="col-3 text-end">
                                    <small><?= $estrellas ?> <i class="fas fa-star text-warning"></i></small>
                                </div>
                                <div class="col-7">
                                    <div class="rating-bar">
                                        <div class="rating-bar-fill" style="width: <?= $porcentaje ?>%"></div>
                                    </div>
                                </div>
                                <div class="col-2">
                                    <small><?= $cantidad ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Información de contacto -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-info-circle"></i> Información</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($conductor['telefono'])): ?>
                            <p class="mb-2">
                                <i class="fas fa-phone"></i> 
                                <a href="tel:<?= htmlspecialchars($conductor['telefono']) ?>">
                                    <?= htmlspecialchars($conductor['telefono']) ?>
                                </a>
                            </p>
                            <a href="https://wa.me/57<?= htmlspecialchars($conductor['telefono']) ?>" 
                               class="btn btn-success w-100 mb-2" target="_blank">
                                <i class="fab fa-whatsapp"></i> Contactar por WhatsApp
                            </a>
                        <?php endif; ?>
                        
                        <p class="mb-2">
                            <i class="fas fa-calendar"></i> 
                            Miembro desde <?= formatearFecha($conductor['fecha_registro'], 'corto') ?>
                        </p>

                        <?php if ($conductor['verificado']): ?>
                            <p class="mb-0 text-success">
                                <i class="fas fa-check-circle"></i> Cuenta Verificada
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Botón volver -->
                <button onclick="history.back()" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-arrow-left"></i> Volver
                </button>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/pie.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>