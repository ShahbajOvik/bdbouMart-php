<?php
/**
 * Delete Category
 * 
 * Deletes a category from the database.
 * Products in this category are also deleted (CASCADE).
 */

session_start();
require_once '../config/db.php';

// Authentication check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$id = $_GET['id'] ?? 0;

// Verify category exists
$stmt = $pdo->prepare("SELECT id FROM categories WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);

if ($stmt->fetch()) {
    // Delete category (products are cascade-deleted by MySQL)
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $_SESSION['flash_message'] = 'Category deleted successfully.';
} else {
    $_SESSION['flash_error'] = 'Category not found.';
}

header('Location: dashboard.php');
exit;
