<?php
/**
 * Gestión de Usuarios - Administrador
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar que esté logueado y sea admin
if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// Filtros
$filtroTipo = $_GET['tipo'] ?? 'todos';
$filtroEstado = $_GET['estado'] ?? 'todos';
$busqueda = $_GET['busqueda'] ?? '';

// Construir consulta
$whereCondiciones = [];
$parametros = [];

if ($filtroTipo !== 'todos') {
    $whereCondiciones[] = "tipo_usuario = ?";
    $parametros[] = $filtroTipo;
}

if ($filtroEstado !== 'todos') {
    $whereCondiciones[] = "estado = ?";
    $parametros[] = $filtroEstado;
}

if (!empty($busqueda)) {
    $whereCondiciones[] = "(nombre LIKE ? OR email LIKE ? OR telefono LIKE ?)";
    $busquedaLike = "%$busqueda%";
    $parametros[] = $busquedaLike;
    $parametros[] = $busquedaLike;
    $parametros[] = $busquedaLike;
}

$where = !empty($whereCondiciones) ? 'WHERE ' . implode(' AND ', $whereCondiciones) : '';

$sql = "SELECT * FROM usuarios $where ORDER BY fecha_registro DESC";
$usuarios = $bd->obtenerTodos($sql, $parametros);

$titulo = 'Gestión de Usuarios';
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

        /* Forms */
        .form-control, .form-select {
            background: var(--admin-white);
            border: 2px solid var(--admin-gray-light);
            border-radius: 12px;
            padding: 0.75rem 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--admin-accent-blue);
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        .form-label {
            font-weight: 600;
            color: var(--admin-secondary);
            margin-bottom: 0.5rem;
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

        .table thead th {
            background: var(--admin-quaternary);
            color: var(--admin-white);
            border: none;
            font-weight: 600;
            padding: 1rem;
        }

        .table tbody tr {
            transition: background-color 0.2s ease;
        }

        .table tbody tr:hover {
            background: var(--admin-gray-light);
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
            border-top: 1px solid var(--admin-gray-light);
        }

        /* User avatar */
        .user-avatar-table {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--admin-accent-blue);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        /* Badges */
        .badge {
            font-weight: 600;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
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
                    <h2><i class="fas fa-users"></i> <?= $titulo ?></h2>
                    <p class="mb-0 opacity-75">Administración completa de usuarios del sistema</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="panel.php" class="btn" style="background: var(--admin-quaternary); color: white;">
                        <i class="fas fa-arrow-left"></i> Volver al Panel
                    </a>
                </div>
            </div>
        </div>

        <!-- Filtros y búsqueda -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-filter"></i> Filtros de Búsqueda</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Buscar Usuario</label>
                        <input type="text" name="busqueda" class="form-control"
                               value="<?= htmlspecialchars($busqueda) ?>"
                               placeholder="Nombre, email o teléfono">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tipo de Usuario</label>
                        <select name="tipo" class="form-select">
                            <option value="todos" <?= $filtroTipo === 'todos' ? 'selected' : '' ?>>Todos</option>
                            <option value="pasajero" <?= $filtroTipo === 'pasajero' ? 'selected' : '' ?>>Pasajeros</option>
                            <option value="conductor" <?= $filtroTipo === 'conductor' ? 'selected' : '' ?>>Conductores</option>
                            <option value="admin" <?= $filtroTipo === 'admin' ? 'selected' : '' ?>>Administradores</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Estado</label>
                        <select name="estado" class="form-select">
                            <option value="todos" <?= $filtroEstado === 'todos' ? 'selected' : '' ?>>Todos</option>
                            <option value="activo" <?= $filtroEstado === 'activo' ? 'selected' : '' ?>>Activos</option>
                            <option value="inactivo" <?= $filtroEstado === 'inactivo' ? 'selected' : '' ?>>Inactivos</option>
                            <option value="bloqueado" <?= $filtroEstado === 'bloqueado' ? 'selected' : '' ?>>Bloqueados</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-search"></i> Buscar
                        </button>
                        <a href="usuarios.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabla de usuarios -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-list"></i> Lista de Usuarios
                    <span class="badge" style="background: var(--admin-accent-blue);"><?= count($usuarios) ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($usuarios)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-users fa-3x mb-3" style="color: var(--admin-gray);"></i>
                        <h5 class="text-muted">No se encontraron usuarios</h5>
                        <p class="text-muted">Intenta con otros filtros de búsqueda</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Foto</th>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Teléfono</th>
                                    <th>Tipo</th>
                                    <th>Estado</th>
                                    <th>Registro</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usuarios as $usr): ?>
                                    <?php
                                    $fotoUsuario = !empty($usr['foto_perfil']) 
                                        ? URL_SUBIDAS . htmlspecialchars($usr['foto_perfil'])
                                        : URL_APP . '/08_publico/img/avatar-default.png';
                                    ?>
                                    <tr>
                                        <td>
                                            <img src="<?= $fotoUsuario ?>" 
                                                 alt="Foto" 
                                                 class="user-avatar-table">
                                        </td>
                                        <td><?= $usr['id'] ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($usr['nombre']) ?></strong>
                                            <?php if ($usr['verificado']): ?>
                                                <i class="fas fa-check-circle text-success" title="Verificado"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($usr['email']) ?></td>
                                        <td><?= htmlspecialchars($usr['telefono'] ?? 'N/A') ?></td>
                                        <td>
                                            <span class="badge bg-<?= $usr['tipo_usuario'] === 'conductor' ? 'warning' : ($usr['tipo_usuario'] === 'admin' ? 'danger' : 'info') ?>">
                                                <?= ucfirst($usr['tipo_usuario']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $usr['estado'] === 'activo' ? 'success' : ($usr['estado'] === 'bloqueado' ? 'danger' : 'secondary') ?>">
                                                <?= ucfirst($usr['estado']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small><?= formatearFecha($usr['fecha_registro'], 'corto') ?></small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="<?= URL_APP ?>/administrador/detalle-usuario?id=<?= $usr['id'] ?>"
                                                   class="btn btn-primary"
                                                   title="Ver detalles completos">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php if ($usr['estado'] === 'activo'): ?>
                                                    <button class="btn btn-warning" onclick="cambiarEstado(<?= $usr['id'] ?>, 'inactivo')" title="Desactivar">
                                                        <i class="fas fa-ban"></i>
                                                    </button>
                                                    <button class="btn btn-danger" onclick="cambiarEstado(<?= $usr['id'] ?>, 'bloqueado')" title="Bloquear">
                                                        <i class="fas fa-lock"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button class="btn btn-success" onclick="cambiarEstado(<?= $usr['id'] ?>, 'activo')" title="Activar">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <?php if ($usr['id'] != $usuario['id']): ?>
                                                    <button class="btn btn-danger" onclick="eliminarUsuario(<?= $usr['id'] ?>)" title="Eliminar">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/pie-admin.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function cambiarEstado(usuarioId, nuevoEstado) {
            const mensajes = {
                'activo': '¿Activar este usuario?',
                'inactivo': '¿Desactivar este usuario?',
                'bloqueado': '¿BLOQUEAR este usuario? No podrá acceder al sistema.'
            };
            
            if (!confirm(mensajes[nuevoEstado])) return;
            
            fetch('<?= URL_APP ?>/04_api/admin/cambiar-estado-usuario.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({usuario_id: usuarioId, estado: nuevoEstado})
            })
            .then(response => response.json())
            .then(data => {
                if (data.exito) {
                    alert(data.mensaje);
                    location.reload();
                } else {
                    alert(data.mensaje || 'Error al cambiar estado');
                }
            })
            .catch(error => alert('Error de conexión'));
        }

        function eliminarUsuario(usuarioId) {
            if (!confirm('⚠️ ADVERTENCIA: ¿Estás SEGURO de eliminar este usuario?\n\nEsta acción es PERMANENTE y eliminará todos sus datos.\n\n¿Continuar?')) {
                return;
            }
            
            fetch('<?= URL_APP ?>/04_api/admin/eliminar-usuario.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({usuario_id: usuarioId})
            })
            .then(response => response.json())
            .then(data => {
                if (data.exito) {
                    alert(data.mensaje);
                    location.reload();
                } else {
                    alert(data.mensaje || 'Error al eliminar');
                }
            })
            .catch(error => alert('Error de conexión'));
        }
    </script>
</body>
</html>