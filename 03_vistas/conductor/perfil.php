<?php
/**
 * Perfil del Conductor
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar que esté logueado y sea conductor
if (!estaLogueado() || !esConductor()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// Procesar subida de foto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto_perfil'])) {
    $archivoSubido = subirArchivo($_FILES['foto_perfil'], 'perfiles');
    
    if ($archivoSubido) {
        // Actualizar en base de datos
        $sql = "UPDATE usuarios SET foto_perfil = ? WHERE id = ?";
        $bd->ejecutar($sql, [$archivoSubido, $usuario['id']]);
        
        // Eliminar foto anterior si existe
        if (!empty($usuario['foto_perfil']) && file_exists(RUTA_SUBIDAS . $usuario['foto_perfil'])) {
            @unlink(RUTA_SUBIDAS . $usuario['foto_perfil']);
        }
        
        $_SESSION['mensaje_exito'] = 'Foto de perfil actualizada correctamente';
        registrarLog("Foto de perfil actualizada - Usuario ID: {$usuario['id']}", 'info');
        header('Location: perfil.php');
        exit;
    } else {
        $errores[] = 'Error al subir la foto. Solo se permiten JPG, JPEG y PNG (máximo 5MB)';
    }
}

// Procesar actualización de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_perfil'])) {
    $nombre = limpiar($_POST['nombre']);
    $telefono = limpiar($_POST['telefono']);
    $fecha_nacimiento = limpiar($_POST['fecha_nacimiento']);
    
    $errores = [];
    
    if (empty($nombre)) {
        $errores[] = 'El nombre es obligatorio';
    }
    
    if (!empty($telefono) && !esTelefonoValido($telefono)) {
        $errores[] = 'El teléfono debe ser un número colombiano válido';
    }
    
    if (empty($errores)) {
        try {
            // Debug: Imprimir información completa para diagnóstico
            error_log("=== INICIO ACTUALIZACIÓN PERFIL CONDUCTOR ===");
            error_log("ID Usuario: " . $usuario['id']);
            error_log("Nombre: '$nombre'");
            error_log("Teléfono: '$telefono'");
            error_log("Fecha Nacimiento: '$fecha_nacimiento'");
            error_log("Email Usuario: " . $usuario['email']);
            error_log("Tipo Usuario: " . $usuario['tipo_usuario']);

            $sql = "UPDATE usuarios SET nombre = ?, telefono = ?, fecha_nacimiento = ? WHERE id = ? AND tipo_usuario = 'conductor'";
            error_log("SQL Ejecutar: $sql");
            error_log("Parámetros: [" . var_export([$nombre, $telefono, $fecha_nacimiento, $usuario['id']], true) . "]");

            $resultado = $bd->ejecutar($sql, [$nombre, $telefono, $fecha_nacimiento, $usuario['id']]);

            error_log("Resultado BD: " . ($resultado ? 'EXITOSO' : 'FALLIDO'));
            error_log("Filas afectadas: " . ($resultado ? $resultado->rowCount() : 0));
            error_log("Error Info: " . ($resultado ? $bd->errorInfo() : 'Sin resultado'));

            if ($resultado && $resultado->rowCount() > 0) {
                $_SESSION['nombre'] = $nombre;
                $_SESSION['mensaje_exito'] = 'Perfil actualizado exitosamente';
                registrarLog("Perfil actualizado - Usuario ID: {$usuario['id']}", 'info');
                header('Location: /conductor/perfil.php');
                exit;
            } else {
                $error_msg = "No se actualizó ningún registro. Filas afectadas: " . ($resultado ? $resultado->rowCount() : 0);
                if ($resultado) {
                    $error_msg .= " | Error BD: " . print_r($bd->errorInfo(), true);
                }
                throw new Exception($error_msg);
            }
        } catch (Exception $e) {
            $_SESSION['error'] = 'Error al actualizar el perfil: ' . $e->getMessage();
            registrarLog("Error perfil - Usuario ID: {$usuario['id']}: " . $e->getMessage(), 'error');
            error_log("ERROR EXCEPCIÓN: " . $e->getMessage());
            error_log("Stack Trace: " . $e->getTraceAsString());
        }
    }
}

// Procesar cambio de contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_contrasena'])) {
    $contrasena_actual = $_POST['contrasena_actual'];
    $contrasena_nueva = $_POST['contrasena_nueva'];
    $contrasena_confirmar = $_POST['contrasena_confirmar'];

    $errores = [];

    // Validar contraseña actual
    if (!password_verify($contrasena_actual, $usuario['contrasena'])) {
        $errores[] = 'La contraseña actual es incorrecta';
    }

    // Solo validar contraseña nueva si se está intentando cambiar
    if (!empty($contrasena_nueva)) {
        if (strlen($contrasena_nueva) < 6) {
            $errores[] = 'La nueva contraseña debe tener al menos 6 caracteres';
        }

        if ($contrasena_nueva !== $contrasena_confirmar) {
            $errores[] = 'Las contraseñas nuevas no coinciden';
        }
    } else {
        // Si no se proporciona contraseña nueva, no se actualiza nada
        $errores[] = 'Para cambiar la contraseña, debes ingresar una nueva';
    }

    if (empty($errores)) {
        try {
            $bd = BaseDatos::obtenerInstancia();
            $hash = password_hash($contrasena_nueva, PASSWORD_DEFAULT);
            $sql = "UPDATE usuarios SET contrasena_hash = ? WHERE id = ?";
            $resultado = $bd->ejecutar($sql, [$hash, $usuario['id']]);

            if ($resultado) {
                $_SESSION['mensaje_exito'] = 'Contraseña actualizada exitosamente';
                registrarLog("Contraseña cambiada - Usuario ID: {$usuario['id']}", 'info');
                header('Location: /conductor/perfil');
                exit;
            } else {
                throw new Exception("Error al actualizar contraseña en base de datos");
            }
        } catch (Exception $e) {
            $_SESSION['error'] = 'Error al cambiar la contraseña: ' . $e->getMessage();
            registrarLog("Error cambio contraseña - Usuario ID: {$usuario['id']}: " . $e->getMessage(), 'error');
        }
    }
}

// Recargar datos del usuario después de cualquier actualización
$usuario = obtenerUsuarioActual();

// Obtener estadísticas del conductor
$sqlEstadisticas = "SELECT 
    (SELECT COUNT(*) FROM viajes WHERE conductor_id = ? AND estado = 'activo') as viajes_activos,
    (SELECT COUNT(*) FROM viajes WHERE conductor_id = ? AND estado = 'completado') as viajes_completados,
    (SELECT SUM(r.precio_total) FROM reservas r INNER JOIN viajes v ON r.viaje_id = v.id 
     WHERE v.conductor_id = ? AND r.estado = 'completada') as ganancias_totales,
    (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = ?) as calificacion_promedio,
    (SELECT COUNT(*) FROM valoraciones WHERE conductor_id = ?) as total_valoraciones,
    (SELECT COUNT(*) FROM vehiculos WHERE conductor_id = ? AND estado = 'activo') as vehiculos_activos";

$estadisticas = $bd->obtenerUno($sqlEstadisticas, [
    $usuario['id'], $usuario['id'], $usuario['id'], 
    $usuario['id'], $usuario['id'], $usuario['id']
]);

$titulo = 'Mi Perfil';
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

        .perfil-header {
            background: var(--gradient-conductor);
            color: white;
            padding: 3rem 0;
            border-radius: 20px;
            margin-bottom: 2rem;
            position: relative;
            box-shadow: var(--shadow-conductor);
            overflow: hidden;
        }

        .perfil-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .avatar-container {
            position: relative;
            display: inline-block;
            z-index: 1;
        }

        .avatar-grande {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 10px 30px rgba(30, 58, 138, 0.3);
            transition: all 0.3s ease;
        }

        .avatar-grande:hover {
            transform: scale(1.05);
            box-shadow: 0 15px 40px rgba(30, 58, 138, 0.4);
        }

        .avatar-placeholder {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 5px solid white;
            background: var(--gradient-conductor);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            color: white;
            box-shadow: 0 10px 30px rgba(30, 58, 138, 0.3);
            transition: all 0.3s ease;
        }

        .avatar-placeholder:hover {
            transform: scale(1.05);
        }

        .change-photo-btn {
            position: absolute;
            bottom: 5px;
            right: 5px;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--conductor-accent);
            border: none;
            box-shadow: 0 5px 15px rgba(30, 58, 138, 0.3);
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .change-photo-btn:hover {
            transform: scale(1.1);
            background: var(--conductor-secondary);
            box-shadow: 0 8px 20px rgba(30, 58, 138, 0.4);
        }

        .change-photo-btn i {
            color: white;
            font-size: 1.2rem;
        }

        .perfil-header h2 {
            position: relative;
            z-index: 1;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .perfil-header p {
            position: relative;
            z-index: 1;
            opacity: 0.9;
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
            transform: translateY(-2px);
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

        .card-header.bg-warning {
            background: linear-gradient(135deg, var(--conductor-warning) 0%, #f97316 100%) !important;
        }

        .card-header.bg-success {
            background: linear-gradient(135deg, var(--conductor-success) 0%, #059669 100%) !important;
        }

        .card-body {
            padding: 2rem;
        }

        .stat-card {
            border-left: 4px solid var(--conductor-primary);
        }

        .stars {
            color: var(--conductor-warning);
            font-size: 1.1rem;
        }

        .btn-primary {
            background: var(--gradient-conductor);
            border: none;
            border-radius: 12px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(30, 58, 138, 0.3);
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--conductor-warning) 0%, #f97316 100%);
            border: none;
            border-radius: 12px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(245, 158, 11, 0.3);
        }

        .form-control {
            border-radius: 12px;
            border: 2px solid var(--border-conductor);
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--conductor-primary);
            box-shadow: 0 0 0 0.2rem rgba(30, 58, 138, 0.15);
        }

        .alert {
            border: none;
            border-radius: 16px;
            padding: 1.5rem 2rem;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        #preview-container {
            margin: 1rem 0;
        }

        #preview-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(30, 58, 138, 0.2);
        }

        .modal-content {
            border-radius: 20px;
            border: none;
            box-shadow: 0 10px 40px rgba(30, 58, 138, 0.2);
        }

        .modal-header {
            border-radius: 20px 20px 0 0;
            border: none;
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

        /* Responsive */
        @media (max-width: 768px) {
            .perfil-header {
                padding: 2rem 1rem;
                text-align: center;
            }

            .perfil-header h2 {
                font-size: 1.5rem;
            }

            .card-body {
                padding: 1.5rem;
            }

            .avatar-grande,
            .avatar-placeholder {
                width: 120px;
                height: 120px;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-conductor.php'; ?>

    <div class="container mt-4 mb-5">
        <!-- Header del perfil -->
        <div class="page-header">
            <div class="container text-center">
                <div class="avatar-container mb-3">
                    <?php if (!empty($usuario['foto_perfil'])): ?>
                        <img src="<?= URL_SUBIDAS . htmlspecialchars($usuario['foto_perfil']) ?>" 
                             alt="Foto de perfil" 
                             class="avatar-grande">
                    <?php else: ?>
                        <div class="avatar-placeholder">
                            <i class="fas fa-user"></i>
                        </div>
                    <?php endif; ?>
                    
                    <button type="button" class="change-photo-btn" data-bs-toggle="modal" data-bs-target="#photoModal" title="Cambiar foto">
                        <i class="fas fa-camera"></i>
                    </button>
                </div>
                
                <h2 class="mb-1"><?= htmlspecialchars($usuario['nombre']) ?></h2>
                <p class="mb-1"><i class="fas fa-envelope"></i> <?= htmlspecialchars($usuario['email']) ?></p>
                <span class="badge bg-warning text-dark fs-6">
                    <i class="fas fa-steering-wheel"></i> Conductor
                </span>
                <p class="mt-2 mb-0">
                    <small>Miembro desde <?= formatearFecha($usuario['fecha_registro'], 'corto') ?></small>
                </p>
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

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle"></i> <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (isset($errores) && !empty($errores)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle"></i>
                <ul class="mb-0">
                    <?php foreach ($errores as $error): ?>
                        <li><?= $error ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Columna principal -->
            <div class="col-lg-8">
                <!-- Información personal -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-user"></i> Información Personal</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nombre completo *</label>
                                    <input type="text" name="nombre" class="form-control" 
                                           value="<?= htmlspecialchars($usuario['nombre']) ?>" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" 
                                           value="<?= htmlspecialchars($usuario['email']) ?>" disabled>
                                    <small class="text-muted">El email no se puede cambiar</small>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Teléfono</label>
                                    <input type="tel" name="telefono" class="form-control" 
                                           value="<?= htmlspecialchars($usuario['telefono'] ?? '') ?>"
                                           placeholder="3001234567">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Fecha de nacimiento</label>
                                    <input type="date" name="fecha_nacimiento" class="form-control" 
                                           value="<?= htmlspecialchars($usuario['fecha_nacimiento'] ?? '') ?>">
                                </div>
                            </div>

                            <button type="submit" name="actualizar_perfil" class="btn btn-primary">
                                <i class="fas fa-save"></i> Guardar Cambios
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Cambiar contraseña -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-warning">
                        <h5 class="mb-0"><i class="fas fa-lock"></i> Cambiar Contraseña</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Contraseña actual *</label>
                                <input type="password" name="contrasena_actual" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Nueva contraseña *</label>
                                <input type="password" name="contrasena_nueva" class="form-control" 
                                       minlength="6" required>
                                <small class="text-muted">Mínimo 6 caracteres</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Confirmar nueva contraseña *</label>
                                <input type="password" name="contrasena_confirmar" class="form-control" 
                                       minlength="6" required>
                            </div>

                            <button type="submit" name="cambiar_contrasena" class="btn btn-warning">
                                <i class="fas fa-key"></i> Cambiar Contraseña
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Estadísticas como conductor -->
                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Mis Estadísticas</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-4 mb-3">
                                <h3 class="text-primary"><?= $estadisticas['viajes_activos'] ?></h3>
                                <small class="text-muted">Viajes Activos</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <h3 class="text-success"><?= $estadisticas['viajes_completados'] ?></h3>
                                <small class="text-muted">Viajes Completados</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <h3 class="text-info"><?= $estadisticas['vehiculos_activos'] ?></h3>
                                <small class="text-muted">Vehículos Activos</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h3 class="text-warning">
                                    <?= $estadisticas['calificacion_promedio'] ? number_format($estadisticas['calificacion_promedio'], 1) : 'N/A' ?>
                                </h3>
                                <div class="stars">
                                    <?php 
                                    if ($estadisticas['calificacion_promedio']):
                                        for ($i = 1; $i <= 5; $i++): 
                                            echo $i <= round($estadisticas['calificacion_promedio']) ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                        endfor;
                                    endif;
                                    ?>
                                </div>
                                <small class="text-muted"><?= $estadisticas['total_valoraciones'] ?> valoraciones</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h3 class="text-success"><?= formatearPrecio($estadisticas['ganancias_totales'] ?? 0) ?></h3>
                                <small class="text-muted">Ganancias Totales</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Columna lateral -->
            <div class="col-lg-4">
                <!-- Información de cuenta -->
                <div class="card stat-card shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-info-circle"></i> Información de Cuenta</h5>
                        
                        <p class="mb-2">
                            <strong>Tipo de usuario:</strong>
                            <span class="badge bg-warning text-dark">Conductor</span>
                        </p>

                        <p class="mb-2">
                            <strong>Estado:</strong>
                            <?php if ($usuario['estado'] === 'activo'): ?>
                                <span class="badge bg-success">Activo</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Inactivo</span>
                            <?php endif; ?>
                        </p>

                        <p class="mb-2">
                            <strong>Verificado:</strong>
                            <?php if ($usuario['verificado']): ?>
                                <span class="text-success">
                                    <i class="fas fa-check-circle"></i> Sí
                                </span>
                            <?php else: ?>
                                <span class="text-warning">
                                    <i class="fas fa-exclamation-circle"></i> No verificado
                                </span>
                            <?php endif; ?>
                        </p>

                        <p class="mb-0">
                            <strong>Miembro desde:</strong>
                            <?= formatearFecha($usuario['fecha_registro'], 'corto') ?>
                        </p>
                    </div>
                </div>

                <!-- Acciones rápidas -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-bolt"></i> Acciones Rápidas</h5>
                        
                        <a href="crear-viaje.php" class="btn btn-primary w-100 mb-2">
                            <i class="fas fa-plus"></i> Crear Viaje
                        </a>

                        <a href="mis-viajes.php" class="btn btn-outline-primary w-100 mb-2">
                            <i class="fas fa-route"></i> Mis Viajes
                        </a>

                        <a href="documentos.php" class="btn btn-outline-secondary w-100 mb-2">
                            <i class="fas fa-file-alt"></i> Documentos
                        </a>

                        <a href="ganancias.php" class="btn btn-outline-success w-100 mb-2">
                            <i class="fas fa-money-bill-wave"></i> Ganancias
                        </a>

                        <a href="calificaciones.php" class="btn btn-outline-warning w-100 mb-2">
                            <i class="fas fa-star"></i> Calificaciones
                        </a>

                        <hr>

                        <a href="<?= URL_APP ?>/04_api/autenticacion/cerrar-sesion.php" 
                           class="btn btn-danger w-100">
                            <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                        </a>
                    </div>
                </div>

                <!-- Ayuda -->
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-question-circle"></i> ¿Necesitas ayuda?</h5>
                        <p class="small text-muted mb-2">
                            Si tienes dudas o problemas, contáctanos:
                        </p>
                        <p class="small mb-0">
                            <i class="fas fa-envelope"></i> soporte@conectaruta.com
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para cambiar foto -->
    <div class="modal fade" id="photoModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-camera"></i> Cambiar Foto de Perfil
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="text-center mb-3" id="preview-container" style="display: none;">
                            <img id="preview-image" src="" alt="Vista previa">
                        </div>
                        
                        <div class="mb-3">
                            <label for="foto_perfil" class="form-label">Selecciona una imagen</label>
                            <input type="file" 
                                   class="form-control" 
                                   id="foto_perfil" 
                                   name="foto_perfil" 
                                   accept="image/jpeg,image/jpg,image/png" 
                                   required>
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i> 
                                Formatos permitidos: JPG, JPEG, PNG. Máximo 5MB
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload"></i> Subir Foto
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/pie-conductor.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Vista previa de la imagen
        document.getElementById('foto_perfil').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Validar tamaño (5MB)
                if (file.size > 5 * 1024 * 1024) {
                    alert('La imagen es muy grande. Máximo 5MB');
                    this.value = '';
                    return;
                }
                
                // Mostrar preview
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('preview-image').src = e.target.result;
                    document.getElementById('preview-container').style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        });
    </script>

</body>
</html>