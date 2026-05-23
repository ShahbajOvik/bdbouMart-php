<?php
session_start();
require_once '../config/db.php';

$new_hash = password_hash('admin123', PASSWORD_BCRYPT);

$stmt = $pdo->prepare("UPDATE admin_users SET password = :pw WHERE username = 'admin'");
$stmt->execute([':pw' => $new_hash]);

echo "Password for 'admin' has been reset to: admin123<br>";
echo "Hash: " . $new_hash;
?>
