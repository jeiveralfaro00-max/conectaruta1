<?php
/**
 * Calificaciones y Valoraciones
 * Conductor
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar que esté logueado y sea conductor
if (!estaLogueado() || !esConductor()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// Obtener estadísticas de calificaciones
$sqlEstadisticas = "SELECT 
    AVG(calificacion) as promedio,
    COUNT(*) as total,
    SUM(CASE WHEN calificacion = 5 THEN 1 ELSE 0 END) as cinco_estrellas,
    SUM(CASE WHEN calificacion = 4 THEN 1 ELSE 0 END) as cuatro_estrellas,
    SUM(CASE WHEN calificacion = 3 THEN 1 ELSE 0 END) as tres_estrellas,
    SUM(CASE WHEN calificacion = 2 THEN 1 ELSE 0 END) as dos_estrellas,
    SUM(CASE WHEN calificacion = 1 THEN 1 ELSE 0 END) as una_estrella
    FROM valoraciones 
    WHERE conductor_id = ?";

$estadisticas = $bd->obtenerUno($sqlEstadisticas, [$usuario['id']]);

// Obtener todas las valoraciones
$sqlValoraciones = "SELECT val.*, 
    v.origen, v.destino, v.fecha_viaje,
    u.nombre as pasajero_nombre, u.foto as pasajero_foto
    FROM valoraciones val
    INNER JOIN viajes v ON val.viaje_id = v.id
    INNER JOIN usuarios u ON val.pasajero_id = u.id
    WHERE val.conductor_id = ?
    ORDER BY val.fecha_valoracion DESC";

$valoraciones = $bd->obtenerTodos($sqlValoraciones, [$usuario['id']]);

$titulo = 'Mis Calificaciones';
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
        /* Variables de colores profesionales para conductor */
        :root {
            --conductor-primary: #1e3a8a;
            --conductor-primary-dark: #1e40af;
            --conductor-secondary: #3b82f6;
            --conductor-accent: #60a5fa;
            --conductor-success: #10b981;
            --conductor-warning: #f59e0b;
            --conductor-danger: #ef4444;
            --conductor-light: #f8fafc;
            --conductor-dark: #1e293b;
            --conductor-gray: #64748b;
            --gradient-conductor: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 50%, #60a5fa 100%);
            --shadow-conductor: 0 4px 20px rgba(30, 58, 138, 0.15);
            --border-conductor: rgba(30, 58, 138, 0.2);
        }

        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .page-header {
            background: var(--gradient-conductor);
            border-radius: 20px;
            padding: 2.5rem;
            color: white;
            box-shadow: var(--shadow-conductor);
            position: relative;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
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
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .page-header p {
            opacity: 0.9;
            margin: 0.5rem 0 0;
            position: relative;
            z-index: 1;
            font-size: 1.1rem;
        }

        .card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-conductor);
            transition: all 0.3s ease;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .card:hover {
            box-shadow: 0 8px 25px rgba(30, 58, 138, 0.15);
            transform: translateY(-4px);
        }

        .card-header {
            background: var(--gradient-conductor) !important;
            border: none;
            padding: 1.5rem;
            font-weight: 700;
            font-size: 1.2rem;
            border-radius: 20px 20px 0 0 !important;
            position: relative;
        }

        .card-header.bg-primary {
            background: var(--gradient-conductor) !important;
        }

        .card-body {
            padding: 2rem;
        }

        .alert {
            border: none;
            border-radius: 16px;
            padding: 1.5rem 2rem;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .alert-info {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(59, 130, 246, 0.05) 100%);
            color: var(--conductor-secondary);
            border-left: 4px solid var(--conductor-secondary);
        }

        .alert-light {
            background: rgba(255, 255, 255, 0.9);
            color: var(--conductor-dark);
            border-left: 4px solid var(--conductor-primary);
        }

        .mb-3 {
            margin-bottom: 1.5rem;
        }

        .mb-4 {
            margin-bottom: 2rem;
        }

        .mb-0 {
            margin-bottom: 0;
        }

        .text-muted {
            color: var(--conductor-gray) !important;
            font-weight: 500;
        }

        .text-center {
            text-align: center;
        }

        .text-end {
            text-align: right;
        }

        .stars {
            color: var(--conductor-warning);
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
        }

        .rating-bar {
            height: 8px;
            background: var(--conductor-light);
            border-radius: 6px;
            overflow: hidden;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .rating-bar-fill {
            height: 100%;
            background: var(--conductor-warning);
            transition: width 0.6s ease;
        }

        .card-body {
            padding: 2rem;
        }

        .card-title {
            color: var(--conductor-dark);
            font-weight: 700;
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        .display-1 {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--conductor-primary);
            margin-bottom: 0.5rem;
        }

        .fs-3 {
            font-size: 1.2rem;
        }

        .row {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .col-md-8 {
            flex: 1;
        }

        .col-md-4 {
            flex: 1;
        }

        .col-2 {
            flex: 0.5;
        }

        .d-flex {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .align-items-center {
            align-items: center;
        }

        .me-3 {
            margin-right: 1rem;
        }

        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-conductor);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }

        .card:hover {
            transform: translateY(-6px);
            box-shadow: 0 8px 25px rgba(30, 58, 138, 0.2);
        }

        .card-body {
            padding: 1.5rem;
        }

        .card-header {
            background: var(--gradient-conductor) !important;
            border: none;
            padding: 1.2rem;
            font-weight: 700;
            font-size: 1.1rem;
            border-radius: 16px 16px 0 0 !important;
            position: relative;
        }

        .me-3 {
            margin-right: 1rem;
        }

        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--conductor-primary);
            box-shadow: 0 4px 15px rgba(30, 58, 138, 0.2);
            transition: all 0.3s ease;
        }

        .user-avatar:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(30, 58, 138, 0.3);
        }

        .alert-light {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.05) 0%, rgba(255, 255, 255, 0.02) 100%);
            color: var(--conductor-dark);
            border-left: 4px solid var(--conductor-primary);
            padding: 1rem;
            border-radius: 12px;
        }

        .mb-2 {
            margin-bottom: 1rem;
        }

        .mb-1 {
            margin-bottom: 0.5rem;
        }

        /* Animaciones */
        @keyframes slideInUp {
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
            animation: slideInUp 0.6s ease-out;
        }

        .card:nth-child(1) { animation-delay: 0.1s; }
        .card:nth-child(2) { animation-delay: 0.2s; }
        .card:nth-child(3) { animation-delay: 0.3s; }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; transform: scale(1.05); }
        }

        .rating-bar-fill {
            animation: pulse 2s ease-in-out infinite;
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

            .page-header p {
                font-size: 1rem;
            }

            .card {
                margin-bottom: 1.5rem;
            }

            .card-body {
                padding: 1.5rem;
            }

            .user-avatar {
                width: 50px;
                height: 50px;
            }

            .stars {
                font-size: 1rem;
            }

            .rating-bar {
                height: 6px;
            }

            .mb-3 {
                margin-bottom: 1rem;
            }

            .mb-4 {
                margin-bottom: 1.5rem;
            }

            .row {
                gap: 0.5rem;
            }

            .col-md-8,
            .col-md-4 {
                flex: 1;
            }
        }
    </style>
