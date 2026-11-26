<?php

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

class Mailer
{
    public const KEYS = ['smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user', 'smtp_pass', 'mail_from_email', 'mail_from_name', 'mail_bcc'];

    public static function configured(): bool
    {
        return setting('smtp_host') !== '' && filter_var(self::fromEmail(), FILTER_VALIDATE_EMAIL) !== false;
    }

    private static function fromEmail(): string
    {
        return setting('mail_from_email') ?: setting('societe_email');
    }

    private static function load(): void
    {
        $dir = ROOT . '/vendor/PHPMailer/src/';
        require_once $dir . 'Exception.php';
        require_once $dir . 'PHPMailer.php';
        require_once $dir . 'SMTP.php';
    }

    /**
     * @param string[] $to
     * @param array<int,array{0:string,1:string}> $attachments [contenu binaire, nom de fichier]
     * @throws Exception en cas d'échec (message lisible)
     */
    public static function send(array $to, string $subject, string $html, array $attachments = [], ?string $replyTo = null): void
    {
        self::load();
        $mail = new PHPMailer(true);
        try {
            $mail->CharSet = 'UTF-8';
            $mail->setLanguage('fr', ROOT . '/vendor/PHPMailer/language/');
            $mail->isSMTP();
            $mail->Host = setting('smtp_host');
            $mail->Port = (int) (setting('smtp_port') ?: 587);
            $secure = setting('smtp_secure', 'tls');
            $mail->SMTPSecure = match ($secure) {
                'ssl' => PHPMailer::ENCRYPTION_SMTPS,
                'tls' => PHPMailer::ENCRYPTION_STARTTLS,
                default => '',
            };
            $mail->SMTPAutoTLS = $secure === 'tls';
            if (setting('smtp_user') !== '') {
                $mail->SMTPAuth = true;
                $mail->Username = setting('smtp_user');
                $mail->Password = setting('smtp_pass');
            }
            $mail->Timeout = 15;
            $mail->setFrom(self::fromEmail(), setting('mail_from_name') ?: setting('societe_nom'));
            if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $mail->addReplyTo($replyTo);
            }
            foreach ($to as $addr) {
                $mail->addAddress($addr);
            }
            if (filter_var(setting('mail_bcc'), FILTER_VALIDATE_EMAIL)) {
                $mail->addBCC(setting('mail_bcc'));
            }
            foreach ($attachments as [$content, $name]) {
                $mail->addStringAttachment($content, $name, PHPMailer::ENCODING_BASE64, PHPMailer::filenameToType($name));
            }
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = trim(html_entity_decode(strip_tags(preg_replace(['#</t[dh]>#i', '#<(br|/p|/tr|/h\d|/div)[^>]*>#i'], [' ', "\n"], $html)), ENT_QUOTES, 'UTF-8'));
            $mail->send();
        } catch (MailException $e) {
            throw new Exception($mail->ErrorInfo ?: $e->getMessage());
        }
    }
}
