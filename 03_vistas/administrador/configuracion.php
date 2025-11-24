<?php
/**
 * Configuración del Sistema - Administrador
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();

// Procesar cambios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['limpiar_tokens'])) {
        $sql = "DELETE FROM tokens_recordar WHERE fecha_expiracion < NOW()";
        $resultado = $bd->ejecutar($sql);
        $_SESSION['mensaje_exito'] = 'Tokens expirados eliminados correctamente';
        registrarLog("Admin: Tokens expirados limpiados", 'info');
    }

    if (isset($_POST['limpiar_logs'])) {
        $archivo = RUTA_RAIZ . '/09_registros/aplicacion.log';
        if (file_exists($archivo)) {
            file_put_contents($archivo, '');
            $_SESSION['mensaje_exito'] = 'Logs del sistema limpiados';
            registrarLog("Admin: Logs del sistema limpiados", 'info');
        }
    }
}

// Información del sistema
$infoSistema = [
    'php_version' => PHP_VERSION,
    'mysql_version' => $bd->obtenerConexion()->getAttribute(PDO::ATTR_SERVER_VERSION),
    'total_usuarios' => $bd->obtenerUno("SELECT COUNT(*) as total FROM usuarios")['total'],
    'total_viajes' => $bd->obtenerUno("SELECT COUNT(*) as total FROM viajes")['total'],
    'total_reservas' => $bd->obtenerUno("SELECT COUNT(*) as total FROM reservas")['total'],
    'espacio_bd' => $bd->obtenerUno("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size
                                      FROM information_schema.tables
                                      WHERE table_schema = '" . BD_NOMBRE . "'")['size'] ?? 0
];

$titulo = 'Configuración del Sistema';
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
        /* Variables de colores para administrador */
        :root {
            --admin-primary: #000000;
            --admin-secondary: #1a1a1a;
            --admin-tertiary: #2d2d2d;
            --admin-quaternary: #404040;
            --admin-light: #f8f9fa;
            --admin-white: #ffffff;
            --admin-gray-light: #e9ecef;
            --admin-gray: #6c757d;
            --admin-gray-dark: #343a40;
            --admin-accent-blue: #007bff;
            --admin-accent-green: #28a745;
            --admin-accent-red: #dc3545;
            --admin-accent-yellow: #ffc107;
            --admin-accent-orange: #fd7e14;
            --admin-accent-purple: #6f42c1;
            --admin-gradient: linear-gradient(135deg, #000000 0%, #1a1a1a 50%, #2d2d2d 100%);
            --admin-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            --admin-border: rgba(0, 0, 0, 0.1);
        }

        body {
            background: var(--admin-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        /* Page header */
        .page-header {
            background: var(--admin-gradient);
            color: var(--admin-white);
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: var(--admin-shadow);
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.05) 0%, transparent 70%);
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
            background: rgba(255, 255, 255, 0.2);
            padding: 0.75rem;
            border-radius: 15px;
            font-size: 1.5rem;
        }

        /* Cards */
        .card {
            background: var(--admin-white);
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--admin-border);
            transition: all 0.3s ease;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .card-header {
            background: var(--admin-tertiary) !important;
            color: var(--admin-white);
            border: none;
            padding: 1.5rem;
            font-weight: 700;
            font-size: 1.2rem;
            border-radius: 20px 20px 0 0 !important;
        }

        .card-body {
            padding: 2rem;
        }

        /* Alerts */
        .alert {
            border: none;
            border-radius: 16px;
            padding: 1.5rem 2rem;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.1) 0%, rgba(40, 167, 69, 0.05) 100%);
            color: var(--admin-accent-green);
            border-left: 4px solid var(--admin-accent-green);
        }

        /* Buttons */
        .btn {
            border-radius: 12px;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            transition: all 0.3s ease;
            border: none;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .btn-primary {
            background: var(--admin-accent-blue);
        }

        .btn-success {
            background: var(--admin-accent-green);
        }

        .btn-danger {
            background: var(--admin-accent-red);
        }

        .btn-warning {
            background: var(--admin-accent-yellow);
            color: var(--admin-secondary);
        }

        .btn-secondary {
            background: var(--admin-quaternary);
        }

        /* Table */
        .table {
            background: var(--admin-white);
            border-radius: 12px;
            overflow: hidden;
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
            border-top: 1px solid var(--admin-gray-light);
        }

        /* Badges */
        .badge {
            font-weight: 600;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
        }

        /* Config items */
        .config-item {
            background: var(--admin-white);
            border: 2px solid var(--admin-gray-light);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .config-item:hover {
            border-color: var(--admin-accent-blue);
            box-shadow: 0 4px 15px rgba(0, 123, 255, 0.1);
        }

        .config-item h6 {
            color: var(--admin-secondary);
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .config-item .value {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--admin-primary);
        }

        /* Animations */
        @keyframes fadeInUp {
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
            animation: fadeInUp 0.6s ease-out;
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

            .card-body {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-admin.php'; ?>

    <div class="container mt-4 mb-5">
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><i class="fas fa-cog"></i> <?= $titulo ?></h2>
                    <p class="mb-0 opacity-75">Gestión completa de la configuración del sistema</p>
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

        <div class="row">
            <!-- Información del Sistema -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0"><i class="fas fa-info-circle"></i> Información del Sistema</h5>
                    </div>
                    <div class="card-body">
                        <table class="table">
                            <tr>
                                <td><strong>Nombre de la Aplicación:</strong></td>
                                <td><?= NOMBRE_APP ?></td>
                            </tr>
                            <tr>
                                <td><strong>URL:</strong></td>
                                <td><?= URL_APP ?></td>
                            </tr>
                            <tr>
                                <td><strong>Entorno:</strong></td>
                                <td>
                                    <span class="badge bg-<?= ENTORNO === 'desarrollo' ? 'warning' : 'success' ?>">
                                        <?= ucfirst(ENTORNO) ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Versión PHP:</strong></td>
                                <td><?= $infoSistema['php_version'] ?></td>
                            </tr>
                            <tr>
                                <td><strong>Versión MySQL:</strong></td>
                                <td><?= $infoSistema['mysql_version'] ?></td>
                            </tr>
                            <tr>
                                <td><strong>Base de Datos:</strong></td>
                                <td><?= BD_NOMBRE ?></td>
                            </tr>
                            <tr>
                                <td><strong>Tamaño BD:</strong></td>
                                <td><?= $infoSistema['espacio_bd'] ?> MB</td>
                            </tr>
                            <tr>
                                <td><strong>Zona Horaria:</strong></td>
                                <td><?= date_default_timezone_get() ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Estadísticas Generales -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-database"></i> Datos del Sistema</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <div class="stat-card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-users stat-icon" style="color: var(--admin-accent-blue);"></i>
                                        <h3 class="stat-number"><?= $infoSistema['total_usuarios'] ?></h3>
                                        <p class="stat-label">Total Usuarios</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="stat-card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-route stat-icon" style="color: var(--admin-accent-yellow);"></i>
                                        <h3 class="stat-number" style="color: var(--admin-accent-yellow);"><?= $infoSistema['total_viajes'] ?></h3>
                                        <p class="stat-label">Total Viajes</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="stat-card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-ticket-alt stat-icon" style="color: var(--admin-accent-purple);"></i>
                                        <h3 class="stat-number" style="color: var(--admin-accent-purple);"><?= $infoSistema['total_reservas'] ?></h3>
                                        <p class="stat-label">Total Reservas</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="stat-card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-calendar stat-icon" style="color: var(--admin-accent-green);"></i>
                                        <h3 class="stat-number" style="color: var(--admin-accent-green);"><?= date('d/m/Y') ?></h3>
                                        <p class="stat-label">Fecha Actual</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Herramientas de Mantenimiento -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-warning">
                <h5 class="mb-0"><i class="fas fa-tools"></i> Herramientas de Mantenimiento</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="card">
                            <div class="card-body">
                                <h6><i class="fas fa-trash"></i> Limpiar Tokens Expirados</h6>
                                <p class="small text-muted">Elimina tokens de sesión que ya han expirado</p>
                                <form method="POST" onsubmit="return confirm('¿Estás seguro?')">
                                    <button type="submit" name="limpiar_tokens" class="btn btn-warning btn-sm">
                                        <i class="fas fa-broom"></i> Limpiar Tokens
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="card">
                            <div class="card-body">
                                <h6><i class="fas fa-file-alt"></i> Limpiar Logs</h6>
                                <p class="small text-muted">Elimina el archivo de logs del sistema</p>
                                <form method="POST" onsubmit="return confirm('¿Estás seguro? Se perderán todos los logs.')">
                                    <button type="submit" name="limpiar_logs" class="btn btn-danger btn-sm">
                                        <i class="fas fa-eraser"></i> Limpiar Logs
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="card">
                            <div class="card-body">
                                <h6><i class="fas fa-database"></i> Optimizar Base de Datos</h6>
                                <p class="small text-muted">Optimiza las tablas de la base de datos</p>
                                <button class="btn btn-info btn-sm" onclick="optimizarBD()">
                                    <i class="fas fa-wrench"></i> Optimizar BD
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="card">
                            <div class="card-body">
                                <h6><i class="fas fa-download"></i> Exportar Base de Datos</h6>
                                <p class="small text-muted">Descarga un respaldo de la base de datos</p>
                                <a href="<?= URL_APP ?>/04_api/admin/exportar-bd.php" class="btn btn-success btn-sm">
                                    <i class="fas fa-file-export"></i> Exportar BD
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Configuración de la Aplicación -->
        <div class="card shadow-sm">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0"><i class="fas fa-sliders-h"></i> Configuración de la Aplicación</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    Para modificar la configuración de la aplicación, edita el archivo 
                    <code>01_configuracion/config.php</code>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <h6>Configuración Actual:</h6>
                        <ul>
                            <li><strong>Servidor BD:</strong> <?= BD_SERVIDOR ?></li>
                            <li><strong>Nombre BD:</strong> <?= BD_NOMBRE ?></li>
                            <li><strong>Charset:</strong> <?= BD_CHARSET ?></li>
                            <li><strong>Entorno:</strong> <?= ENTORNO ?></li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>Rutas:</h6>
                        <ul>
                            <li><strong>Raíz:</strong> <code><?= RUTA_RAIZ ?></code></li>
                            <li><strong>Subidas:</strong> <code><?= RUTA_SUBIDAS ?></code></li>
                            <li><strong>Logs:</strong> <code><?= RUTA_RAIZ ?>/09_registros/</code></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/pie-admin.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function optimizarBD() {
            if (!confirm('¿Deseas optimizar la base de datos? Esto puede tardar unos momentos.')) return;
            
            fetch('../04_api/admin/optimizar-bd.php', {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {
                alert(data.mensaje);
                if (data.exito) location.reload();
            })
            .catch(error => alert('Error al optimizar la base de datos'));
        }
    </script>
</body>
</html>