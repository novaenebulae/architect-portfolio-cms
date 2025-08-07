<?php
// Test email basique pour smtp4dev

// Configuration manuelle pour le test
ini_set('SMTP', 'localhost');
ini_set('smtp_port', '25');
ini_set('sendmail_from', 'noreply@localhost');

echo "=== Test Email Simple ===\n";

// Email de test
$to = 'test@example.com';
$subject = 'Test Email - Portfolio CMS';
$message = '<html><body><h1>Test Email</h1><p>Ceci est un test depuis PHP vers smtp4dev.</p></body></html>';
$headers = [
    'MIME-Version: 1.0',
    'Content-Type: text/html; charset=UTF-8',
    'From: Portfolio CMS <noreply@localhost>',
];

echo "Envoi email vers: $to\n";
echo "Sujet: $subject\n";
echo "SMTP configuré: " . ini_get('SMTP') . ":" . ini_get('smtp_port') . "\n";

// Tentative d'envoi
$result = mail($to, $subject, $message, implode("\r\n", $headers));

echo "Résultat: " . ($result ? "SUCCESS" : "FAILED") . "\n";

if (!$result) {
    $error = error_get_last();
    if ($error) {
        echo "Erreur PHP: " . $error['message'] . "\n";
    }
}

echo "\n=== Fin test ===\n";