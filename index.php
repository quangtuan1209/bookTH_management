<?php
$page_title = "Welcome to Book Store";
include('includes/header.php');

$featured_books = get_books($conn, null, null, 4);
$bestselling_books = get_bestselling_books($conn);
$categories = get_categories($conn); 
?>

<?php
function render_book_card($book) {
    $image = !empty($book['image']) ? BASE_URL . "/uploads/books/{$book['image']}" : "https://via.placeholder.com/150x200?text=No+Image";
    $title = htmlspecialchars($book['title']);
    $author = htmlspecialchars($book['author']);
    $price = format_price($book['price']);
    $id = $book['id'];

    echo <<<HTML
    <div class="col-md-6 col-lg-3 mb-4">
        <div class="card book-card h-100 shadow-sm border-0">
            <div class="card-img-top p-3 text-center bg-light rounded-top">
                <img src="{$image}" alt="{$title}" class="img-fluid" style="height:200px; object-fit:cover;">
            </div>
            <div class="card-body d-flex flex-column">
                <h5 class="card-title">{$title}</h5>
                <p class="text-muted mb-1">{$author}</p>
                <p class="fw-bold text-primary mb-3">{$price}</p>
                <div class="mt-auto d-grid gap-2">
                    <a href="book_details.php?id={$id}" class="btn btn-outline-primary btn-sm">Chi tiết</a>
                    <a href="cart.php?add={$id}" class="btn btn-primary btn-sm">Thêm giỏ hàng</a>
                </div>
            </div>
        </div>
    </div>
HTML;
}
?>

<!-- Banner Carousel -->
    <div id="bannerCarousel" class="carousel slide mb-5" data-bs-ride="carousel" data-bs-interval="5000" data-bs-pause="false">
        <div class="carousel-inner">
            <?php foreach (['carousel1.jpg','carousel2.jpg','carousel3.jpg'] as $i => $banner): ?>
                <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                    <img src="<?= BASE_URL ?>/uploads/books/<?= $banner ?>" class="d-block w-100" alt="Banner <?= $i+1 ?>">
                </div>
            <?php endforeach; ?>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#bannerCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Trước</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#bannerCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Tiếp</span>
        </button>
    </div>


<!-- Section Template -->
<?php function render_books_section($title, $books, $show_link = true) { ?>
    <section class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><?= $title ?></h2>
            <?php if($show_link): ?>
                <a href="<?= BASE_URL ?>/books.php" class="btn btn-outline-primary">Xem tất cả</a>
            <?php endif; ?>
        </div>
        <div class="row">
            <?php if (empty($books)): ?>
                <div class="col-12"><div class="alert alert-info">Hiện không có sách nào.</div></div>
            <?php else: ?>
                <?php foreach ($books as $book) render_book_card($book); ?>
            <?php endif; ?>
        </div>
    </section>
<?php } ?>

<?php render_books_section('Sách nổi bật', $featured_books); ?>
<?php render_books_section('Sách bán chạy nhất', $bestselling_books, false); ?>

<!-- Categories -->
<section class="mb-5">
    <h2 class="mb-4">Duyệt theo danh mục</h2>
    <div class="row">
        <?php if (empty($categories)): ?>
            <div class="col-12"><div class="alert alert-info">Hiện tại không có danh mục nào khả dụng.</div></div>
        <?php else: ?>
            <?php foreach ($categories as $cat): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 shadow-sm border-0">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?= htmlspecialchars($cat['name']) ?></h5>
                            <p class="card-text mb-3"><?= !empty($cat['description']) ? htmlspecialchars($cat['description']) : 'Khám phá sách '.$cat['name']; ?></p>
                            <a href="<?= BASE_URL ?>/books.php?category=<?= $cat['id'] ?>" class="btn btn-outline-primary mt-auto">Xem danh mục</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- Info Section -->
<section class="py-5 mt-5 bg-gradient" style="background-color: #f3f3f3ff;">
    <div class="container">
        <div class="row text-center">
            <?php
            $infos = [
                ['icon'=>'fa-shipping-fast','color'=>'text-primary','title'=>'Giao hàng nhanh','desc'=>'Miễn phí trong nội thành'],
                ['icon'=>'fa-headset','color'=>'text-success','title'=>'Hỗ trợ 24/7','desc'=>'Liên hệ: 1900 9999'],
                ['icon'=>'fa-credit-card','color'=>'text-warning','title'=>'Thanh toán dễ dàng','desc'=>'COD, chuyển khoản, thẻ'],
            ];
            foreach($infos as $info): ?>
                <div class="col-md-4 mb-4">
                    <div class="p-4 bg-white rounded shadow-sm h-100">
                        <div class="mb-3"><i class="fas <?= $info['icon'] ?> fa-2x <?= $info['color'] ?>"></i></div>
                        <h5 class="fw-bold"><?= $info['title'] ?></h5>
                        <p><?= $info['desc'] ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include('includes/footer.php'); ?>
