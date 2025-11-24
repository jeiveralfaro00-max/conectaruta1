<?php
require_once __DIR__ . '/../../01_configuracion/config.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asistente en vivo - ConectaRuta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap');
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Manrope', sans-serif; background: #0b1024; color: #e5e9ff; }
        .wrap { max-width: 900px; margin: 24px auto; padding: 18px; }
        .card-chat { background: #0f1b3a; border: 1px solid rgba(255,255,255,0.08); border-radius: 18px; box-shadow: 0 14px 30px rgba(0,0,0,0.35); padding: 18px; }
        h1 { margin: 0 0 6px 0; color: #ffffff; }
        .subtitle { color: #c7d0ea; margin-bottom: 14px; }
        .chat-log { background: #11183a; border-radius: 12px; padding: 12px; min-height: 240px; max-height: 420px; overflow-y: auto; display: flex; flex-direction: column; gap: 10px; }
        .chat-bubble { padding: 10px 12px; border-radius: 12px; max-width: 90%; word-wrap: break-word; }
        .chat-user { align-self: flex-end; background: #4f6bff; color: white; }
        .chat-bot { align-self: flex-start; background: #1c254a; color: #e5e9ff; }
        textarea { width: 100%; min-height: 100px; border-radius: 12px; border: 1px solid #e2e8f0; padding: 12px; font-family: 'Manrope', sans-serif; }
        .actions { display: flex; gap: 10px; align-items: center; margin-top: 10px; flex-wrap: wrap; }
        .btn-primary { background: linear-gradient(135deg, #4f6bff 0%, #233b80 100%); color: white; border: none; border-radius: 12px; padding: 10px 14px; font-weight: 800; box-shadow: 0 8px 20px rgba(0,0,0,0.25); }
        .link { color: #a8b5ff; text-decoration: none; font-weight: 700; }
    </style>
</head>
<body>
    <div class="wrap">
        <div style="margin-bottom:12px;">
            <a class="link" href="<?= URL_APP ?>/landing">← Volver a la vista previa</a>
        </div>
        <div class="card-chat">
            <h1>Asistente en vivo</h1>
            <div class="subtitle">Conversa con el asistente de ConectaRuta sin perder el historial.</div>
            <div class="chat-log" id="chatLog"></div>
            <div class="actions">
                <textarea id="helpQuestion" placeholder="Escribe tu pregunta sobre rutas, pagos o soporte..."></textarea>
                <button id="helpSend" class="btn-primary">Enviar</button>
            </div>
        </div>
    </div>

    <script src="<?= URL_APP ?>/08_publico/js/ayuda.js"></script>
</body>
</html>
