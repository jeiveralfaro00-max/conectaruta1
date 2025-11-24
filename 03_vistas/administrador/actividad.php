<?php
/**
 * Mi Actividad - Administrador
 * Versión simplificada que no depende completamente de la base de datos
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

$usuarioActual = obtenerUsuarioActual();

// Datos de ejemplo para mostrar mientras no hay base de datos
$actividadAdmin = [];
$actividadSistema = [];
$estadisticas = [
    'total_acciones' => 0,
    'ultimas_24h' => 0,
    'ultima_semana' => 0,
    'ultimo_mes' => 0,
    'errores' => 0,
    'advertencias' => 0,
    'informacion' => 0
];
$accionesComunes = [];

// Intentar conectar a la base de datos solo si existe
try {
    $bd = BaseDatos::obtenerInstancia();

    // Obtener actividad reciente del administrador actual
    $sqlActividadAdmin = "SELECT * FROM logs
        WHERE usuario_id = ?
        OR (accion LIKE '%Admin:%' AND usuario_id IS NULL)
        ORDER BY fecha DESC
        LIMIT 50";

    $actividadAdmin = $bd->obtenerTodos($sqlActividadAdmin, [$usuarioActual['id']]);

    // Obtener actividad general del sistema
    $sqlActividadSistema = "SELECT l.*, u.nombre as nombre_usuario
        FROM logs l
        LEFT JOIN usuarios u ON l.usuario_id = u.id
        ORDER BY l.fecha DESC
        LIMIT 100";

    $actividadSistema = $bd->obtenerTodos($sqlActividadSistema);

    // Estadísticas de actividad - CORREGIDO: cambiar obtenerFila por obtenerUno
    $sqlStats = "SELECT
        COUNT(*) as total_acciones,
        COUNT(CASE WHEN fecha >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 END) as ultimas_24h,
        COUNT(CASE WHEN fecha >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as ultima_semana,
        COUNT(CASE WHEN fecha >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as ultimo_mes,
        COUNT(CASE WHEN tipo = 'error' THEN 1 END) as errores,
        COUNT(CASE WHEN tipo = 'warning' THEN 1 END) as advertencias,
        COUNT(CASE WHEN tipo = 'info' THEN 1 END) as informacion
        FROM logs";

    $estadisticas = $bd->obtenerUno($sqlStats);

    // Obtener acciones más comunes
    $sqlAccionesComunes = "SELECT accion, COUNT(*) as frecuencia
        FROM logs
        WHERE fecha >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY accion
        ORDER BY frecuencia DESC
        LIMIT 10";

    $accionesComunes = $bd->obtenerTodos($sqlAccionesComunes);

} catch (Exception $e) {
    // Si hay error en la base de datos, mostrar mensaje informativo
    $error_bd = "No se pudieron cargar los datos de actividad: " . $e->getMessage();
    registrarLog("Error en actividad: " . $e->getMessage(), 'error');

    // Agregar actividad de ejemplo para demostración
    $actividadAdmin = [
        [
            'accion' => 'Admin: Acceso al panel de administración',
            'detalles' => 'Inicio de sesión exitoso',
            'fecha' => date('Y-m-d H:i:s'),
            'tipo' => 'info'
        ]
    ];

    $actividadSistema = [
        [
            'accion' => 'Sistema: Verificación de usuarios',
            'detalles' => 'Proceso automático de verificación',
            'nombre_usuario' => 'Sistema',
            'fecha' => date('Y-m-d H:i:s'),
            'tipo' => 'info'
        ]
    ];
}

$titulo = 'Mi Actividad';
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
            <h2><i class="fas fa-history"></i> <?= $titulo ?></h2>
            <a href="panel.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>

        <?php if (isset($error_bd)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> <?= $error_bd ?>
                <br><small>Mostrando vista de demostración con datos de ejemplo.</small>
            </div>
        <?php endif; ?>

        <!-- Estadísticas de Actividad -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-chart-line fa-2x text-primary mb-2"></i>
                        <h4><?= $estadisticas['total_acciones'] ?? 0 ?></h4>
                        <p class="mb-0">Total Acciones</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-clock fa-2x text-info mb-2"></i>
                        <h4><?= $estadisticas['ultimas_24h'] ?? 0 ?></h4>
                        <p class="mb-0">Últimas 24h</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-exclamation-triangle fa-2x text-warning mb-2"></i>
                        <h4><?= $estadisticas['errores'] ?? 0 ?></h4>
                        <p class="mb-0">Errores</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-info-circle fa-2x text-success mb-2"></i>
                        <h4><?= $estadisticas['informacion'] ?? 0 ?></h4>
                        <p class="mb-0">Información</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mi Actividad Reciente -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-user-clock"></i> Mi Actividad Reciente
                    <span class="badge bg-light text-dark ms-2"><?= count($actividadAdmin) ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($actividadAdmin)): ?>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle"></i> No tienes actividad registrada recientemente.
                    </div>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($actividadAdmin as $actividad): ?>
                            <div class="timeline-item mb-3">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <?php
                                        $icono = 'fa-info-circle';
                                        $color = 'text-info';
                                        if (isset($actividad['tipo'])) {
                                            if ($actividad['tipo'] === 'error') {
                                                $icono = 'fa-exclamation-circle';
                                                $color = 'text-danger';
                                            } elseif ($actividad['tipo'] === 'warning') {
                                                $icono = 'fa-exclamation-triangle';
                                                $color = 'text-warning';
                                            } elseif ($actividad['tipo'] === 'success') {
                                                $icono = 'fa-check-circle';
                                                $color = 'text-success';
                                            }
                                        }
                                        ?>
                                        <i class="fas <?= $icono ?> <?= $color ?> fa-lg"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <p class="mb-1"><?= htmlspecialchars($actividad['accion'] ?? 'Sin descripción') ?></p>
                                                <?php if (!empty($actividad['detalles'])): ?>
                                                    <small class="text-muted"><?= htmlspecialchars($actividad['detalles']) ?></small>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted">
                                                <?php 
                                                if (function_exists('tiempoTranscurrido')) {
                                                    echo tiempoTranscurrido($actividad['fecha']);
                                                } else {
                                                    echo formatearFecha($actividad['fecha'], 'corto');
                                                }
                                                ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Actividad del Sistema -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-dark text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-globe"></i> Actividad del Sistema
                        <span class="badge bg-light text-dark ms-2"><?= count($actividadSistema) ?></span>
                    </h5>
                    <div>
                        <button class="btn btn-sm btn-light" onclick="actualizarActividad()">
                            <i class="fas fa-sync"></i> Actualizar
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($actividadSistema)): ?>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle"></i> No hay actividad reciente en el sistema.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Usuario</th>
                                    <th>Acción</th>
                                    <th>Detalles</th>
                                    <th>Tipo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($actividadSistema as $actividad): ?>
                                    <tr>
                                        <td>
                                            <small><?= formatearFecha($actividad['fecha'], 'corto') ?></small>
                                            <br><span class="text-muted"><?= date('H:i:s', strtotime($actividad['fecha'])) ?></span>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($actividad['nombre_usuario'] ?? 'Sistema') ?>
                                        </td>
                                        <td><?= htmlspecialchars($actividad['accion'] ?? 'Sin descripción') ?></td>
                                        <td>
                                            <?php if (!empty($actividad['detalles'])): ?>
                                                <small class="text-muted"><?= htmlspecialchars(substr($actividad['detalles'], 0, 100)) ?>...</small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?=
                                                (isset($actividad['tipo']) && $actividad['tipo'] === 'error') ? 'danger' :
                                                (isset($actividad['tipo']) && $actividad['tipo'] === 'warning' ? 'warning' :
                                                (isset($actividad['tipo']) && $actividad['tipo'] === 'success' ? 'success' : 'info'))
                                            ?>">
                                                <?= ucfirst($actividad['tipo'] ?? 'info') ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Acciones Más Comunes -->
        <div class="card shadow-sm">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">
                    <i class="fas fa-chart-bar"></i> Acciones Más Comunes (Últimos 30 días)
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($accionesComunes)): ?>
                    <p class="text-muted mb-0">No hay datos suficientes.</p>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($accionesComunes as $accion): ?>
                            <div class="col-md-6 mb-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-truncate"><?= htmlspecialchars($accion['accion'] ?? 'Sin descripción') ?></span>
                                    <span class="badge bg-primary"><?= $accion['frecuencia'] ?? 0 ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php include __DIR__ . '/../includes/pie-admin.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Actualizar actividad
        function actualizarActividad() {
            location.reload();
        }

        // Auto-refresh cada 30 segundos
        setInterval(() => {
            console.log('Actualizando actividad...');
            // Aquí podrías hacer una llamada AJAX para actualizar solo la tabla
        }, 30000);

        // Función para filtrar actividad por tipo
        function filtrarPorTipo(tipo) {
            const filas = document.querySelectorAll('tbody tr');
            filas.forEach(fila => {
                const badge = fila.querySelector('.badge');
                if (tipo === 'todos' || badge.textContent.toLowerCase() === tipo.toLowerCase()) {
                    fila.style.display = '';
                } else {
                    fila.style.display = 'none';
                }
            });
        }

        // Función para exportar actividad
        function exportarActividad() {
            const datos = [];
            document.querySelectorAll('tbody tr').forEach(fila => {
                const celdas = fila.querySelectorAll('td');
                datos.push({
                    fecha: celdas[0].textContent.trim(),
                    usuario: celdas[1].textContent.trim(),
                    accion: celdas[2].textContent.trim(),
                    detalles: celdas[3].textContent.trim(),
                    tipo: celdas[4].textContent.trim()
                });
            });

            console.log('Datos para exportar:', datos);
            alert('Función de exportación en desarrollo');
        }
    </script>

    <style>
        .timeline-item {
            border-left: 3px solid #e9ecef;
            padding-left: 0;
            position: relative;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -6px;
            top: 8px;
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #6c757d;
        }

        .timeline-item:hover {
            border-left-color: #007bff;
        }

        .timeline-item:hover::before {
            background: #007bff;
        }
    </style>
</body>
</html>