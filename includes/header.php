<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $page_title ?? 'Admin Panel' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        .admin-header { background-color: #131522; }
        .admin-header-bottom { background-color: #c9151b; }
        .admin-card { border: 1px solid #ddd; padding: 5px; }
        .admin-table th { background: #131522; color: #fff; font-size: 14px; }
        .form-control:focus { border-color: #c9151b; box-shadow: 0 0 0 0.2rem rgba(201,21,27,0.25); }
        .btn-admin { background-color: #c9151b; color: #fff; border: 1px solid #c9151b; }
        .btn-admin:hover { background-color: #8e0005; border-color: #8e0005; color: #fff; }
        .admin-wrap { min-height: 80vh; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark admin-header">
    <div class="container">
        <a class="navbar-brand fw-bold" href="../index.php"><i class="fa-solid fa-shop me-2"></i>Admin Panel</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fa-solid fa-gauge me-1"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="banners.php"><i class="fa-solid fa-images me-1"></i> Banners</a></li>
                <li class="nav-item"><a class="nav-link" href="add-category.php"><i class="fa-solid fa-folder-plus me-1"></i> Category</a></li>
                <li class="nav-item"><a class="nav-link" href="add-product.php"><i class="fa-solid fa-plus-square me-1"></i> Product</a></li>
                <li class="nav-item"><a class="nav-link" href="orders.php"><i class="fa-solid fa-truck me-1"></i> Orders</a></li>
                <li class="nav-item"><a class="nav-link" href="logout.php"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>
<div class="admin-header-bottom py-2">
    <div class="container">
        <small class="text-white"><i class="fa-solid fa-user-circle me-1"></i> Welcome, <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Guest') ?></small>
    </div>
</div>
<div class="container mt-4 admin-wrap">
