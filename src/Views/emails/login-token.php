<?php
/**
 * Login Token Email Template
 * 
 * Variables available:
 * - $token: The authentication token
 * - $loginUrl: The full URL to verify the token
 */

// Get application name and token expiry from config
use Core\Config;

$appName = Config::get('name');
$expiryHours = Config::get('security.token_lifetime') / 3600;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lien de connexion - Cabinet Besch da Costa</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f9f9f9;
        }
        .container {
            background-color: #ffffff;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 1px solid #eee;
            padding-bottom: 20px;
        }
        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .button {
            display: inline-block;
            background-color: #2c3e50;
            color: white !important;
            text-decoration: none;
            padding: 12px 25px;
            border-radius: 4px;
            margin: 20px 0;
            font-weight: bold;
            text-align: center;
        }
        .button:hover {
            background-color: #1a252f;
        }
        .link-container {
            word-break: break-all;
            margin: 20px 0;
            padding: 15px;
            background-color: #f5f5f5;
            border-radius: 4px;
        }
        .footer {
            margin-top: 30px;
            font-size: 12px;
            color: #777;
            border-top: 1px solid #eee;
            padding-top: 20px;
            text-align: center;
        }
        .expiry-notice {
            background-color: #fff8e1;
            padding: 10px 15px;
            border-left: 4px solid #ffc107;
            margin: 20px 0;
        }
        @media only screen and (max-width: 480px) {
            body {
                padding: 10px;
            }
            .container {
                padding: 20px;
            }
            .button {
                display: block;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">Cabinet Besch da Costa</div>
            <div>Portfolio d'Architecture</div>
        </div>
        
        <p>Bonjour,</p>
        
        <p>Vous avez demandé un lien de connexion pour accéder à l'interface d'administration du portfolio du Cabinet Besch da Costa.</p>
        
        <p>Cliquez sur le bouton ci-dessous pour vous connecter :</p>
        
        <p style="text-align: center;">
            <a href="<?php echo htmlspecialchars($loginUrl); ?>" class="button">Se connecter</a>
        </p>
        
        <p>Si le bouton ne fonctionne pas, vous pouvez copier et coller ce lien dans votre navigateur :</p>
        
        <div class="link-container">
            <a href="<?php echo htmlspecialchars($loginUrl); ?>"><?php echo htmlspecialchars($loginUrl); ?></a>
        </div>
        
        <div class="expiry-notice">
            <p><strong>Important :</strong> Ce lien expirera dans <?php echo $expiryHours; ?> heures.</p>
        </div>
        
        <p>Si vous n'avez pas demandé ce lien, vous pouvez ignorer cet email en toute sécurité.</p>
        
        <div class="footer">
            <p>Cet email a été envoyé automatiquement par <?php echo htmlspecialchars($appName); ?>.</p>
            <p>© <?php echo date('Y'); ?> Cabinet Besch da Costa. Tous droits réservés.</p>
        </div>
    </div>
</body>
</html>