<?php
namespace Utils;

use Core\Config;
use Exception;
use Validators\EmailValidator;

/**
 * Email Sender
 *
 * Utility class for sending emails via SMTP
 */
class EmailSender
{
    /**
     * Configuration
     *
     * @var array
     */
    protected $config;

    /**
     * Constructor
     */
    public function __construct()
    {
        // Récupérer la configuration email depuis app.email au lieu de 'email' directement
        $this->config = Config::get('app.email', []);

        // Vérifier que la configuration est bien chargée
        if (empty($this->config)) {
            error_log('EmailSender: No email configuration found in app.email');

            // Configuration de fallback basée sur les variables d'environnement
            $this->config = [
                    'from_name' => Config::env('MAIL_FROM_NAME', 'Architect Portfolio CMS'),
                    'from_email' => Config::env('MAIL_FROM_ADDRESS', 'noreply@example.com'),
                    'smtp' => [
                            'host' => Config::env('MAIL_HOST', 'localhost'),
                            'port' => Config::env('MAIL_PORT', '25'),
                            'encryption' => Config::env('MAIL_ENCRYPTION', ''),
                            'username' => Config::env('MAIL_USERNAME', ''),
                            'password' => Config::env('MAIL_PASSWORD', ''),
                    ],
                    'debug' => Config::env('APP_ENV', 'prod') === 'dev',
            ];
        }

        // Debug: afficher la configuration chargée
        error_log('EmailSender config: ' . print_r($this->config, true));
    }

    /**
     * Send a login token email
     *
     * @param string $email Recipient email
     * @param string $token Authentication token
     * @return bool Whether the email was sent successfully
     */
    public function sendLoginToken($email, $token)
    {
        // Build the login URL with token
        $baseUrl = Config::get('app.url', 'http://localhost');
        $loginUrl = $baseUrl . '/auth/verify/' . $token;

        // Build the email content
        $emailContent = $this->buildLoginEmail($token, $loginUrl);

        // Send the email
        $subject = 'Votre lien de connexion - ' . Config::get('app.name', 'Portfolio CMS');
        return $this->send($email, $subject, $emailContent['html'], $emailContent['text']);
    }

    /**
     * Send an email
     *
     * @param string $to Recipient email
     * @param string $subject Email subject
     * @param string $htmlBody HTML body
     * @param string $textBody Plain text body
     * @return bool Whether the email was sent successfully
     */
    protected function send($to, $subject, $htmlBody, $textBody)
    {
        // Vérifier que la configuration est disponible
        if (empty($this->config)) {
            $this->logError("Email configuration not available");
            return false;
        }

        // Validate and sanitize email
        $to = EmailValidator::validateAndSanitize($to);
        if (!$to) {
            $this->logError("Invalid email address: $to");
            return false;
        }

        // Check for header injection attempts
        if (EmailValidator::containsHeaderInjection($to) ||
                EmailValidator::containsHeaderInjection($subject)) {
            $this->logError("Potential header injection attempt detected");
            return false;
        }

        // Configure SMTP for smtp4dev
        $this->configureSmtp4dev();

        try {
            // Email headers simples pour smtp4dev
            $fromName = $this->config['from_name'] ?? 'Portfolio CMS';
            $fromEmail = $this->config['from_email'] ?? 'noreply@localhost';

            $headers = [
                    'MIME-Version: 1.0',
                    'Content-Type: text/html; charset=UTF-8',
                    'From: ' . $fromName . ' <' . $fromEmail . '>',
                    'Reply-To: ' . $fromEmail,
                    'X-Mailer: PHP/' . phpversion()
            ];

            // Logging pour debug
            error_log("EmailSender: Attempting to send email to $to");
            error_log("EmailSender: Subject: $subject");
            error_log("EmailSender: From: $fromName <$fromEmail>");

            if (isset($this->config['smtp'])) {
                error_log("EmailSender: SMTP Config: " . ($this->config['smtp']['host'] ?? 'localhost') . ':' . ($this->config['smtp']['port'] ?? '25'));
            }

            // Send the email
            $success = mail($to, $subject, $htmlBody, implode("\r\n", $headers));

            if (!$success) {
                $this->logError("Failed to send email to $to - mail() returned false");
                // Afficher l'erreur PHP
                $error = error_get_last();
                if ($error) {
                    $this->logError("PHP Error: " . $error['message']);
                }
                return false;
            }

            $this->logError("Email sent successfully to $to");
            return true;

        } catch (Exception $e) {
            $this->logError("Error sending email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Configure SMTP settings for smtp4dev
     */
    private function configureSmtp4dev()
    {
        // Vérifier que la configuration SMTP existe
        if (!isset($this->config['smtp'])) {
            error_log("EmailSender: No SMTP configuration found, using defaults");
            $this->config['smtp'] = [
                    'host' => 'localhost',
                    'port' => '25',
            ];
        }

        // Configuration Windows/smtp4dev
        ini_set('SMTP', $this->config['smtp']['host'] ?? 'localhost');
        ini_set('smtp_port', $this->config['smtp']['port'] ?? '25');
        ini_set('sendmail_from', $this->config['from_email'] ?? 'noreply@localhost');

        // Debug
        error_log("EmailSender: Configured SMTP - Host: " . ini_get('SMTP') . ", Port: " . ini_get('smtp_port') . ", From: " . ini_get('sendmail_from'));
    }

    /**
     * Build the login email content
     *
     * @param string $token Authentication token
     * @param string $loginUrl Login URL with token
     * @return array Array with 'html' and 'text' keys
     */
    private function buildLoginEmail($token, $loginUrl)
    {
        $appName = Config::get('app.name', 'Portfolio CMS');

        $html = "
        <html>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
            <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
                <h1 style='color: #2c3e50;'>Connexion à $appName</h1>
                <p>Bonjour,</p>
                <p>Vous avez demandé un lien de connexion pour accéder à votre compte.</p>
                <p style='margin: 30px 0;'>
                    <a href='$loginUrl' style='background-color: #3498db; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; display: inline-block;'>
                        Se connecter
                    </a>
                </p>
                <p><strong>Ce lien expirera dans 24 heures.</strong></p>
                <p>Si vous n'avez pas demandé cette connexion, vous pouvez ignorer cet email en toute sécurité.</p>
                <hr style='margin: 30px 0; border: none; border-top: 1px solid #eee;'>
                <p style='color: #666; font-size: 12px;'>
                    $appName<br>
                    Ceci est un email automatique, merci de ne pas répondre.
                </p>
            </div>
        </body>
        </html>";

        $text = "Connexion à $appName\n\n" .
                "Bonjour,\n\n" .
                "Vous avez demandé un lien de connexion pour accéder à votre compte.\n\n" .
                "Cliquez sur le lien suivant pour vous connecter :\n" .
                "$loginUrl\n\n" .
                "Ce lien expirera dans 24 heures.\n\n" .
                "Si vous n'avez pas demandé cette connexion, vous pouvez ignorer cet email en toute sécurité.\n\n" .
                "$appName\n" .
                "Ceci est un email automatique, merci de ne pas répondre.";

        return [
                'html' => $html,
                'text' => $text
        ];
    }

    /**
     * Log an error message
     *
     * @param string $message Error message
     */
    private function logError($message)
    {
        error_log("EmailSender: $message");
    }
}