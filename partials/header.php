<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../config/db.php';

$cat_stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
$db_categories = $cat_stmt->fetchAll();
$categories = [];
foreach ($db_categories as $cat) {
    $categories[$cat['id']] = $cat['name'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $page_title ?? SITE_NAME . ' - Home' ?></title>
    <link rel="shortcut icon" href="https://chinafashionbd.com/uploads/69036e5375040.jpg">
    <link href="https://fonts.googleapis.com/css?family=Raleway:300,300i,400,400i,600,600i,700,700i,800,800i&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        .cat_menu_m { display: none; }
        .cat_menu_m.open { display: block; }
        .search-form-m { display: none; }
        .search-form-m.open { display: block; }
    </style>
</head>
<body>
<div class="main-wrapper">
    <header>
        <div class="header-top">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-md-4 col-7">
                        <div class="header-left">
                            <p class="mb-0"><i class="fa-regular fa-circle-check me-1"></i> Welcome <?= SITE_NAME ?></p>
                        </div>
                    </div>
                    <div class="col-md-8 col-5 text-end">
                        <div class="header-right d-none d-md-block">
                            <ul class="list-inline mb-0">
                                <li class="list-inline-item"><i class="fa-solid fa-house"></i> <a href="index.php"><span>Home</span></a></li>
                                <li class="list-inline-item"><i class="fa-solid fa-cart-shopping"></i> <a href="checkout.php"><span>Checkout</span></a></li>
                                <li class="list-inline-item"><i class="fa-solid fa-user"></i> <a href="admin/login.php"><span>Admin</span></a></li>
                            </ul>
                        </div>
                        <div class="header-right-m d-md-none">
                            <ul class="list-inline mb-0">
                                <li class="list-inline-item position-relative">
                                    <i class="fa-solid fa-user" id="account-btn"></i>
                                    <div class="login-float">
                                        <div class="card">
                                            <div class="card-header"><p class="mb-0">Login</p></div>
                                            <div class="card-body">
                                                <form>
                                                    <div class="mb-2"><input type="text" class="form-control form-control-sm" placeholder="Mobile Number"></div>
                                                    <div class="mb-2"><input type="password" class="form-control form-control-sm" placeholder="Password"></div>
                                                    <button type="submit" class="btn btn-info w-100 mb-2 btn-sm">Login</button>
                                                    <p class="mb-0 small">New Customer? <a href="">Signup</a></p>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                                <li class="list-inline-item position-relative">
                                    <i class="fa-solid fa-bars" id="header-top-menu-btn"></i>
                                    <div class="header-top-menu-m">
                                        <ul class="list-unstyled mb-0">
                                            <li><i class="fa-solid fa-house fa-fw"></i> <a href="index.php"><span>Home</span></a></li>
                                            <li><i class="fa-solid fa-cart-shopping fa-fw"></i> <a href="checkout.php"><span>Checkout</span></a></li>
                                            <li><i class="fa-solid fa-user fa-fw"></i> <a href="admin/login.php"><span>Admin</span></a></li>
                                        </ul>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="header">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-4 d-md-none">
                        <div class="cat_menu_btn_m">
                            <ul class="list-inline mb-0">
                                <li class="list-inline-item"><i class="fa-solid fa-bars" id="cat_menu_mobile_btn"></i></li>
                                <li class="list-inline-item"><i class="fa-solid fa-search" id="search_mobile_btn"></i></li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-3 col-4">
                        <div class="logo py-2">
                            <a href="index.php"><img src="image/R0w9CW9qGgP9l1Y7tyMs3uY0YmjiqgXSADsVp0MP.png" alt="" class="img-fluid" style="max-height:50px;"></a>
                        </div>
                    </div>
                    <div class="col-md-6 d-none d-md-block">
                        <div class="search">
                            <form action="search.php" method="GET" class="d-flex">
                                <select name="category" class="search-select">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $val => $label): ?>
                                        <option value="<?= $val ?>" <?= (isset($_GET['category']) && $_GET['category'] == $val) ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="query" class="search-input flex-grow-1" placeholder="Search products..." value="<?= htmlspecialchars($_GET['query'] ?? '') ?>">
                                <button type="submit" class="search-btn"><i class="fa-solid fa-search"></i></button>
                            </form>
                        </div>
                    </div>
                    <div class="col-md-3 text-end py-2">
                        <span class="cart-number d-none d-md-inline-block me-3"><i class="fa-solid fa-phone"></i> <?= PHONE ?></span>
                        <div class="cart d-inline-block position-relative">
                            <?php
                            $cart_count = 0;
                            if (isset($_SESSION['cart'])) {
                                foreach ($_SESSION['cart'] as $item) {
                                    $cart_count += $item['quantity'];
                                }
                            }
                            ?>
                            <?php if ($cart_count > 0): ?>
                                <span class="badge bg-danger rounded-circle position-absolute top-0 start-100 translate-middle" style="font-size:10px;"><?= $cart_count ?></span>
                            <?php endif; ?>
                            <a href="checkout.php"><i class="fa-solid fa-cart-shopping fa-xl text-white"></i></a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="cat_menu_m" id="cat_menu_mobile">
                <ul class="list-unstyled mb-0">
                    <li><a href="index.php">Home</a></li>
                    <?php foreach ($categories as $val => $label): ?>
                        <li><a href="search.php?category=<?= $val ?>"><?= htmlspecialchars($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="search-form-m" id="search_form_mobile">
                <form action="search.php" method="GET">
                    <div class="input-group">
                        <input type="text" name="query" class="form-control" placeholder="Search products..." autocomplete="off">
                        <button class="btn btn-danger" type="submit"><i class="fa-solid fa-search"></i></button>
                        <button class="btn btn-outline-light search_btnclose" type="button"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                </form>
            </div>
        </div>

        <div class="header-bottom d-none d-md-block">
            <div class="container">
                <div class="row">
                    <div class="col-12">
                        <div class="cat_menu">
                            <ul class="list-inline mb-0">
                                <li class="list-inline-item"><a href="index.php"><i class="fa-solid fa-house me-1"></i> Home</a></li>
                                <?php foreach ($categories as $val => $label): ?>
                                    <li class="list-inline-item"><a href="search.php?category=<?= $val ?>"><?= htmlspecialchars($label) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <?php if (!isset($hide_banner) || !$hide_banner):

    $banner_stmt = $pdo->query("SELECT * FROM banners WHERE status = 'active' ORDER BY created_at DESC LIMIT 3");
    $banners = $banner_stmt->fetchAll();
    $banner_count = count($banners);
    ?>

    <?php if ($banner_count > 0): ?>
    <section>
        <div class="slider">
            <div class="container">
                <div class="row">
                    <div class="col-12">
                        <div id="home_slider" class="carousel slide" data-bs-ride="carousel" data-bs-interval="3000">
                            <div class="carousel-indicators">
                                <?php for ($i = 0; $i < $banner_count; $i++): ?>
                                    <button type="button" data-bs-target="#home_slider" data-bs-slide-to="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>"></button>
                                <?php endfor; ?>
                            </div>
                            <div class="carousel-inner rounded">
                                <?php foreach ($banners as $index => $b): ?>
                                    <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                                        <div class="banner-slide">
                                            <img src="uploads/banners/<?= htmlspecialchars($b['image']) ?>" alt="Banner" class="banner-img">
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button class="carousel-control-prev" type="button" data-bs-target="#home_slider" data-bs-slide="prev">
                                <span class="carousel-control-prev-icon"></span>
                            </button>
                            <button class="carousel-control-next" type="button" data-bs-target="#home_slider" data-bs-slide="next">
                                <span class="carousel-control-next-icon"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php else: ?>
    <section>
        <div class="slider">
            <div class="container">
                <div class="row">
                    <div class="col-12">
                        <div id="home_slider" class="carousel slide" data-bs-ride="carousel">
                            <div class="carousel-inner rounded">
                                <div class="carousel-item active">
                                    <div class="banner-slide">
                                        <img src="image/sdtJEW4vUaklgOQYmVhHoL7DAtdvm0l30SnXfxOG.webp" alt="Default banner" class="banner-img">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section>
        <div class="product_categories">
            <div class="container">
                <div class="row">
                    <div class="col-12">
                        <h5 class="mb-3 fw-bold"><i class="fa-solid fa-tags me-1"></i> Categories</h5>
                        <div class="horiz_cat">
                            <ul class="list-inline">
                                <?php foreach ($categories as $val => $label): ?>
                                    <li class="list-inline-item"><a href="search.php?category=<?= $val ?>"><?= htmlspecialchars($label) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php endif; ?>
