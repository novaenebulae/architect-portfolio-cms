<?php
namespace Utils;

use Core\Config;
use Exception;

/**
 * Email Sender
 * 
 * Utility class for sending emails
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
        $this->config = Config::get('email');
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
        $baseUrl = Config::get('url');
        $loginUrl = $baseUrl . '/auth/verify/' . $token;
        
        // Build the email content
        $emailContent = $this->buildLoginEmail($token, $loginUrl);
        
        // Send the email
        $subject = 'Your Login Link - ' . Config::get('name');
        return $this->send($email, $subject, $emailContent['html'], $emailContent['text']);
    }
    
    /**
     * Build the login email content
     *
     * @param string $token Authentication token
     * @param string $loginUrl Login URL with token
     * @return array Array with 'html' and 'text' versions of the email
     */
    public function buildLoginEmail($token, $loginUrl)
    {
        // Check if the email template exists
        $templatePath = __DIR__ . '/../Views/emails/login-token.php';
        
        if (file_exists($templatePath)) {
            // Use the template if it exists
            ob_start();
            include $templatePath;
            $html = ob_get_clean();
        } else {
            // Fallback to a simple HTML email
            $html = $this->getDefaultLoginEmailHtml($token, $loginUrl);
        }
        
        // Create plain text version
        $text = $this->getDefaultLoginEmailText($token, $loginUrl);
        
        return [
            'html' => $html,
            'text' => $text
        ];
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
        // Validate email
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->logError("Invalid email address: $to");
            return false;
        }
        
        try {
            // Set up email headers
            $headers = [
                'MIME-Version: 1.0',
                'Content-type: text/html; charset=UTF-8',
                'From: ' . $this->config['from_name'] . ' <' . $this->config['from_email'] . '>',
                'Reply-To: ' . $this->config['from_email'],
                'X-Mailer: PHP/' . phpversion()
            ];
            
            // In a production environment, we would use PHPMailer or similar library
            // For this implementation, we'll use the native mail() function
            
            // Add a boundary for multipart emails
            $boundary = md5(time());
            $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
            
            // Build the multipart message
            $message = '';
            
            // Plain text part
            $message .= '--' . $boundary . "\r\n";
            $message .= 'Content-Type: text/plain; charset=UTF-8' . "\r\n";
            $message .= 'Content-Transfer-Encoding: 8bit' . "\r\n\r\n";
            $message .= $textBody . "\r\n\r\n";
            
            // HTML part
            $message .= '--' . $boundary . "\r\n";
            $message .= 'Content-Type: text/html; charset=UTF-8' . "\r\n";
            $message .= 'Content-Transfer-Encoding: 8bit' . "\r\n\r\n";
            $message .= $htmlBody . "\r\n\r\n";
            
            // End boundary
            $message .= '--' . $boundary . '--';
            
            // Send the email
            $success = mail($to, $subject, $message, implode("\r\n", $headers));
            
            if (!$success) {
                $this->logError("Failed to send email to $to");
                return false;
            }
            
            return true;
        } catch (Exception $e) {
            $this->logError("Error sending email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get the default HTML email template for login
     *
     * @param string $token Authentication token
     * @param string $loginUrl Login URL with token
     * @return string HTML email content
     */
    protected function getDefaultLoginEmailHtml($token, $loginUrl)
    {
        $appName = Config::get('name');
        $expiryHours = Config::get('security.token_lifetime') / 3600;
        
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Login Link</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .logo {
            text-align: center;
            margin-bottom: 20px;
        }
        .button {
            display: inline-block;
            background-color: #4CAF50;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 4px;
            margin: 20px 0;
        }
        .footer {
            margin-top: 30px;
            font-size: 12px;
            color: #777;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
    </style>
</head>
<body>
    <div class="logo">
        <h2>Cabinet Besch da Costa</h2>
    </div>
    
    <p>Bonjour,</p>
    
    <p>Vous avez demandé un lien de connexion pour accéder à l'interface d'administration du portfolio du Cabinet Besch da Costa.</p>
    
    <p>Cliquez sur le bouton ci-dessous pour vous connecter :</p>
    
    <p><a href="$loginUrl" class="button">Se connecter</a></p>
    
    <p>Ou copiez et collez ce lien dans votre navigateur :</p>
    
    <p><a href="$loginUrl">$loginUrl</a></p>
    
    <p><strong>Important :</strong> Ce lien expirera dans $expiryHours heures.</p>
    
    <p>Si vous n'avez pas demandé ce lien, vous pouvez ignorer cet email.</p>
    
    <div class="footer">
        <p>Cet email a été envoyé automatiquement par $appName. Merci de ne pas y répondre.</p>
    </div>
</body>
</html>
HTML;
    }
    
    /**
     * Get the default plain text email template for login
     *
     * @param string $token Authentication token
     * @param string $loginUrl Login URL with token
     * @return string Plain text email content
     */
    protected function getDefaultLoginEmailText($token, $loginUrl)
    {
        $appName = Config::get('name');
        $expiryHours = Config::get('security.token_lifetime') / 3600;
        
        return <<<TEXT
Bonjour,

Vous avez demandé un lien de connexion pour accéder à l'interface d'administration du portfolio du Cabinet Besch da Costa.

Pour vous connecter, veuillez copier et coller ce lien dans votre navigateur :
$loginUrl

Important : Ce lien expirera dans $expiryHours heures.

Si vous n'avez pas demandé ce lien, vous pouvez ignorer cet email.

Cet email a été envoyé automatiquement par $appName. Merci de ne pas y répondre.
TEXT;
    }
    
    /**
     * Log an error
     *
     * @param string $message Error message
     * @return void
     */
    protected function logError($message)
    {
        $logFile = Config::get('logging.error_file');
        
        if (!$logFile) {
            return;
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[$timestamp] [EMAIL] $message" . PHP_EOL;
        
        file_put_contents($logFile, $logMessage, FILE_APPEND);
    }
}