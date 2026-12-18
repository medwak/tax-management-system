<?php
// Usage: php bin/create_staff.php "Name" email@example.com password officer|admin
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
[$_, $name, $email, $pass, $role] = $argv + [null, null, null, null, null];
if (!$name || !$email || !$pass || !in_array($role, ['officer', 'admin'], true) || strlen($pass) < 8) {
    fwrite(STDERR, "Usage: php bin/create_staff.php \"Name\" email password officer|admin (password >= 8 chars)\n"); exit(1);
}
q('INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?)', [$name, strtolower($email), password_hash($pass, PASSWORD_DEFAULT), $role]);
echo "Created $role account for $email\n";
