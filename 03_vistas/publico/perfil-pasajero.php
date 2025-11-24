<?php
/**
 * Perfil Público del Pasajero
 * Vista pública para que conductores vean el perfil del pasajero
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$pasajeroId = $_GET['id'] ?? 0;

// Obtener información del pasajero
$sql = "SELECT u.*, 
        (SELECT COUNT(*) FROM reservas WHERE pasajero_id = u.id AND estado = 'completada') as viajes_realizados,
        (SELECT COUNT(*) FROM reservas WHERE pasajero_id = u.id AND estado IN ('confirmada', 'pendiente')) as viajes_activos
        FROM usuarios u
        WHERE u.id = ? AND u.tipo_usuario = 'pasajero' AND u.estado = 'activo'";

$pasajero = $bd->obtenerUno($sql, [$pasajeroId]);

if (!$pasajero) {
    $_SESSION['error'] = 'Pasajero no encontrado';
    header('Location: ' . $_SERVER['HTTP_REFERER'] ?? URL_APP);
    exit;
}

$titulo = 'Perfil del Pasajero';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pasajero['nombre']) ?> - <?= NOMBRE_APP ?></title>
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
        .stat-card {
            border-left: 4px solid #667eea;
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container mt-4 mb-5">
        <!-- Header del perfil -->
        <div class="perfil-header">
            <div class="container text-center">
                <?php if (!empty($pasajero['foto_perfil'])): ?>
                    <img src="<?= URL_SUBIDAS . htmlspecialchars($pasajero['foto_perfil']) ?>" 
                         alt="Foto" class="avatar-grande mb-3">
                <?php else: ?>
                    <div class="avatar-placeholder mx-auto mb-3">
                        <i class="fas fa-user"></i>
                    </div>
                <?php endif; ?>
                
                <h2 class="mb-2"><?= htmlspecialchars($pasajero['nombre']) ?></h2>
                <span class="badge bg-info fs-6">
                    <i class="fas fa-user"></i> Pasajero
                </span>
                
                <p class="mt-2 mb-0">
                    <small>Miembro desde <?= formatearFecha($pasajero['fecha_registro'], 'corto') ?></small>
                </p>
            </div>
        </div>

        <div class="row">
            <!-- Columna principal -->
            <div class="col-lg-8 mx-auto">
                <!-- Estadísticas -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <div class="card stat-card shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-success"><?= $pasajero['viajes_realizados'] ?></h3>
                                <p class="text-muted mb-0">Viajes Realizados</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card stat-card shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-primary"><?= $pasajero['viajes_activos'] ?></h3>
                                <p class="text-muted mb-0">Viajes Activos</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Información de contacto -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-address-card"></i> Información de Contacto</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($pasajero['email'])): ?>
                            <p class="mb-3">
                                <i class="fas fa-envelope"></i> 
                                <a href="mailto:<?= htmlspecialchars($pasajero['email']) ?>">
                                    <?= htmlspecialchars($pasajero['email']) ?>
                                </a>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($pasajero['telefono'])): ?>
                            <p class="mb-3">
                                <i class="fas fa-phone"></i> 
                                <a href="tel:<?= htmlspecialchars($pasajero['telefono']) ?>">
                                    <?= htmlspecialchars($pasajero['telefono']) ?>
                                </a>
                            </p>
                            
                            <a href="https://wa.me/57<?= htmlspecialchars($pasajero['telefono']) ?>" 
                               class="btn btn-success w-100" target="_blank">
                                <i class="fab fa-whatsapp"></i> Contactar por WhatsApp
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Información adicional -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-info-circle"></i> Información Adicional</h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-2">
                            <i class="fas fa-calendar"></i> 
                            <strong>Miembro desde:</strong> <?= formatearFecha($pasajero['fecha_registro'], 'corto') ?>
                        </p>

                        <?php if ($pasajero['verificado']): ?>
                            <p class="mb-2 text-success">
                                <i class="fas fa-check-circle"></i> 
                                <strong>Cuenta Verificada</strong>
                            </p>
                        <?php endif; ?>

                        <p class="mb-0">
                            <i class="fas fa-shield-alt"></i> 
                            <strong>Estado:</strong> 
                            <span class="badge bg-success">Activo</span>
                        </p>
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