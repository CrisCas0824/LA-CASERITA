<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../Core/Env.php';
Env::load();

class MailHelper {
    public static function sendEmail($to, $subject, $body, $isHTML = true) {
        $host = Env::get('SMTP_HOST', 'smtp.gmail.com');
        $port = Env::int('SMTP_PORT', 587);
        $smtpUsername = Env::get('SMTP_USERNAME', '');
        $smtpPassword = Env::get('SMTP_PASSWORD', '');
        $encryption = Env::get('SMTP_ENCRYPTION', 'tls');
        $fromEmail = Env::get('SMTP_FROM_EMAIL', '');
        $fromName = Env::get('SMTP_FROM_NAME', 'Tienda La Caserita');

        // las credenciales SMTP viven SOLO en .env (SMTP_USERNAME /
        // SMTP_PASSWORD). Se eliminaron los fallbacks a Config/mail.php y a
        // la tabla configuracion_correo: la contrasena SMTP no debe guardarse
        // en la BD ni en archivos del repo. Si no hay credenciales en .env,
        // el envio por SMTP se omite y se usa el fallback mail() de PHP.
        if (empty($smtpUsername) || empty($smtpPassword)) {
            error_log('MailHelper: sin credenciales SMTP en .env; se omite SMTP.');
        }

        // Copia local opcional para desarrollo, fuera del document root.
        if (Env::bool('MAIL_BACKUP_ENABLED', false)) {
            $backupDir = trim((string)Env::get('MAIL_BACKUP_DIR', ''));
            if ($backupDir === '') {
                $backupDir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
                    . DIRECTORY_SEPARATOR . 'caserita_mail_outbox';
            }
            if (!is_dir($backupDir)) {
                @mkdir($backupDir, 0700, true);
            }
            $backupFile = $backupDir . DIRECTORY_SEPARATOR . 'email_'
                . date('Ymd_His') . '_' . bin2hex(random_bytes(3))
                . ($isHTML ? '.html' : '.txt');
            @file_put_contents($backupFile, "<!-- Para: $to | Asunto: $subject -->\n" . $body);
        }

        // Si tenemos credenciales SMTP, enviar por PHPMailer
        if (!empty($smtpUsername) && !empty($smtpPassword)) {
            $mail = new PHPMailer(true);
            try {
                $mail->SMTPDebug  = 0;
                $mail->isSMTP();
                $mail->Host       = $host;
                $mail->SMTPAuth   = true;
                $mail->Username   = $smtpUsername;
                $mail->Password   = $smtpPassword;
                $mail->SMTPSecure = ($encryption === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = $port;
                $mail->Timeout    = 10;

                $mail->setFrom($fromEmail ?: $smtpUsername, $fromName);
                $mail->addAddress($to);

                $mail->isHTML($isHTML);
                $mail->Subject = $subject;
                if ($isHTML) {
                    $body = self::incrustarImagenesLocales($mail, (string)$body);
                    $mail->AltBody = strip_tags($body);
                }
                $mail->Body    = $body;
                $mail->CharSet = 'UTF-8';

                return $mail->send();
            } catch (Exception $e) {
                error_log("Error enviando correo con PHPMailer: " . $mail->ErrorInfo . " (" . $e->getMessage() . ")");
                // Intentar fallback con mail() nativo
            }
        }

        // Fallback a mail() de PHP nativo si está disponible
        $headers = [
            'MIME-Version: 1.0',
            'From: ' . $fromName . ' <' . $fromEmail . '>',
            'Reply-To: ' . $fromEmail,
            'X-Mailer: PHP/' . phpversion()
        ];
        if ($isHTML) {
            $headers[] = 'Content-type: text/html; charset=UTF-8';
        } else {
            $headers[] = 'Content-type: text/plain; charset=UTF-8';
        }

        return @mail($to, $subject, $body, implode("\r\n", $headers));
    }

    /**
     * Incrusta imágenes locales (src relativo) como adjuntos inline CID
     * para que se visualicen en Gmail, Outlook y otros clientes de correo.
     */
    private static function incrustarImagenesLocales(PHPMailer $mail, string $html): string {
        $projectRoot = realpath(__DIR__ . '/..');
        if ($projectRoot === false) {
            return $html;
        }

        $fallbackLogo = realpath($projectRoot . DIRECTORY_SEPARATOR . 'Images' . DIRECTORY_SEPARATOR . 'logo.png');
        $cidsPorRuta = [];
        $contador = 0;

        return (string)preg_replace_callback(
            '/(<img\b[^>]*\bsrc=[\'"])([^\'"]+)([\'"])/i',
            function (array $m) use ($mail, $projectRoot, $fallbackLogo, &$cidsPorRuta, &$contador) {
                $src = trim($m[2]);
                if ($src === '' || preg_match('#^(?:https?:|cid:|data:|//)#i', $src)) {
                    return $m[0];
                }

                $sinQuery = preg_replace('/[?#].*$/', '', $src);
                $relPath = ltrim(rawurldecode((string)$sinQuery), '/\\');
                $absPath = realpath($projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath));

                if ($absPath === false || !str_starts_with($absPath, $projectRoot . DIRECTORY_SEPARATOR) || !is_file($absPath)) {
                    $absPath = ($fallbackLogo !== false && is_file($fallbackLogo)) ? $fallbackLogo : false;
                }

                if ($absPath === false) {
                    return $m[0];
                }

                if (!isset($cidsPorRuta[$absPath])) {
                    $contador++;
                    $cid = 'lc_img_' . $contador;
                    $mail->addEmbeddedImage($absPath, $cid, basename($absPath));
                    $cidsPorRuta[$absPath] = $cid;
                }

                return $m[1] . 'cid:' . $cidsPorRuta[$absPath] . $m[3];
            },
            $html
        );
    }
}
