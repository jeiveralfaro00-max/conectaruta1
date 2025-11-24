<?php
/**
 * Logs del Sistema - Administrador
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

// Leer archivo de logs
$archivoLog = RUTA_RAIZ . '/09_registros/aplicacion.log';
$logs = [];

if (file_exists($archivoLog)) {
    $contenido = file_get_contents($archivoLog);
    $lineas = array_filter(explode(PHP_EOL, $contenido));
    
    // Últimas 100 líneas
    $lineas = array_reverse(array_slice($lineas, -100));
    
    foreach ($lineas as $linea) {
        // Parsear línea de log: [fecha] [tipo] [IP: ip] mensaje
        if (preg_match('/\[(.*?)\] \[(.*?)\] \[IP: (.*?)\] (.*)/', $linea, $matches)) {
            $logs[] = [
                'fecha' => $matches[1],
                'tipo' => $matches[2],
                'ip' => $matches[3],
                'mensaje' => $matches[4]
            ];
        }
    }
}

$titulo = 'Logs del Sistema';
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
    <style>
        .log-entry {
            font-family: 'Courier New', monospace;
            font-size: 0.85rem;
            padding: 0.5rem;
            border-left: 3px solid;
            margin-bottom: 0.5rem;
            background: #f8f9fa;
        }
        .log-entry.info { border-left-color: #0dcaf0; }
        .log-entry.error { border-left-color: #dc3545; background: #ffe5e5; }
        .log-entry.warning { border-left-color: #ffc107; }
        .log-entry.success { border-left-color: #198754; }
    </style>
</head>
<body>
   <?php include __DIR__ . '/../includes/navbar-admin.php'; ?>

    <div class="container-fluid mt-4 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-file-alt"></i> <?= $titulo ?></h2>
            <div>
                <button onclick="location.reload()" class="btn btn-primary me-2">
                    <i class="fas fa-sync"></i> Actualizar
                </button>
                <a href="panel.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>

        <!-- Información -->
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            Mostrando las últimas 100 entradas del log. 
            Archivo: <code><?= $archivoLog ?></code>
        </div>

        <!-- Filtros -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Filtrar por tipo</label>
                        <select id="filtroTipo" class="form-select" onchange="filtrarLogs()">
                            <option value="todos">Todos</option>
                            <option value="info">Info</option>
                            <option value="error">Error</option>
                            <option value="warning">Warning</option>
                            <option value="success">Success</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Buscar en mensaje</label>
                        <input type="text" id="busqueda" class="form-control" 
                               placeholder="Buscar..." oninput="filtrarLogs()">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button onclick="limpiarFiltros()" class="btn btn-secondary w-100">
                            <i class="fas fa-redo"></i> Limpiar Filtros
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Logs -->
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">
                    <i class="fas fa-list"></i> Entradas del Log
                    <span class="badge bg-light text-dark"><?= count($logs) ?></span>
                </h5>
            </div>
            <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                <?php if (empty($logs)): ?>
                    <div class="alert alert-warning mb-0">
                        <i class="fas fa-exclamation-triangle"></i> 
                        No hay entradas en el log o el archivo no existe.
                    </div>
                <?php else: ?>
                    <div id="contenedorLogs">
                        <?php foreach ($logs as $log): ?>
                            <div class="log-entry <?= $log['tipo'] ?>" 
                                 data-tipo="<?= $log['tipo'] ?>"
                                 data-mensaje="<?= htmlspecialchars($log['mensaje']) ?>">
                                <div class="row">
                                    <div class="col-md-2">
                                        <small class="text-muted"><?= $log['fecha'] ?></small>
                                    </div>
                                    <div class="col-md-1">
                                        <span class="badge bg-<?= $log['tipo'] === 'error' ? 'danger' : ($log['tipo'] === 'warning' ? 'warning' : ($log['tipo'] === 'success' ? 'success' : 'info')) ?>">
                                            <?= strtoupper($log['tipo']) ?>
                                        </span>
                                    </div>
                                    <div class="col-md-2">
                                        <small><i class="fas fa-network-wired"></i> <?= $log['ip'] ?></small>
                                    </div>
                                    <div class="col-md-7">
                                        <?= htmlspecialchars($log['mensaje']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Acciones -->
        <div class="card shadow-sm mt-4">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="fas fa-exclamation-triangle"></i> Zona de Peligro</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    <i class="fas fa-info-circle"></i>
                    Las siguientes acciones son permanentes y no se pueden deshacer.
                </p>
                <form method="POST" action="configuracion.php" onsubmit="return confirm('¿ESTÁS SEGURO? Se eliminarán TODOS los logs permanentemente.')">
                    <button type="submit" name="limpiar_logs" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Eliminar Todos los Logs
                    </button>
                </form>
            </div>
        </div>
    </div>

   <?php include __DIR__ . '/../includes/pie.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function filtrarLogs() {
            const tipo = document.getElementById('filtroTipo').value;
            const busqueda = document.getElementById('busqueda').value.toLowerCase();
            const logs = document.querySelectorAll('.log-entry');
            
            logs.forEach(log => {
                const logTipo = log.getAttribute('data-tipo');
                const logMensaje = log.getAttribute('data-mensaje').toLowerCase();
                
                let mostrarPorTipo = tipo === 'todos' || logTipo === tipo;
                let mostrarPorBusqueda = busqueda === '' || logMensaje.includes(busqueda);
                
                if (mostrarPorTipo && mostrarPorBusqueda) {
                    log.style.display = 'block';
                } else {
                    log.style.display = 'none';
                }
            });
        }

        function limpiarFiltros() {
            document.getElementById('filtroTipo').value = 'todos';
            document.getElementById('busqueda').value = '';
            filtrarLogs();
        }
    </script>
</body>
</html>