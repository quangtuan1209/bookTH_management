<?php
require_once(__DIR__ . '/../config/database.php');
require_once(__DIR__ . '/functions.php');
$total_cart_items = is_logged_in() ? get_cart_count($conn) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Store</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css?v=1.2">

</head>
<body>
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
            <div class="container">
                <a class="navbar-brand" href="<?php echo BASE_URL; ?>/index.php">TH Book Store</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>/about.php">Giới thiệu</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>/books.php">Sách</a>
                        </li>
                        <?php
                        $categories = get_categories($conn);
                        if (!empty($categories)): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="categoriesDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Danh mục
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="categoriesDropdown">
                                <?php foreach ($categories as $category): ?>
                                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/books.php?category=<?php echo $category['id']; ?>"><?php echo $category['name']; ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                       
                        <?php endif; ?>
                    </ul>
                    <form class="d-flex me-2" action="<?php echo BASE_URL; ?>/books.php" method="GET">
                        <div class="input-group" style="max-width: 300px;">
                            <input class="form-control" type="search" name="search" placeholder="Tìm kiếm sách" aria-label="Search">
                            <button class="btn btn-primary" type="submit">Tìm kiếm</button>
                        </div>
                    </form>
                    <ul class="navbar-nav">
                        <li class="nav-item position-relative">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>/cart.php">
                                <i class="fas fa-shopping-cart" style="color:white; font-size:20px;"></i>
                                <?php if($total_cart_items > 0): ?>
                                    <span class="badge bg-danger" 
                                        style="
                                            position: absolute;
                                            top: 0px;
                                            right: -4px;
                                            padding: 2px 6px;
                                            font-size: 12px;
                                            font-weight: bold;
                                            border-radius: 50%;
                                        ">
                                        <?= $total_cart_items ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <?php if (is_logged_in()): ?>
                            <?php if (is_admin()): ?>
                                <li class="nav-item">
                                    <a class="nav-link" href="<?php echo BASE_URL; ?>/admin/dashboard.php">Admin</a>
                                </li>
                            <?php endif; ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <?php echo $_SESSION['username']; ?>
                                </a>
                                <ul class="dropdown-menu" aria-labelledby="userDropdown">
                                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/profile.php">Hồ sơ cá nhân</a></li>
                                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/orders.php">Đơn hàng</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/logout.php">Đăng xuất</a></li>
                                </ul>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo BASE_URL; ?>/login.php">Đăng nhập</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo BASE_URL; ?>/register.php">Đăng ký</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>
    </header>
    <main class="container py-4">
