<?php
require_once __DIR__ . '/../01_configuracion/config.php';

/**
 * enviarEmail
 * Intenta enviar con mail() y registra resultado.
 * En desarrollo, además guarda un archivo .eml para depuración.
 */
function enviarEmail($para, $asunto, $contenido, $opciones = []) {
    try {
        $para = trim($para);
        if (!filter_var($para, FILTER_VALIDATE_EMAIL)) {
            registrarLog("Email inválido: $para", 'advertencia');
            return false;
        }

        $from = $opciones['from'] ?? ('no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $replyTo = $opciones['replyTo'] ?? $from;
        $headers = [];
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-type: text/plain; charset=utf-8';
        $headers[] = 'From: ' . $from;
        $headers[] = 'Reply-To: ' . $replyTo;
        $headers[] = 'X-Mailer: PHP/' . phpversion();
        $headerStr = implode("\r\n", $headers);

        $ok = @mail($para, $asunto, $contenido, $headerStr);
        registrarLog(($ok ? 'Email enviado' : 'Fallo al enviar email') . ": $para | $asunto", $ok ? 'info' : 'error');

        // En desarrollo, guardar .eml para validar contenido y enlace
        if (defined('ENTORNO') && ENTORNO === 'desarrollo') {
            $dir = RUTA_SUBIDAS . 'emails/';
            if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
            $filename = $dir . date('Ymd_His') . '_' . preg_replace('/[^a-z0-9]+/i', '-', substr($asunto, 0, 30)) . '.eml';
            $eml = "To: $para\r\nSubject: $asunto\r\n$headerStr\r\n\r\n$contenido";
            @file_put_contents($filename, $eml);
            registrarLog("Email guardado en: $filename", 'info');
        }

        return (bool)$ok;
    } catch (Exception $e) {
        registrarLog('Error enviarEmail: ' . $e->getMessage(), 'error');
        return false;
    }
}
?>