</head>
<body>
   <?php include __DIR__ . '/../includes/navbar-conductor.php'; ?>


    <div class="container mt-4 mb-5">
        <h2><i class="fas fa-star"></i> <?= $titulo ?></h2>
        <p class="text-muted">Revisa las valoraciones de tus pasajeros</p>

        <?php if ($estadisticas['total'] == 0): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Aún no has recibido valoraciones. 
                Completa más viajes para recibir comentarios de tus pasajeros.
            </div>
        <?php else: ?>
            <div class="row mb-4">
                <!-- Resumen de calificación -->
                <div class="col-lg-4">
                    <div class="card shadow-sm">
                        <div class="card-body text-center">
                            <h1 class="display-1 mb-0"><?= number_format($estadisticas['promedio'], 1) ?></h1>
                            <div class="stars fs-3 mb-2">
                                <?php 
                                $promedio = round($estadisticas['promedio']);
                                for ($i = 1; $i <= 5; $i++): 
                                    echo $i <= $promedio ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                endfor;
                                ?>
                            </div>
                            <p class="text-muted mb-0"><?= $estadisticas['total'] ?> valoraciones</p>
                        </div>
                    </div>
                </div>

                <!-- Distribución de estrellas -->
                <div class="col-lg-8">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title mb-4">Distribución de Calificaciones</h5>
                            
                            <?php 
                            $distribuciones = [
                                5 => $estadisticas['cinco_estrellas'],
                                4 => $estadisticas['cuatro_estrellas'],
                                3 => $estadisticas['tres_estrellas'],
                                2 => $estadisticas['dos_estrellas'],
                                1 => $estadisticas['una_estrella']
                            ];
                            
                            foreach ($distribuciones as $estrellas => $cantidad):
                                $porcentaje = ($cantidad / $estadisticas['total']) * 100;
                            ?>
                                <div class="row align-items-center mb-2">
                                    <div class="col-2 text-end">
                                        <span><?= $estrellas ?> <i class="fas fa-star text-warning small"></i></span>
                                    </div>
                                    <div class="col-8">
                                        <div class="rating-bar">
                                            <div class="rating-bar-fill" style="width: <?= $porcentaje ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="col-2">
                                        <small class="text-muted"><?= $cantidad ?> (<?= round($porcentaje) ?>%)</small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lista de valoraciones -->
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-comments"></i> Todas las Valoraciones</h5>
                </div>
                <div class="card-body">
                    <?php foreach ($valoraciones as $val): ?>
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="d-flex align-items-center mb-3">
                                            <img src="<?= URL_APP ?>/08_publico/img/avatar-default.png" 
                                                 alt="Pasajero" 
                                                 style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;"
                                                 class="me-3">
                                            <div>
                                                <h6 class="mb-1"><?= htmlspecialchars($val['pasajero_nombre']) ?></h6>
                                                <div class="stars">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <?= $i <= $val['calificacion'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>' ?>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-2">
                                            <small class="text-muted">
                                                <i class="fas fa-route"></i> 
                                                <?= htmlspecialchars($val['origen']) ?> → <?= htmlspecialchars($val['destino']) ?>
                                            </small>
                                        </div>

                                        <?php if (!empty($val['comentario'])): ?>
                                            <div class="alert alert-light mb-0">
                                                <p class="mb-0"><em>"<?= nl2br(htmlspecialchars($val['comentario'])) ?>"</em></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="col-md-4 text-end">
                                        <small class="text-muted">
                                            <i class="fas fa-calendar"></i> <?= formatearFecha($val['fecha_viaje'], 'corto') ?>
                                        </small>
                                        <br>
                                        <small class="text-muted">
                                            Valorado <?= tiempoTranscurrido($val['fecha_valoracion']) ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php include __DIR__ . '/../includes/pie-conductor.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>