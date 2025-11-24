<?php
require_once __DIR__ . '/../../01_configuracion/config.php';

if (estaLogueado()) {
    redirigirAPanelCorrecto();
    exit;
}

$token = $_GET['token'] ?? null;
$mostrarFormularioNuevo = !empty($token);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - ConectaRuta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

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
            background: linear-gradient(135deg, #4f46e5 0%, #667eea 50%, #764ba2 100%);
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, #4f46e5 0%, #667eea 50%, #764ba2 100%);
            z-index: -2;
        }

        .bg-recuperar {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -1;
            pointer-events: none;
        }

        .recuperar-shape {
            position: absolute;
            border-radius: 50%;
            filter: blur(40px);
            opacity: 0.3;
            animation: recuperar-float 22s infinite ease-in-out;
        }

        .recuperar-shape1 {
            width: 320px;
            height: 320px;
            background: #ff6b6b;
            top: -160px;
            left: -160px;
        }

        .recuperar-shape2 {
            width: 420px;
            height: 420px;
            background: #4ecdc4;
            bottom: -210px;
            right: -210px;
            animation-delay: 8s;
        }

        .recuperar-shape3 {
            width: 260px;
            height: 260px;
            background: #ffe66d;
            top: 35%;
            left: 65%;
            animation-delay: 14s;
        }

        @keyframes recuperar-float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            25% { transform: translate(100px, -90px) rotate(90deg); }
            50% { transform: translate(-90px, 100px) rotate(180deg); }
            75% { transform: translate(70px, 70px) rotate(270deg); }
        }

        .contenedor-recuperar {
            position: relative;
            z-index: 10;
            max-width: 600px;
            width: 100%;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.15);
            animation: recuperarSlideUp 0.8s cubic-bezier(0.4, 0, 0.2, 1);
            margin: 0 auto;
        }

        @keyframes recuperarSlideUp {
            from { opacity: 0; transform: translateY(30px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .recuperar-header {
            background: linear-gradient(135deg, #4f46e5 0%, #667eea 50%, #764ba2 100%);
            padding: 40px;
            text-align: center;
            color: white;
        }

        .icon-lock {
            font-size: 48px;
            margin-bottom: 16px;
            display: block;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .recuperar-title {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .recuperar-subtitle {
            font-size: 16px;
            opacity: 0.9;
        }

        .recuperar-body {
            padding: 40px;
        }

        .form-group-recuperar {
            margin-bottom: 24px;
        }

        .form-label-recuperar {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #4a5568;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control-recuperar {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            background: #f7fafc;
            transition: all 0.3s;
        }

        .form-control-recuperar:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
            outline: none;
            background: white;
        }

        .metodo-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 32px;
        }

        .metodo-card {
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            padding: 24px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #f7fafc;
        }

        .metodo-card:hover {
            border-color: #667eea;
            background: white;
            transform: translateY(-3px);
        }

        .metodo-card.selected {
            border-color: #667eea;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05), rgba(118, 75, 162, 0.05));
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.2);
        }

        .metodo-icon {
            font-size: 36px;
            margin-bottom: 12px;
        }

        .metodo-title {
            font-size: 16px;
            font-weight: 600;
            color: #2d3748;
        }

        .btn-recuperar {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-recuperar:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .back-link {
            text-align: center;
            margin-top: 24px;
        }

        .back-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .alert-recuperar {
            border-radius: 12px;
            border: none;
            padding: 16px;
            margin-bottom: 24px;
        }

        .alert-danger-recuperar {
            background: linear-gradient(135deg, #feb2b2 0%, #fc8181 100%);
            color: #742a2a;
        }

        .password-help {
            font-size: 13px;
            color: #718096;
            padding: 12px;
            background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
            border-radius: 8px;
            border-left: 3px solid #667eea;
            margin-bottom: 24px;
        }

        @media (max-width: 768px) {
            .contenedor-recuperar {
                width: 95%;
            }
            .recuperar-body {
                padding: 30px 20px;
            }
            .metodo-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="bg-recuperar">
        <div class="recuperar-shape recuperar-shape1"></div>
        <div class="recuperar-shape recuperar-shape2"></div>
        <div class="recuperar-shape recuperar-shape3"></div>
    </div>

    <div class="contenedor-recuperar">
        <?php if (!$mostrarFormularioNuevo): ?>
            <div class="recuperar-header">
                <i class="fas fa-lock icon-lock"></i>
                <div class="recuperar-title">¿Olvidaste tu contraseña?</div>
                <div class="recuperar-subtitle">No te preocupes, te ayudaremos a recuperarla</div>
            </div>

            <div class="recuperar-body">
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert-recuperar alert-danger-recuperar">
                        <?= htmlspecialchars($_GET['error']) ?>
                    </div>
                <?php endif; ?>

                <form action="<?= URL_APP ?>/procesar-recuperacion" method="POST">
                    <div style="margin-bottom: 32px;">
                        <label style="font-weight: 600; color: #2d3748; display: block; margin-bottom: 16px;">Selecciona cómo quieres recuperar tu cuenta:</label>
                        <div class="metodo-grid">
                            <div class="metodo-card selected" onclick="seleccionarMetodo('email')">
                                <i class="fas fa-envelope metodo-icon"></i>
                                <div class="metodo-title">Por Email</div>
                                <input type="radio" name="metodo" value="email" checked hidden>
                            </div>
                            <div class="metodo-card" onclick="seleccionarMetodo('sms')">
                                <i class="fas fa-mobile-alt metodo-icon"></i>
                                <div class="metodo-title">Por SMS</div>
                                <input type="radio" name="metodo" value="sms" hidden>
                            </div>
                        </div>
                    </div>

                    <div class="form-group-recuperar" id="campo_email">
                        <label class="form-label-recuperar">Email registrado</label>
                        <input type="email" name="email" class="form-control-recuperar"
                               placeholder="ejemplo@correo.com" required>
                    </div>

                    <div class="form-group-recuperar" id="campo_telefono" style="display: none;">
                        <label class="form-label-recuperar">Teléfono registrado</label>
                        <input type="tel" name="telefono" class="form-control-recuperar"
                               placeholder="3001234567" pattern="3[0-9]{9}">
                    </div>

                    <button type="submit" class="btn-recuperar">
                        <i class="fas fa-paper-plane"></i> Enviar código
                    </button>
                </form>

                <div class="back-link">
                    <a href="<?= URL_APP ?>/login">
                        <i class="fas fa-arrow-left"></i> Volver al login
                    </a>
                </div>
            </div>

        <?php else: ?>
            <div class="recuperar-header">
                <i class="fas fa-key icon-lock"></i>
                <div class="recuperar-title">Nueva Contraseña</div>
                <div class="recuperar-subtitle">Ingresa tu nueva contraseña segura</div>
            </div>

            <div class="recuperar-body">
                <form action="<?= URL_APP ?>/restablecer-password" method="POST">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                    <div class="form-group-recuperar">
                        <label class="form-label-recuperar">Nueva Contraseña</label>
                        <input type="password" name="nueva_password" class="form-control-recuperar"
                               placeholder="••••••••" minlength="8" required>
                    </div>

                    <div class="form-group-recuperar">
                        <label class="form-label-recuperar">Confirmar Contraseña</label>
                        <input type="password" name="confirmar_password" class="form-control-recuperar"
                               placeholder="••••••••" minlength="8" required>
                    </div>

                    <div class="password-help">
                        <strong>Requisitos de contraseña:</strong><br>
                        • Mínimo 8 caracteres<br>
                        • Combina letras y números
                    </div>

                    <button type="submit" class="btn-recuperar">
                        <i class="fas fa-check"></i> Cambiar Contraseña
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function seleccionarMetodo(metodo) {
            document.querySelectorAll('.metodo-card').forEach(el => {
                el.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            event.currentTarget.querySelector('input').checked = true;

            if (metodo === 'email') {
                document.getElementById('campo_email').style.display = 'block';
                document.getElementById('campo_telefono').style.display = 'none';
            } else {
                document.getElementById('campo_email').style.display = 'none';
                document.getElementById('campo_telefono').style.display = 'block';
            }
        }
    </script>
</body>
</html>