<?php
include('includes/header.php');

// Get book ID from URL
        $book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

        // Fetch book details
        $book = get_book_by_id($conn, $book_id);

        // If book not found, redirect to books page
        if (!$book) {
            echo '<div class="alert alert-danger">Book not found.</div>';
            include('includes/footer.php');
            exit();
        }

        // Handle add to cart action
        if (isset($_POST['add_to_cart'])) {
            $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
            
            // Validate quantity
            if ($quantity <= 0) {
                $quantity = 1;
            } elseif ($quantity > $book['stock']) {
                $quantity = $book['stock'];
            }
            
            add_to_cart($book_id, $quantity);
            redirect(BASE_URL . '/cart.php');
        }

        $page_title = $book['title'];
?>

<div class="row">
    <!-- Book Image -->
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex justify-content-center align-items-center">
                <?php if (!empty($book['image'])): ?>
                    <img src="<?php echo BASE_URL; ?>/uploads/books/<?php echo $book['image']; ?>" 
                         alt="<?php echo $book['title']; ?>" 
                         class="img-fluid rounded shadow-sm">
                <?php else: ?>
                    <img src="https://via.placeholder.com/300x400?text=No+Image" 
                         alt="No Image Available" 
                         class="img-fluid rounded shadow-sm">
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Book Details -->
    <div class="col-md-8">
        <h1><?php echo $book['title']; ?></h1>
        <p class="lead">Tác giả: <strong><?php echo $book['author']; ?></strong></p>
        
        <?php if (!empty($book['category_name'])): ?>
            <p>Danh mục: <a href="<?php echo BASE_URL; ?>/books.php?category=<?php echo $book['category_id']; ?>"><?php echo $book['category_name']; ?></a></p>
        <?php endif; ?>
        
        <div class="my-4">
            <h3 class="text-danger"><?php echo format_price($book['price']); ?></h3>
            
            <?php if ($book['stock'] > 0): ?>
                <span class="badge bg-success">Còn hàng (<?php echo $book['stock']; ?> available)</span>
            <?php else: ?>
                <span class="badge bg-danger">Hết hàng</span>
            <?php endif; ?>
        </div>
        
        <div class="mb-4">
            <h5>Mô tả</h5>
            <p><?php echo nl2br($book['description']); ?></p>
        </div>
        
        <?php if ($book['stock'] > 0): ?>
            <form action="" method="POST" class="mb-4">
                <div class="row g-3 align-items-center">
                    <div class="col-auto">
                        <label for="quantity" class="col-form-label">Số lượng:</label>
                    </div>
                    <div class="col-auto">
                <div class="input-group" style="width: 150px;">
                    <button type="button" class="btn btn-outline-secondary quantity-btn minus"><i class="fas fa-minus"></i></button>
                    <input type="number" class="form-control text-center" id="quantity" name="quantity" value="1" min="1" max="<?php echo $book['stock']; ?>">
                    <button type="button" class="btn btn-outline-secondary quantity-btn plus"><i class="fas fa-plus"></i></button>
                </div>
            </div>

<!-- JS xử lý sự kiện + và - -->
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const minusBtn = document.querySelector('.quantity-btn.minus');
                    const plusBtn = document.querySelector('.quantity-btn.plus');
                    const quantityInput = document.getElementById('quantity');

                    minusBtn.addEventListener('click', () => {
                        let currentValue = parseInt(quantityInput.value);
                        let min = parseInt(quantityInput.min);

                        if (currentValue > min) {
                            quantityInput.value = currentValue - 1;
                        }
                    });

                    plusBtn.addEventListener('click', () => {
                        let currentValue = parseInt(quantityInput.value);
                        let max = parseInt(quantityInput.max);

                        if (currentValue < max) {
                            quantityInput.value = currentValue + 1;
                        }
                    });
                });
            </script>

                    <div class="col-auto">
                        <button type="submit" name="add_to_cart" class="btn btn-primary">
                            <i class="fas fa-shopping-cart me-2"></i>Thêm giỏ hàng
                        </button>
                    </div>
                </div>
            </form>
        <?php else: ?>
            <button class="btn btn-secondary" disabled>
                <i class="fas fa-shopping-cart me-2"></i>Hết hàng
            </button>
        <?php endif; ?>
        
        <div class="mt-4">
            <h5>Chi tiết sách</h5>
            <table class="table table-bordered">
                <tbody>
                    <tr>
                        <th style="width: 30%;">Mã số sách</th>
                        <td><?php echo !empty($book['isbn']) ? $book['isbn'] : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Nhà xuất bản</th>
                        <td><?php echo !empty($book['publisher']) ? $book['publisher'] : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Năm xuất bản</th>
                        <td><?php echo !empty($book['publication_year']) ? $book['publication_year'] : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Trang</th>
                        <td><?php echo !empty($book['pages']) ? $book['pages'] : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Ngôn ngữ</th>
                        <td><?php echo !empty($book['language']) ? $book['language'] : 'N/A'; ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include('includes/footer.php'); ?>