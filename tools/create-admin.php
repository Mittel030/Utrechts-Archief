<?php
// Maakt een CMS-gebruiker aan. Draaien vanuit de php-container:
//   docker exec -it fpm php /var/www/html/Utrechts-Archief/tools/create-admin.php "Naam" email@voorbeeld.nl admin
// Het wachtwoord wordt gevraagd (min. 12 tekens) en nooit opgeslagen als leesbare tekst.

declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Alleen via de command line.');
}
require __DIR__ . '/../src/includes/db.php';

[$_, $name, $email, $role] = $argv + [null, null, null, 'editor'];
if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['admin', 'editor'], true)) {
    exit("Gebruik: php create-admin.php \"Naam\" email rol(admin|editor)\n");
}

echo 'Wachtwoord (min. 12 tekens): ';
$password = trim((string)fgets(STDIN));
if (mb_strlen($password) < 12) {
    exit("Te kort.\n");
}

$stmt = db()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
$stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
echo "Gebruiker aangemaakt.\n";
