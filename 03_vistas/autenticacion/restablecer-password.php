<?php
require_once __DIR__ . '/../../01_configuracion/config.php';

if (estaLogueado()) {
    redirigirAPanelCorrecto();
    exit;
}

$token = $_GET['token'] ?? '';
if (empty($token)) {
    header('Location: ' . URL_APP . '/recuperar-contrasena?error=Token no válido');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña - ConectaRuta</title>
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

        .bg-restablecer {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -1;
            pointer-events: none;
        }

        .restablecer-shape {
            position: absolute;
            border-radius: 50%;
            filter: blur(40px);
            opacity: 0.3;
            animation: restablecer-float 25s infinite ease-in-out;
        }

        .restablecer-shape1 {
            width: 380px;
            height: 380px;
            background: #4f46e5;
            top: -190px;
            left: -190px;
        }

        .restablecer-shape2 {
            width: 420px;
            height: 420px;
            background: #667eea;
            bottom: -210px;
            right: -210px;
            animation-delay: 8s;
        }

        .restablecer-shape3 {
            width: 320px;
            height: 320px;
            background: #764ba2;
            top: 45%;
            left: 65%;
            animation-delay: 16s;
        }

        @keyframes restablecer-float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            25% { transform: translate(150px, -120px) rotate(90deg); }
            50% { transform: translate(-120px, 150px) rotate(180deg); }
            75% { transform: translate(100px, 100px) rotate(270deg); }
        }

        .contenedor-restablecer {
            position: relative;
            z-index: 10;
            max-width: 600px;
            width: 100%;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.15);
            animation: restablecerSlideUp 0.6s ease-out;
            margin: 0 auto;
        }

        @keyframes restablecerSlideUp {
            from { opacity: 0; transform: translateY(30px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .restablecer-header {
            background: linear-gradient(135deg, #4f46e5 0%, #667eea 50%, #764ba2 100%);
            padding: 50px 40px;
            text-align: center;
            color: white;
        }

        .restablecer-icon {
            font-size: 72px;
            margin-bottom: 20px;
            display: block;
            animation: success-pulse 2s infinite;
        }

        @keyframes success-pulse {
            0%, 100% { transform: scale(1); opacity: 0.9; }
            50% { transform: scale(1.05); opacity: 1; }
        }

        .restablecer-title {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 12px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .restablecer-subtitle {
            font-size: 18px;
            opacity: 0.9;
            line-height: 1.5;
        }

        .restablecer-body {
            padding: 50px 40px;
        }

        .form-group-restablecer {
            margin-bottom: 28px;
            position: relative;
        }

        .form-label-restablecer {
            display: block;
            margin-bottom: 12px;
            font-weight: 600;
            color: #4a5568;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control-restablecer {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            font-size: 16px;
            transition: all 0.3s;
            background: #f7fafc;
        }

        .form-control-restablecer:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
            outline: none;
            background: white;
            transform: translateY(-3px);
        }

        .password-strength {
            margin-top: 12px;
            padding: 16px;
            background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
            border-radius: 12px;
            border-left: 3px solid #4f46e5;
        }

        .strength-title {
            font-size: 14px;
            font-weight: 600;
            color: #4f46e5;
            margin-bottom: 8px;
        }

        .btn-restablecer {
            width: 100%;
            padding: 18px 24px;
            background: linear-gradient(135deg, #4f46e5 0%, #667eea 50%, #764ba2 100%);
            border: none;
            border-radius: 16px;
            color: white;
            font-weight: 700;
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .btn-restablecer:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(79, 70, 229, 0.4);
        }

        .security-tips {
            margin-top: 32px;
            padding: 24px;
            background: linear-gradient(135deg, #f0fdf4 0%, #e0f2fe 100%);
            border-radius: 16px;
            border-left: 4px solid #4f46e5;
        }

        .tips-title {
            font-size: 16px;
            font-weight: 600;
            color: #4f46e5;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .tips-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .tips-list li {
            padding: 8px 0;
            font-size: 14px;
            color: #4a5568;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .tips-list li::before {
            content: "✓";
            color: #4f46e5;
            font-weight: 600;
            font-size: 16px;
        }

        .back-link {
            text-align: center;
            margin-top: 32px;
        }

        .back-link a {
            color: #4f46e5;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .contenedor-restablecer {
                width: 95%;
            }
            .restablecer-header {
                padding: 40px 20px;
            }
            .restablecer-body {
                padding: 40px 20px;
            }
            .restablecer-title {
                font-size: 28px;
            }
            .restablecer-icon {
                font-size: 60px;
            }
        }
    </style>
</head>
<body>
    <div class="bg-restablecer">
        <div class="restablecer-shape restablecer-shape1"></div>
        <div class="restablecer-shape restablecer-shape2"></div>
        <div class="restablecer-shape restablecer-shape3"></div>
    </div>

    <div class="contenedor-restablecer">
        <div class="restablecer-header">
            <i class="fas fa-check-circle restablecer-icon"></i>
            <div class="restablecer-title">Verificación Exitosa</div>
            <div class="restablecer-subtitle">Tu código ha sido verificado correctamente</div>
        </div>

        <div class="restablecer-body">
            <form action="<?= URL_APP ?>/restablecer-password" method="POST" id="formRestablecer">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                <div class="form-group-restablecer">
                    <label class="form-label-restablecer">Nueva Contraseña</label>
                    <input type="password" name="nueva_password" class="form-control-restablecer"
                           placeholder="Ingresa tu nueva contraseña" minlength="8" required id="nueva_password">
                </div>

                <div class="form-group-restablecer">
                    <label class="form-label-restablecer">Confirmar Contraseña</label>
                    <input type="password" name="confirmar_password" class="form-control-restablecer"
                           placeholder="Confirma tu nueva contraseña" minlength="8" required id="confirmar_password">
                </div>

                <div class="password-strength">
                    <div class="strength-title">
                        <i class="fas fa-shield-alt"></i> Requisitos de contraseña
                    </div>
                    • Mínimo 8 caracteres<br>
                    • Combina letras mayúsculas, minúsculas y números<br>
                    • Evita información personal
                </div>

                <button type="submit" class="btn-restablecer">
                    <i class="fas fa-key"></i> Restablecer Contraseña
                </button>
            </form>

            <div class="security-tips">
                <div class="tips-title">
                    <i class="fas fa-lightbulb"></i> Recomendaciones de seguridad
                </div>
                <ul class="tips-list">
                    <li>Usa al menos 8 caracteres</li>
                    <li>Combina letras mayúsculas, minúsculas y números</li>
                    <li>Incluye caracteres especiales (!@#$%^&*)</li>
                    <li>Evita información personal (nombre, fecha, etc.)</li>
                    <li>No uses la misma contraseña en otros sitios</li>
                </ul>
            </div>

            <div class="back-link">
                <a href="<?= URL_APP ?>/login">
                    <i class="fas fa-arrow-left"></i> Volver al inicio de sesión
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const form = document.getElementById('formRestablecer');
        const pass1 = document.getElementById('nueva_password');
        const pass2 = document.getElementById('confirmar_password');

        form.addEventListener('submit', (e) => {
            if (pass1.value !== pass2.value) {
                e.preventDefault();
                alert('Las contraseñas no coinciden');
                pass2.focus();
            }
        });
    </script>
</body>
</html>