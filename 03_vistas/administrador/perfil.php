<?php
/**
 * Perfil del Administrador
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$admin = obtenerUsuarioActual();

// Procesar actualización de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_perfil'])) {
    $nombre = limpiar($_POST['nombre']);
    $email = limpiar($_POST['email']);
    $telefono = limpiar($_POST['telefono']);
    
    // Validar
    if (empty($nombre) || empty($email)) {
        $_SESSION['mensaje_error'] = 'Nombre y email son obligatorios';
    } else {
        // Verificar si el email ya existe (excepto el propio)
        $sqlCheck = "SELECT id FROM usuarios WHERE email = ? AND id != ?";
        $existe = $bd->obtenerUno($sqlCheck, [$email, $admin['id']]);
        
        if ($existe) {
            $_SESSION['mensaje_error'] = 'El email ya está registrado por otro usuario';
        } else {
            $sql = "UPDATE usuarios SET nombre = ?, email = ?, telefono = ? WHERE id = ?";
            $bd->ejecutar($sql, [$nombre, $email, $telefono, $admin['id']]);
            
            $_SESSION['nombre'] = $nombre;
            $_SESSION['email'] = $email;
            $_SESSION['mensaje_exito'] = 'Perfil actualizado correctamente';
            registrarLog("Admin actualizó su perfil", 'info');
            header('Location: ' . URL_APP . '/administrador/perfil');
            exit;
        }
    }
}

// Procesar cambio de contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_password'])) {
    $passwordActual = $_POST['password_actual'];
    $passwordNuevo = $_POST['password_nuevo'];
    $passwordConfirm = $_POST['password_confirm'];
    
    // Validar
    if (empty($passwordActual) || empty($passwordNuevo)) {
        $_SESSION['mensaje_error'] = 'Todos los campos son obligatorios';
    } elseif ($passwordNuevo !== $passwordConfirm) {
        $_SESSION['mensaje_error'] = 'Las contraseñas nuevas no coinciden';
    } elseif (strlen($passwordNuevo) < 6) {
        $_SESSION['mensaje_error'] = 'La contraseña debe tener al menos 6 caracteres';
    } else {
        // Verificar contraseña actual
        if (password_verify($passwordActual, $admin['password'])) {
            $hashNuevo = password_hash($passwordNuevo, PASSWORD_DEFAULT);
            $sql = "UPDATE usuarios SET password = ? WHERE id = ?";
            $bd->ejecutar($sql, [$hashNuevo, $admin['id']]);
            
            $_SESSION['mensaje_exito'] = 'Contraseña actualizada correctamente';
            registrarLog("Admin cambió su contraseña", 'info');
            header('Location: ' . URL_APP . '/administrador/perfil');
            exit;
        } else {
            $_SESSION['mensaje_error'] = 'La contraseña actual es incorrecta';
        }
    }
}

// Procesar foto de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto_perfil'])) {
    $rutaFoto = subirArchivo($_FILES['foto_perfil'], 'perfiles');
    
    if ($rutaFoto) {
        // Eliminar foto anterior si existe
        if (!empty($admin['foto_perfil'])) {
            $rutaAnterior = RUTA_SUBIDAS . $admin['foto_perfil'];
            if (file_exists($rutaAnterior)) {
                unlink($rutaAnterior);
            }
        }
        
        $sql = "UPDATE usuarios SET foto_perfil = ? WHERE id = ?";
        $bd->ejecutar($sql, [$rutaFoto, $admin['id']]);
        
        $_SESSION['mensaje_exito'] = 'Foto de perfil actualizada';
        registrarLog("Admin actualizó su foto de perfil", 'info');
        header('Location: ' . URL_APP . '/administrador/perfil');
        exit;
    } else {
        $_SESSION['mensaje_error'] = 'Error al subir la foto';
    }
}

// Recargar datos del admin
$admin = obtenerUsuarioActual();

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
        .profile-header {
            background: linear-gradient(135deg, #343a40 0%, #23272b 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        .profile-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-admin.php'; ?>

    <div class="container mt-4 mb-5">
        <!-- Header del perfil -->
        <div class="profile-header">
            <div class="row align-items-center">
                <div class="col-md-3 text-center">
                    <?php
                    $fotoUrl = !empty($admin['foto_perfil']) 
                        ? URL_SUBIDAS . htmlspecialchars($admin['foto_perfil'])
                        : URL_APP . '/08_publico/img/avatar-default.png';
                    ?>
                    <img src="<?= $fotoUrl ?>" alt="Admin" class="profile-photo mb-3">
                    <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#modalFoto">
                        <i class="fas fa-camera"></i> Cambiar Foto
                    </button>
                </div>
                <div class="col-md-9">
                    <h2><i class="fas fa-crown"></i> <?= htmlspecialchars($admin['nombre']) ?></h2>
                    <p class="mb-1"><i class="fas fa-shield-alt"></i> Administrador del Sistema</p>
                    <p class="mb-1"><i class="fas fa-envelope"></i> <?= htmlspecialchars($admin['email']) ?></p>
                    <p class="mb-1"><i class="fas fa-phone"></i> <?= htmlspecialchars($admin['telefono'] ?? 'No registrado') ?></p>
                    <p class="mb-0">
                        <small><i class="fas fa-calendar"></i> Miembro desde <?= formatearFecha($admin['fecha_registro'], 'corto') ?></small>
                    </p>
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

        <?php if (isset($_SESSION['mensaje_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle"></i> <?= $_SESSION['mensaje_error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['mensaje_error']); ?>
        <?php endif; ?>

        <div class="row">
            <!-- Editar Perfil -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-user-edit"></i> Editar Información</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Nombre Completo *</label>
                                <input type="text" name="nombre" class="form-control" 
                                       value="<?= htmlspecialchars($admin['nombre']) ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= htmlspecialchars($admin['email']) ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Teléfono</label>
                                <input type="text" name="telefono" class="form-control" 
                                       value="<?= htmlspecialchars($admin['telefono'] ?? '') ?>"
                                       placeholder="3001234567">
                            </div>

                            <button type="submit" name="actualizar_perfil" class="btn btn-primary w-100">
                                <i class="fas fa-save"></i> Guardar Cambios
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Cambiar Contraseña -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0"><i class="fas fa-lock"></i> Cambiar Contraseña</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Contraseña Actual *</label>
                                <input type="password" name="password_actual" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Nueva Contraseña *</label>
                                <input type="password" name="password_nuevo" class="form-control" 
                                       minlength="6" required>
                                <small class="text-muted">Mínimo 6 caracteres</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Confirmar Nueva Contraseña *</label>
                                <input type="password" name="password_confirm" class="form-control" 
                                       minlength="6" required>
                            </div>

                            <button type="submit" name="cambiar_password" class="btn btn-danger w-100">
                                <i class="fas fa-key"></i> Cambiar Contraseña
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Botón volver -->
        <div class="text-center">
            <a href="<?= URL_APP ?>/administrador/panel" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver al Panel
            </a>
        </div>
    </div>

    <!-- Modal Cambiar Foto -->
    <div class="modal fade" id="modalFoto" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title"><i class="fas fa-camera"></i> Cambiar Foto de Perfil</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Seleccionar Foto</label>
                            <input type="file" name="foto_perfil" class="form-control" 
                                   accept="image/jpeg,image/png,image/jpg" required>
                            <small class="text-muted">Formatos: JPG, PNG. Máximo 5MB</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload"></i> Subir Foto
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/pie-admin.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>