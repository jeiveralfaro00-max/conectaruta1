<?php
require_once __DIR__ . '/../../01_configuracion/config.php';

if (estaLogueado()) {
    redirigirAPanelCorrecto();
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrativo - ConectaRuta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            overflow-y: scroll;
        }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
        }

        /* FONDO FIJO */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            z-index: -2;
        }

        .bg-admin {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -1;
            pointer-events: none;
        }

        .admin-shape {
            position: absolute;
            border-radius: 50%;
            filter: blur(60px);
            opacity: 0.2;
            animation: premium-float 25s infinite ease-in-out;
        }

        .admin-shape1 {
            width: 400px;
            height: 400px;
            background: linear-gradient(45deg, #FFD700, #FFA500);
            top: -200px;
            left: -200px;
            animation-delay: 0s;
        }

        .admin-shape2 {
            width: 500px;
            height: 500px;
            background: linear-gradient(45deg, #4169E1, #1E90FF);
            bottom: -250px;
            right: -250px;
            animation-delay: 8s;
        }

        .admin-shape3 {
            width: 300px;
            height: 300px;
            background: linear-gradient(45deg, #8A2BE2, #9370DB);
            top: 50%;
            left: 50%;
            animation-delay: 15s;
        }

        @keyframes premium-float {
            0%, 100% { transform: translate(0, 0) rotate(0deg) scale(1); }
            25% { transform: translate(150px, -100px) rotate(90deg) scale(1.1); }
            50% { transform: translate(-100px, 150px) rotate(180deg) scale(0.9); }
            75% { transform: translate(100px, 100px) rotate(270deg) scale(1.05); }
        }

        .admin-container {
            position: relative;
            z-index: 10;
            max-width: 1200px;
            width: 100%;
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(30px);
            border-radius: 32px;
            overflow: hidden;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.4);
            display: grid;
            grid-template-columns: 1fr 1fr;
            animation: adminSlideUp 0.8s cubic-bezier(0.4, 0, 0.2, 1);
            margin: 0 auto;
        }

        @keyframes adminSlideUp {
            from { opacity: 0; transform: translateY(50px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .admin-left {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            padding: 80px 50px;
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .admin-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #FFD700, #FFA500);
            color: #1a1a2e;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 24px;
            text-transform: uppercase;
            letter-spacing: 1px;
            width: fit-content;
        }

        .admin-logo {
            font-size: 42px;
            font-weight: 800;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #FFD700, #FFFFFF);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .admin-subtitle {
            font-size: 18px;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 40px;
            font-weight: 400;
        }

        .admin-features {
            list-style: none;
            padding: 0;
        }

        .admin-features li {
            padding: 16px 0;
            display: flex;
            align-items: center;
            gap: 16px;
            font-size: 15px;
            color: rgba(255, 255, 255, 0.9);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .admin-features li:hover {
            color: #FFD700;
            transform: translateX(8px);
        }

        .admin-features .icon {
            font-size: 20px;
            width: 32px;
            height: 32px;
            background: rgba(255, 215, 0, 0.1);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .admin-right {
            padding: 80px 60px;
            background: rgba(255, 255, 255, 0.95);
        }

        .admin-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .admin-header h2 {
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 8px;
            font-size: 32px;
        }

        .admin-header p {
            color: #64748b;
            font-size: 16px;
        }

        .admin-form {
            max-width: 400px;
            margin: 0 auto;
        }

        .form-group-admin {
            margin-bottom: 28px;
            position: relative;
        }

        .form-label-admin {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #334155;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control-admin {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            font-size: 15px;
            transition: all 0.4s;
            background: #f8fafc;
        }

        .form-control-admin:focus {
            border-color: #1a1a2e;
            box-shadow: 0 0 0 4px rgba(26, 26, 46, 0.1);
            outline: none;
            background: white;
            transform: translateY(-3px);
        }

        .input-icon-admin {
            position: absolute;
            right: 20px;
            top: 48px;
            color: #64748b;
            font-size: 18px;
        }

        .admin-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }

        .admin-checkbox {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            color: #64748b;
            cursor: pointer;
        }

        .admin-checkbox input[type="checkbox"] {
            width: 20px;
            height: 20px;
            accent-color: #1a1a2e;
        }

        .admin-forgot {
            font-size: 14px;
            color: #1a1a2e;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .admin-forgot:hover {
            color: #4169E1;
            text-decoration: underline;
        }

        .btn-admin {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            border: none;
            border-radius: 16px;
            color: white;
            font-weight: 700;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.4s;
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 10px 30px rgba(26, 26, 46, 0.3);
        }

        .btn-admin::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
            transition: left 0.6s;
        }

        .btn-admin:hover::before {
            left: 100%;
        }

        .btn-admin:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(26, 26, 46, 0.4);
        }

        .admin-back {
            text-align: center;
            margin-top: 32px;
            padding-top: 32px;
            border-top: 1px solid #e2e8f0;
        }

        .admin-back a {
            color: #64748b;
            text-decoration: none;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .admin-back a:hover {
            color: #1a1a2e;
            transform: translateX(-5px);
        }

        .alert-admin {
            border-radius: 16px;
            border: none;
            padding: 20px;
            margin-bottom: 32px;
            font-weight: 500;
        }

        .alert-danger-admin {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: white;
        }

        .alert-success-admin {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
        }

        .admin-security {
            margin-top: 24px;
            padding: 20px;
            background: linear-gradient(135deg, #fef3c7 0%, #fed7aa 100%);
            border-radius: 12px;
            border-left: 4px solid #f59e0b;
            font-size: 13px;
        }

        .admin-security strong {
            color: #92400e;
            display: block;
            margin-bottom: 8px;
        }

        .admin-security small {
            color: #78350f;
            line-height: 1.6;
        }

        @media (max-width: 768px) {
            .admin-container {
                grid-template-columns: 1fr;
            }
            .admin-left {
                display: none;
            }
            .admin-right {
                padding: 50px 30px;
            }
            .admin-header h2 {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <div class="bg-admin">
        <div class="admin-shape admin-shape1"></div>
        <div class="admin-shape admin-shape2"></div>
        <div class="admin-shape admin-shape3"></div>
    </div>

    <div class="admin-container">
        <div class="admin-left">
            <div class="admin-badge">
                <span>🛡️</span>
                <span>Panel Administrativo</span>
            </div>
            <div class="admin-logo">ConectaRuta Admin</div>
            <div class="admin-subtitle">Gestión integral del sistema de transporte</div>
            <ul class="admin-features">
                <li>
                    <div class="icon">👥</div>
                    <span>Gestión de usuarios y conductores</span>
                </li>
                <li>
                    <div class="icon">🚗</div>
                    <span>Control de flota y viajes</span>
                </li>
                <li>
                    <div class="icon">📊</div>
                    <span>Análisis y reportes en tiempo real</span>
                </li>
                <li>
                    <div class="icon">💰</div>
                    <span>Administración financiera</span>
                </li>
                <li>
                    <div class="icon">🔔</div>
                    <span>Sistema de notificaciones</span>
                </li>
                <li>
                    <div class="icon">⚙️</div>
                    <span>Configuración del sistema</span>
                </li>
            </ul>
        </div>

        <div class="admin-right">
            <div class="admin-header">
                <h2>Acceso Administrativo</h2>
                <p>Ingrese sus credenciales de administrador</p>
            </div>

            <?php if (isset($_GET['acceso_permitido'])): ?>
                <div class="alert-admin alert-success-admin">
                    <i class="fas fa-check-circle"></i>
                    Acceso administrativo permitido. Por favor, ingresa tus credenciales de administrador.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['logout']) && $_GET['logout'] === 'success'): ?>
                <div class="alert-admin alert-success-admin">
                    <i class="fas fa-sign-out-alt"></i>
                    Sesión administrativa cerrada correctamente. Hasta pronto.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['logout']) && $_GET['logout'] === 'error'): ?>
                <div class="alert-admin alert-danger-admin">
                    <i class="fas fa-exclamation-triangle"></i>
                    Error al cerrar sesión. Por favor, intenta nuevamente.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert-admin alert-danger-admin">
                    <?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['mensaje'])): ?>
                <div class="alert-admin alert-success-admin">
                    <?php echo htmlspecialchars($_GET['mensaje']); ?>
                </div>
            <?php endif; ?>

            <form class="admin-form" action="<?= URL_APP ?>/procesar-login-admin" method="POST">
                <div class="form-group-admin">
                    <label class="form-label-admin">Email Administrativo</label>
                    <input type="email" name="email" class="form-control-admin"
                           placeholder="admin@conectaruta.com" required
                           value="<?php echo isset($_GET['email']) ? htmlspecialchars($_GET['email']) : ''; ?>">
                    <span class="input-icon-admin">📧</span>
                </div>

                <div class="form-group-admin">
                    <label class="form-label-admin">Contraseña</label>
                    <input type="password" name="contrasena" class="form-control-admin"
                           placeholder="••••••••" required>
                    <span class="input-icon-admin">🔒</span>
                </div>

                <div class="admin-options">
                    <label class="admin-checkbox">
                        <input type="checkbox" name="recordar" id="recordar-admin">
                        <span>Mantener sesión activa</span>
                    </label>
                    <a href="<?= URL_APP ?>/recuperar-contrasena" class="admin-forgot">¿Problemas de acceso?</a>
                </div>

                <button type="submit" class="btn-admin">Ingresar al Panel</button>
            </form>

            <div class="admin-security">
                <strong>🔐 Zona Segura</strong>
                <small>
                    Esta es un área restringida del sistema. Solo personal autorizado tiene acceso.
                    Todas las acciones son monitoreadas y registradas para fines de seguridad.
                </small>
            </div>

            <div class="admin-back">
                <a href="<?= URL_APP ?>/login">
                    <span>←</span>
                    <span>Volver al login de usuarios</span>
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>