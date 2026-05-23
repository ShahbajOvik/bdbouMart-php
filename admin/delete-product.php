<?php
/**
 * Delete Product
 * 
 * Deletes a product from the database and removes its image file from the uploads folder.
 */

session_start();
require_once '../config/db.php';

// Authentication check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$id = $_GET['id'] ?? 0;

// Fetch product to get image filename
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if ($product) {
    // Delete image file from uploads folder
    $image_path = '../uploads/' . $product['image'];
    if (file_exists($image_path) && $product['image'] !== '') {
        unlink($image_path);
    }

    // Delete product from database
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
    $stmt->execute([':id' => $id]);

    $_SESSION['flash_message'] = 'Product deleted successfully.';
} else {
    $_SESSION['flash_error'] = 'Product not found.';
}

header('Location: dashboard.php');
exit;
