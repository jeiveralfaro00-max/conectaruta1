<?php
/**
 * Perfil del Pasajero - Versión Moderna y Completa
 * Con funcionalidad completa de actualización de datos y contraseña
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar que esté logueado
if (!estaLogueado()) {
    redirigir('/login');
    exit;
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// REEMPLAZA ESTA SECCIÓN EN TU CÓDIGO (aproximadamente línea 22)
// Procesar actualización de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_perfil'])) {
    $nombre = limpiar($_POST['nombre'] ?? '');
    $telefono = limpiar($_POST['telefono'] ?? '');
    $fecha_nacimiento = limpiar($_POST['fecha_nacimiento'] ?? '');

    $errores = [];

    // Validaciones mejoradas
    if (empty($nombre)) {
        $errores[] = 'El nombre es obligatorio';
    }

    if (strlen($nombre) < 3) {
        $errores[] = 'El nombre debe tener al menos 3 caracteres';
    }

    if (!empty($telefono) && !esTelefonoValido($telefono)) {
        $errores[] = 'El teléfono debe ser un número colombiano válido (ej: 3001234567)';
    }

    // Validar fecha de nacimiento si se proporciona
    if (!empty($fecha_nacimiento)) {
        $fecha_obj = DateTime::createFromFormat('Y-m-d', $fecha_nacimiento);
        if (!$fecha_obj || $fecha_obj->format('Y-m-d') !== $fecha_nacimiento) {
            $errores[] = 'La fecha de nacimiento no es válida';
        } else {
            $edad = $fecha_obj->diff(new DateTime())->y;
            if ($edad < 18 || $edad > 100) {
                $errores[] = 'Debes ser mayor de 18 años y menor de 100 años';
            }
        }
    }

    if (empty($errores)) {
        try {
            // Convertir fecha_nacimiento a NULL si está vacía
            $fecha_nacimiento_param = !empty($fecha_nacimiento) ? $fecha_nacimiento : NULL;
            
            $sql = "UPDATE usuarios SET nombre = ?, telefono = ?, fecha_nacimiento = ? WHERE id = ?";
            
            // Debug - descomenta la siguiente línea para ver la consulta
            // error_log("SQL: $sql | Params: $nombre, $telefono, $fecha_nacimiento_param, {$usuario['id']}");
            
            $resultado = $bd->ejecutar($sql, [$nombre, $telefono, $fecha_nacimiento_param, $usuario['id']]);

            if ($resultado) {
                // Actualizar sesión
                $_SESSION['nombre'] = $nombre;
                $_SESSION['mensaje_exito'] = 'Perfil actualizado exitosamente';

                // Recargar datos del usuario para mostrar los actualizados
                $usuario = obtenerUsuarioActual();

                registrarLog("Perfil actualizado - Usuario ID: {$usuario['id']}", 'info');
                // Redirigir a la misma página sin recargar
                header('Location: perfil.php');
                exit;
            } else {
                $errores[] = 'Error al actualizar el perfil. Por favor, inténtalo de nuevo.';
                registrarLog("Error en UPDATE: No se actualizaron filas", 'error');
            }
        } catch (Exception $e) {
            registrarLog("Error actualizando perfil: " . $e->getMessage(), 'error');
            $errores[] = 'Error en el sistema: ' . $e->getMessage();
        }
    }
}

// Procesar cambio de contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_contrasena'])) {
    $contrasena_actual = $_POST['contrasena_actual'];
    $contrasena_nueva = $_POST['contrasena_nueva'];
    $contrasena_confirmar = $_POST['contrasena_confirmar'];

    $errores = [];

    if (!password_verify($contrasena_actual, $usuario['contrasena_hash'])) {
        $errores[] = 'La contraseña actual es incorrecta';
    }

    if (strlen($contrasena_nueva) < 6) {
        $errores[] = 'La nueva contraseña debe tener al menos 6 caracteres';
    }

    if ($contrasena_nueva !== $contrasena_confirmar) {
        $errores[] = 'Las contraseñas nuevas no coinciden';
    }

    if (empty($errores)) {
        try {
            $hash = password_hash($contrasena_nueva, PASSWORD_DEFAULT);
            $sql = "UPDATE usuarios SET contrasena_hash = ? WHERE id = ?";
            $resultado = $bd->ejecutar($sql, [$hash, $usuario['id']]);

            if ($resultado) {
                $_SESSION['mensaje_exito'] = 'Contraseña actualizada exitosamente';
                registrarLog("Contraseña cambiada - Usuario ID: {$usuario['id']}", 'info');
                header('Location: perfil.php');
                exit;
            } else {
                $errores[] = 'Error al cambiar la contraseña';
            }
        } catch (Exception $e) {
            registrarLog("Error cambiando contraseña: " . $e->getMessage(), 'error');
            $errores[] = 'Error en el sistema. Por favor, inténtalo más tarde.';
        }
    }
}

// Procesar subida de foto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto_perfil']) && !empty($_FILES['foto_perfil']['name'])) {
    try {
        // Validar archivo antes de subir
        if ($_FILES['foto_perfil']['error'] !== UPLOAD_ERR_OK) {
            $errores[] = 'Error al subir el archivo. Código: ' . $_FILES['foto_perfil']['error'];
        } else {
            // Validar tamaño y tipo
            $max_size = 5 * 1024 * 1024; // 5MB
            if ($_FILES['foto_perfil']['size'] > $max_size) {
                $errores[] = 'El archivo es demasiado grande. Máximo 5MB.';
            } else {
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
                $file_type = mime_content_type($_FILES['foto_perfil']['tmp_name']);

                if (!in_array($file_type, $allowed_types)) {
                    $errores[] = 'Tipo de archivo no permitido. Solo JPG, JPEG y PNG.';
                } else {
                    $archivoSubido = subirArchivo($_FILES['foto_perfil'], 'perfiles');

                    if ($archivoSubido) {
                        // Actualizar en base de datos
                        $sql = "UPDATE usuarios SET foto_perfil = ? WHERE id = ?";
                        $resultado = $bd->ejecutar($sql, [$archivoSubido, $usuario['id']]);

                        if ($resultado) {
                            // Eliminar foto anterior si existe
                            if (!empty($usuario['foto_perfil']) && file_exists(RUTA_SUBIDAS . $usuario['foto_perfil'])) {
                                @unlink(RUTA_SUBIDAS . $usuario['foto_perfil']);
                            }

                            $_SESSION['mensaje_exito'] = 'Foto de perfil actualizada correctamente';
                            registrarLog("Foto de perfil actualizada - Usuario ID: {$usuario['id']}", 'info');
                            header('Location: perfil.php');
                            exit;
                        } else {
                            $errores[] = 'Error al guardar la foto en la base de datos.';
                        }
                    } else {
                        $errores[] = 'Error al procesar el archivo. Inténtalo de nuevo.';
                    }
                }
            }
        }
    } catch (Exception $e) {
        registrarLog("Error subiendo foto: " . $e->getMessage(), 'error');
        $errores[] = 'Error inesperado al subir la foto.';
    }
}

// Recargar datos del usuario después de cualquier procesamiento
$usuario = obtenerUsuarioActual();

// Obtener estadísticas del pasajero
$sqlViajesCompletados = "SELECT COUNT(*) as viajes_completados FROM reservas WHERE pasajero_id = ? AND estado = 'completada'";
$sqlViajesProximos = "SELECT COUNT(*) as viajes_proximos FROM reservas WHERE pasajero_id = ? AND estado = 'confirmada'";
$sqlTotalGastado = "SELECT SUM(precio_total) as total_gastado FROM reservas WHERE pasajero_id = ? AND estado = 'completada'";

$viajesCompletados = $bd->obtenerUno($sqlViajesCompletados, [$usuario['id']]);
$viajesProximos = $bd->obtenerUno($sqlViajesProximos, [$usuario['id']]);
$totalGastado = $bd->obtenerUno($sqlTotalGastado, [$usuario['id']]);

$estadisticas = [
    'viajes_completados' => $viajesCompletados['viajes_completados'] ?? 0,
    'viajes_proximos' => $viajesProximos['viajes_proximos'] ?? 0,
    'total_gastado' => $totalGastado['total_gastado'] ?? 0
];

$titulo = 'Mi Perfil';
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
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-secondary);
            min-height: 100vh;
            color: var(--text-primary);
            padding-bottom: 2rem;
        }

        .hero-section {
            background: var(--backdrop-glass);
            backdrop-filter: var(--backdrop-blur);
            padding: 3rem 0;
            box-shadow: var(--shadow-xl);
            margin-bottom: 2rem;
            border-radius: 0 0 30px 30px;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--gradient-primary);
            border-radius: 30px 30px 0 0;
        }

        .hero-title {
            color: var(--text-primary);
            font-weight: 600;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .hero-subtitle {
            color: var(--text-secondary);
            margin-bottom: 0;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--bg-glass);
            backdrop-filter: var(--backdrop-blur);
            border: 1px solid var(--border-color);
            border-radius: 15px;
            padding: 2rem 1.5rem;
            text-align: center;
            box-shadow: var(--shadow-md);
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 220px;
            justify-content: center;
        }

        .stat-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: var(--shadow-lg);
            border-color: var(--accent-blue);
            background: var(--bg-glass);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }

        .stat-icon::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.2), transparent);
            transform: rotate(45deg);
            animation: shine 3s infinite;
        }

        .stat-icon i {
            position: relative;
            z-index: 2;
        }

        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        .stat-content {
            width: 100%;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            position: relative;
            display: inline-block;
        }

        .stat-number::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 50%;
            transform: translateX(-50%);
            width: 40px;
            height: 3px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            border-radius: 2px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .stat-card:hover .stat-number::after {
            opacity: 1;
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 1rem;
            font-weight: 600;
            margin-top: 0.75rem;
        }

        .stat-items {
            display: flex;
            justify-content: center;
            gap: 0.6rem;
            margin-top: 1rem;
        }

        .stat-item {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--accent-blue);
            opacity: 0.4;
            animation: pulse 2s infinite;
        }

        .stat-item:nth-child(2) {
            animation-delay: 0.2s;
        }

        .stat-item:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes pulse {
            0%, 100% { opacity: 0.4; transform: scale(1); }
            50% { opacity: 0.9; transform: scale(1.2); }
        }

        .card-custom {
            background: var(--bg-glass);
            border: 1px solid var(--border-color);
            border-radius: 15px;
            box-shadow: var(--shadow-md);
            transition: var(--transition-smooth);
            margin-bottom: 2rem;
        }

        .perfil-header {
            background: var(--gradient-primary);
            backdrop-filter: var(--backdrop-blur);
            color: var(--text-inverse);
            padding: 2rem;
            border-radius: 15px 15px 0 0;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
        }

        .perfil-header::before {
            content: '';
            position: absolute;
            font-size: 200px;
            opacity: 0.05;
            right: -50px;
            top: -50px;
            transform: rotate(-15deg);
        }

        .avatar-container {
            position: relative;
            display: inline-block;
            margin-bottom: 1rem;
        }

        .avatar-grande {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid var(--text-inverse);
            box-shadow: var(--shadow-xl);
            animation: fadeIn 0.6s ease-out;
        }

        .avatar-placeholder {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 5px solid var(--text-inverse);
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            color: var(--text-inverse);
            box-shadow: var(--shadow-xl);
            animation: pulse-avatar 2s ease-in-out infinite;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes pulse-avatar {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }

        .change-photo-btn {
            background: var(--gradient-primary);
            border: none;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition-smooth);
            box-shadow: var(--shadow-md);
            position: absolute;
            bottom: 10px;
            right: 10px;
        }

        .change-photo-btn:hover {
            background: var(--primary-color);
            transform: scale(1.1);
            box-shadow: var(--shadow-lg);
        }

        .change-photo-btn i {
            color: var(--text-inverse);
            font-size: 1.2rem;
        }

        /* Estilos para el formulario del perfil */
        .perfil-form .form-control {
            background: var(--bg-glass);
            backdrop-filter: var(--backdrop-blur);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            transition: var(--transition-smooth);
            padding: 0.75rem 1rem;
            font-size: 1rem;
        }

        .perfil-form .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
            background: var(--bg-glass);
            color: var(--text-primary);
        }

        .perfil-form .form-label {
            color: var(--text-primary);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .perfil-form .form-label i {
            color: var(--primary-light);
            margin-right: 0.5rem;
        }

        /* Animaciones */
        .perfil-form {
            animation: slideInUp 0.6s ease-out;
        }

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

        /* Modal mejorado */
        .modal-content {
            background: var(--bg-glass);
            backdrop-filter: var(--backdrop-blur);
            border: 1px solid var(--border-color);
            border-radius: 15px;
            box-shadow: var(--shadow-xl);
        }

        .modal-header {
            background: var(--gradient-primary);
            border-bottom: 1px solid var(--border-color);
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
            opacity: 0.8;
            transition: opacity 0.3s;
        }

        .modal-header .btn-close:hover {
            opacity: 1;
        }

        .btn-primary {
            background: var(--gradient-primary);
            border: none;
            transition: var(--transition-smooth);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #ef4444 100%);
            border: none;
            color: white;
            transition: var(--transition-smooth);
        }

        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            background: linear-gradient(135deg, #ef4444 0%, #f59e0b 100%);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
            border: none;
            transition: var(--transition-smooth);
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .alert {
            background: var(--bg-glass);
            border: 1px solid var(--border-color);
            border-radius: 15px;
            backdrop-filter: var(--backdrop-blur);
        }

        .alert-success {
            border-left: 4px solid #10b981;
        }

        .alert-danger {
            border-left: 4px solid #ef4444;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-section {
                padding: 2rem 1rem;
            }

            .stats-container {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .avatar-grande,
            .avatar-placeholder {
                width: 120px;
                height: 120px;
                font-size: 3rem;
            }

            .stat-card {
                min-height: 200px;
            }

            .perfil-form .form-control {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="container mt-4">
    <!-- Header del perfil -->
    <div class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <div class="hero-content">
                        <h1 class="hero-title">
                            <i class="fas fa-user-circle"></i>
                            <?= htmlspecialchars($usuario['nombre']) ?>
                        </h1>
                        <p class="hero-subtitle">
                            <?= htmlspecialchars($usuario['email']) ?>
                        </p>
                        <span class="badge fs-6 ms-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                            <i class="fas fa-user"></i> Pasajero
                        </span>
                        <p class="mt-2 mb-0">
                            <small>Miembro desde <?= formatearFecha($usuario['fecha_registro'], 'corto') ?></small>
                        </p>
                    </div>
                </div>
                <div class="col-lg-4 text-center">
                    <div class="avatar-container">
                        <?php if (!empty($usuario['foto_perfil'])): ?>
                            <img src="<?= URL_SUBIDAS . htmlspecialchars($usuario['foto_perfil']) ?>"
                                 class="avatar-grande"
                                 alt="Foto de perfil">
                        <?php else: ?>
                            <div class="avatar-placeholder">
                                <i class="fas fa-user"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <button type="button" class="change-photo-btn" data-bs-toggle="modal" data-bs-target="#photoModal">
                        <i class="fas fa-camera"></i>
                    </button>
                </div>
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
            <i class="fas fa-exclamation-triangle"></i>
            <ul class="mb-0 ms-3">
                <?php foreach ($errores as $error): ?>
                    <li><?= $error ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($errores); ?>
    <?php endif; ?>

    <!-- Estadísticas -->
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-route"></i>
            </div>
            <div class="stat-content">
                <div class="stat-number"><?= $estadisticas['viajes_proximos'] ?></div>
                <div class="stat-label">Viajes Próximos</div>
                <div class="stat-items">
                    <div class="stat-item"></div>
                    <div class="stat-item"></div>
                    <div class="stat-item"></div>
                </div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <div class="stat-number"><?= $estadisticas['viajes_completados'] ?></div>
                <div class="stat-label">Viajes Completados</div>
                <div class="stat-items">
                    <div class="stat-item"></div>
                    <div class="stat-item"></div>
                    <div class="stat-item"></div>
                </div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-piggy-bank"></i>
            </div>
            <div class="stat-content">
                <div class="stat-number"><?= formatearPrecio($estadisticas['total_gastado'] ?? 0) ?></div>
                <div class="stat-label">Total Gastado</div>
                <div class="stat-items">
                    <div class="stat-item"></div>
                    <div class="stat-item"></div>
                    <div class="stat-item"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Columna principal -->
        <div class="col-lg-8">
            <!-- Información personal -->
            <div class="card card-custom">
                <div class="perfil-header">
                    <h5 class="mb-0">
                        <i class="fas fa-user-edit me-2"></i> Información Personal
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" class="perfil-form">
                        <div class="row g-3">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-user"></i> Nombre completo *
                                </label>
                                <input type="text" name="nombre" class="form-control form-control-lg"
                                       value="<?= htmlspecialchars($usuario['nombre']) ?>" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-envelope"></i> Email
                                </label>
                                <input type="email" class="form-control form-control-lg"
                                       value="<?= htmlspecialchars($usuario['email']) ?>" disabled>
                                <small class="text-muted">El email no se puede cambiar</small>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-phone"></i> Teléfono
                                </label>
                                <input type="tel" name="telefono" class="form-control form-control-lg"
                                       value="<?= htmlspecialchars($usuario['telefono'] ?? '') ?>"
                                       placeholder="3001234567">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-calendar"></i> Fecha de nacimiento
                                </label>
                                <input type="date" name="fecha_nacimiento" class="form-control form-control-lg"
                                       value="<?= htmlspecialchars($usuario['fecha_nacimiento'] ?? '') ?>"
                                       min="1900-01-01" max="<?= date('Y-m-d') ?>">
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <button type="submit" name="actualizar_perfil" class="btn btn-primary btn-lg px-5">
                                <i class="fas fa-save me-2"></i> Guardar Cambios
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Cambiar contraseña -->
            <div class="card card-custom">
                <div class="perfil-header">
                    <h5 class="mb-0">
                        <i class="fas fa-lock me-2"></i> Cambiar Contraseña
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" class="perfil-form">
                        <div class="row g-3">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-key"></i> Contraseña actual
                                </label>
                                <input type="password" name="contrasena_actual" class="form-control form-control-lg" required>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-key"></i> Nueva contraseña
                                </label>
                                <input type="password" name="contrasena_nueva" class="form-control form-control-lg" required>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-key"></i> Confirmar contraseña
                                </label>
                                <input type="password" name="contrasena_confirmar" class="form-control form-control-lg" required>
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <button type="submit" name="cambiar_contrasena" class="btn btn-warning btn-lg px-5">
                                <i class="fas fa-key me-2"></i> Cambiar Contraseña
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Columna lateral -->
        <div class="col-lg-4">
            <div class="card card-custom">
                <div class="perfil-header">
                    <h5 class="mb-0">
                        <i class="fas fa-cog me-2"></i> Configuración
                    </h5>
                </div>
                <div class="card-body text-center">
                    <div class="mb-4">
                        <a href="<?= URL_APP ?>/pasajero/buscar-viajes-mapa" class="btn btn-primary btn-lg w-100">
                            <i class="fas fa-search me-2"></i> Buscar Viajes
                        </a>
                    </div>

                    <hr>

                    <div class="mb-4">
                        <a href="<?= URL_APP ?>/04_api/autenticacion/cerrar-sesion.php"
                           class="btn btn-danger btn-lg w-100"
                           onclick="return confirm('¿Estás seguro de que deseas cerrar sesión?');">
                            <i class="fas fa-sign-out-alt me-2"></i> Cerrar Sesión
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal para cambiar foto -->
<div class="modal fade" id="photoModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-camera me-2"></i> Cambiar Foto de Perfil
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="text-center mb-3" id="preview-container" style="display: none;">
                        <img id="preview-image" src="" alt="Vista previa" style="max-width: 100%; max-height: 300px; border-radius: 10px;">
                    </div>

                    <div class="mb-3">
                        <label for="foto_perfil" class="form-label">
                            <i class="fas fa-image me-2"></i> Selecciona una imagen
                        </label>
                        <input type="file"
                               class="form-control form-control-lg"
                               id="foto_perfil"
                               name="foto_perfil"
                               accept="image/jpeg,image/jpg,image/png"
                               required>
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            Formatos permitidos: JPG, JPEG, PNG. Máximo 5MB
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-upload me-2"></i> Subir Foto
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/pie.php'; ?>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Preview de la foto antes de subir
    document.getElementById('foto_perfil').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('preview-image').src = e.target.result;
                document.getElementById('preview-container').style.display = 'block';
            };
            reader.readAsDataURL(file);
        }
    });

    // Cerrar alertas automáticamente después de 5 segundos
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            var bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
</script>

</body>
</html>