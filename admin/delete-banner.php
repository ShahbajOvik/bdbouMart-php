<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT image FROM banners WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $banner = $stmt->fetch();

    if ($banner) {
        if (!empty($banner['image'])) {
            $file_path = __DIR__ . '/../uploads/banners/' . $banner['image'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }

        $del = $pdo->prepare("DELETE FROM banners WHERE id = :id");
        $del->execute([':id' => $id]);
        $_SESSION['flash_message'] = 'Banner deleted successfully.';
    } else {
        $_SESSION['flash_error'] = 'Banner not found.';
    }
} else {
    $_SESSION['flash_error'] = 'Invalid request.';
}

header('Location: banners.php');
exit;
