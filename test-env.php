<?php
echo "=== Debug Simple ===\n";

echo "Répertoire courant : " . __DIR__ . "\n";
echo "Fichiers dans ce répertoire :\n";
print_r(scandir(__DIR__));

echo "\nFichier .env existe : " . (file_exists(__DIR__ . '/.env') ? 'OUI' : 'NON') . "\n";

if (file_exists(__DIR__ . '/.env')) {
    echo "\nContenu du fichier .env :\n";
    echo file_get_contents(__DIR__ . '/.env');
}

echo "\nFichier src/Core/Config.php existe : " . (file_exists(__DIR__ . '/src/Core/Config.php') ? 'OUI' : 'NON') . "\n";

echo "\n=== Fin Debug ===\n";