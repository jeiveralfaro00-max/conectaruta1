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
    <title>Iniciar Sesion - ConectaRuta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Manrope', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
            background: radial-gradient(circle at 20% 20%, rgba(70, 111, 255, 0.12), transparent 25%),
                        radial-gradient(circle at 80% 0%, rgba(14, 22, 58, 0.35), transparent 32%),
                        #0b1024;
        }
        .contenedor-login {
            position: relative;
            max-width: 980px;
            width: 100%;
            background: rgba(255, 255, 255, 0.96);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 16px 50px rgba(4, 9, 30, 0.4);
            display: grid;
            grid-template-columns: 1fr 1fr;
            animation: popIn 0.45s ease-out;
        }
        @keyframes popIn {
            from { opacity: 0; transform: translateY(24px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .panel-izquierdo {
            background: linear-gradient(160deg, #0f1b3a 0%, #162a52 100%);
            padding: 48px 40px;
            color: white;
            position: relative;
            overflow: hidden;
        }
        .panel-izquierdo::after {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 30% 20%, rgba(79,107,255,0.2), transparent 40%);
            pointer-events: none;
        }
        .logo { font-size: 32px; font-weight: 800; margin-bottom: 16px; letter-spacing: -0.5px; position: relative; z-index: 2; }
        .bullet-list { list-style: none; padding: 0; color: #e5e9ff; line-height: 1.6; position: relative; z-index: 2; }
        .bullet-list li { display: flex; align-items: center; gap: 10px; padding: 6px 0; position: relative; padding-left: 16px; }
        .bullet-list li::before { content: '\2022'; position: absolute; left: 0; top: 2px; color: #8fb3ff; font-size: 18px; line-height: 1; }
        .badge { display: inline-flex; padding: 6px 10px; border-radius: 999px; background: rgba(79,107,255,0.16); color: #a8b5ff; font-weight: 700; font-size: 12px; margin-bottom: 14px; }
        .panel-derecho { padding: 48px 44px; position: relative; animation: fadePanel 0.5s ease-out; }
        .panel-derecho h2 { font-weight: 800; color: #0f1b3a; margin-bottom: 6px; }
        .panel-derecho p.subtitle { color: #4a5568; margin-bottom: 18px; }
        .form-group { margin-bottom: 18px; position: relative; }
        .form-label { display: block; margin-bottom: 8px; font-weight: 700; color: #1f2a44; font-size: 14px; }
        .form-control { width: 100%; padding: 14px 16px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 15px; background: #f8fafc; transition: all 0.25s; }
        .form-control:focus { border-color: #4f6bff; box-shadow: 0 0 0 3px rgba(79, 107, 255, 0.16); outline: none; background: white; }
        .input-icon { position: absolute; right: 16px; top: 42px; color: #718096; }
        .btn-principal { width: 100%; padding: 15px; background: linear-gradient(135deg, #4f6bff 0%, #233b80 100%); border: none; border-radius: 12px; color: white; font-weight: 800; font-size: 16px; cursor: pointer; transition: all 0.2s; }
        .btn-principal:hover { transform: translateY(-1px); box-shadow: 0 8px 22px rgba(35, 59, 128, 0.35); }
        .checkbox-group { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .checkbox-group label { display: flex; align-items: center; gap: 8px; font-size: 14px; color: #4a5568; cursor: pointer; }
        .checkbox-group a { font-size: 14px; color: #4f6bff; text-decoration: none; font-weight: 700; }
        .alert { border-radius: 12px; border: none; padding: 14px; margin-bottom: 14px; }
        .register-link { text-align: center; margin-top: 14px; font-size: 14px; color: #4a5568; }
        .register-link a { color: #233b80; text-decoration: none; font-weight: 800; }
        .admin-access { margin-top: 16px; text-align: center; }
        .admin-login-btn { display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; background: #0f1b3a; color: white; border: none; border-radius: 12px; font-weight: 800; font-size: 14px; cursor: pointer; transition: all 0.2s; }
        .admin-login-btn:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(15, 27, 58, 0.35); }
        .icon-shield, .icon-enter, .icon-alert, .icon-check { width: 16px; height: 16px; fill: currentColor; flex-shrink: 0; }
        .alert svg { margin-right: 8px; }
        .test-users { margin-top: 16px; padding: 16px; background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%); border-radius: 12px; border: 1px solid #e2e8f0; font-size: 13px; }
        .google-btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; width: 100%; padding: 14px; border-radius: 12px; border: 2px solid #e2e8f0; background: white; color: #0f1b3a; font-weight: 800; transition: all 0.2s; text-decoration: none; }
        .google-btn:hover { box-shadow: 0 6px 18px rgba(4, 9, 30, 0.12); }
        .back-link { display: inline-block; margin-bottom: 10px; color: #233b80; font-weight: 700; text-decoration: none; }
        /* Modal */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.8); display: none; align-items: center; justify-content: center; z-index: 9999; backdrop-filter: blur(8px); }
        .modal-overlay.active { display: flex !important; }
        .modal-contenedor { background: white; border-radius: 20px; max-width: 440px; width: 90%; box-shadow: 0 18px 48px rgba(0, 0, 0, 0.25); animation: modalSlideIn 0.25s ease-out; }
        @keyframes modalSlideIn { from { opacity: 0; transform: translateY(-20px) scale(0.96); } to { opacity: 1; transform: translateY(0) scale(1); } }
        .modal-header { background: #0f1b3a; color: white; padding: 22px 28px; border-radius: 20px 20px 0 0; display: flex; justify-content: space-between; align-items: center; }
        .modal-header h3 { margin: 0; font-size: 20px; font-weight: 800; }
        .modal-cerrar { background: none; border: none; color: white; font-size: 26px; cursor: pointer; padding: 0; }
        .modal-body { padding: 26px; }
        .form-control-modal { width: 100%; padding: 12px 16px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 15px; background: #f7fafc; margin-bottom: 12px; }
        .form-control-modal:focus { border-color: #4f6bff; outline: none; background: white; }
        .btn-modal { width: 100%; padding: 12px; background: linear-gradient(135deg, #4f6bff 0%, #233b80 100%); border: none; border-radius: 12px; color: white; font-weight: 800; cursor: pointer; transition: all 0.2s; }
        .btn-modal:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(35, 59, 128, 0.35); }
        #errorAdmin { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: white; padding: 12px; border-radius: 8px; margin-bottom: 12px; font-size: 14px; display: none; }
        .info-admin { margin-top: 10px; padding: 10px; background: #f0f9ff; border-radius: 8px; font-size: 12px; color: #0066cc; }
        @keyframes fadePanel { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 900px) { .contenedor-login { grid-template-columns: 1fr; box-shadow: 0 8px 24px rgba(4, 9, 30, 0.25); } .panel-izquierdo { display: none; } .panel-derecho { padding: 36px 26px; } }
    </style>
</head>
<body>
    <div class="contenedor-login">
        <div class="panel-izquierdo">
            <div class="badge">Previo de la app</div>
            <div class="logo">ConectaRuta</div>
            <p style="font-size: 17px; margin-bottom: 20px; color: #d6ddff;">Viajes confiables entre ciudades con conductores verificados.</p>
            <ul class="bullet-list">
                <li><span>Encuentra conductores en tiempo real</span></li>
                <li><span>Viajes seguros y verificados</span></li>
                <li><span>Paga con Nequi, tarjeta o efectivo</span></li>
                <li><span>Calificaciones transparentes</span></li>
            </ul>
        </div>

        <div class="panel-derecho">
            <a class="back-link" href="<?= URL_APP ?>/landing">&larr; Volver a la vista previa</a>
            <h2>Bienvenido de nuevo</h2>
            <p class="subtitle">Inicia sesion para continuar</p>

            <?php if (isset($_GET['logout']) && $_GET['logout'] === 'success'): ?>
                <div class="alert alert-success">
                    <svg class="icon-check" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M9 16.17 4.83 12 3.42 13.41 9 19l12-12-1.41-1.41z"/>
                    </svg>
                    Sesion cerrada correctamente. Hasta pronto.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['logout']) && $_GET['logout'] === 'error'): ?>
                <div class="alert alert-danger">
                    <svg class="icon-alert" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M1 21h22L12 2 1 21Zm12-3h-2v-2h2v2Zm0-4h-2v-4h2v4Z"/>
                    </svg>
                    Error al cerrar sesion. Por favor, intenta nuevamente.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger">
                    <svg class="icon-alert" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm1 14h-2v-2h2v2Zm0-4h-2V6h2v6Z"/>
                    </svg>
                    <?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['mensaje'])): ?>
                <div class="alert alert-success">
                    <svg class="icon-check" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm-1.2 14.2-3.5-3.5 1.4-1.4 2.1 2.1 4.9-4.9 1.4 1.4-6.3 6.3Z"/>
                    </svg>
                    <?php echo htmlspecialchars($_GET['mensaje']); ?>
                </div>
            <?php endif; ?>

            <form action="<?= URL_APP ?>/procesar-login" method="POST">
                <div class="form-group">
                    <label class="form-label">Email o Telefono</label>
                    <input type="text" name="email" class="form-control"
                           placeholder="ejemplo@correo.com o 3001234567" required
                           value="<?php echo isset($_GET['email']) ? htmlspecialchars($_GET['email']) : ''; ?>">
                    <span class="input-icon">@</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Contrasena</label>
                    <input type="password" name="contrasena" class="form-control"
                           placeholder="********" required>
                    <span class="input-icon">*</span>
                </div>

                <div class="checkbox-group">
                    <label>
                        <input type="checkbox" name="recordar" id="recordar">
                        <span>Recordarme</span>
                    </label>
                    <a href="<?= URL_APP ?>/recuperar-contrasena">Olvidaste tu contrasena?</a>
                </div>

                <button type="submit" class="btn-principal">Iniciar Sesion</button>
            </form>

            <div style="margin: 14px 0;">
                <a href="<?= URL_APP ?>/login-google" class="google-btn">
                    <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google" style="width: 20px; height: 20px;">
                    Continuar con Google
                </a>
            </div>

            <div class="register-link">
                No tienes cuenta?
                <a href="<?php echo URL_APP; ?>/registro">Registrate gratis</a>
            </div>

            <div class="admin-access">
                <button type="button" class="admin-login-btn" onclick="mostrarModalAdmin()">
                    <svg class="icon-shield" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 2 4 5v6c0 4.1 2.8 7.8 7 9 4.2-1.2 7-4.9 7-9V5l-6.4-2.6a1 1 0 0 0-.6 0Z"/>
                    </svg>
                    Entrar como Admin
                </button>
            </div>

            <div class="test-users">
                <strong>Usuarios de prueba:</strong>
                <small>
                    Conductor: conductor@test.com / Conductor123<br>
                    Pasajero: pasajero@test.com / Pasajero123
                </small>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="modalAdmin">
        <div class="modal-contenedor">
            <div class="modal-header">
                <h3>Acceso Administrativo</h3>
                <button type="button" onclick="cerrarModalAdmin()" class="modal-cerrar">x</button>
            </div>
            <div class="modal-body">
                <p style="color: #4a5568; margin-bottom: 14px;">Ingresa la contrasena de administrador para continuar</p>
                <form id="formAdmin">
                    <input type="hidden" name="es_admin_modal" value="1">
                    <label class="form-label">Contrasena Admin</label>
                    <input type="password" name="contrasena" id="passwordAdmin" class="form-control-modal"
                           placeholder="********" required>
                    <button type="submit" class="btn-modal">
                        <svg class="icon-enter" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M10 7v3h5v4h-5v3l-5-5 5-5Zm9-5H9v2h10v16H9v2h10a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2Z"/>
                        </svg>
                        Acceder al Panel Admin
                    </button>
                </form>
                <div id="errorAdmin">
                    Contrasena incorrecta. Intenta nuevamente.
                </div>
                <div class="info-admin">
                    <strong>Ayuda:</strong> Usa la contrasena <strong>2007</strong> para acceder
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function mostrarModalAdmin() {
            document.getElementById('modalAdmin').classList.add('active');
            document.getElementById('passwordAdmin').focus();
        }

        function cerrarModalAdmin() {
            document.getElementById('modalAdmin').classList.remove('active');
            document.getElementById('passwordAdmin').value = '';
            document.getElementById('errorAdmin').style.display = 'none';
        }

        document.getElementById('formAdmin').addEventListener('submit', function(e) {
            e.preventDefault();

            const password = document.getElementById('passwordAdmin').value;

            if (password === '2007') {
                window.location.href = '<?= URL_APP ?>/login-admin?acceso_permitido=true';
            } else {
                document.getElementById('errorAdmin').style.display = 'block';
                document.getElementById('passwordAdmin').value = '';
                document.getElementById('passwordAdmin').focus();

                setTimeout(() => {
                    document.getElementById('errorAdmin').style.display = 'none';
                }, 3500);
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                cerrarModalAdmin();
            }
        });

        document.getElementById('modalAdmin').addEventListener('click', function(e) {
            if (e.target === this) {
                cerrarModalAdmin();
            }
        });
    </script>
</body>
</html>


