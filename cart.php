<?php
        $page_title = "Giỏ hàng";
        include('includes/header.php');

        // Handle add to cart request
        if (isset($_GET['add'])) {
            $book_id = (int)$_GET['add'];
            $quantity = isset($_GET['quantity']) ? (int)$_GET['quantity'] : 1;
            
            // Check if book exists and is in stock
            $book = get_book_by_id($conn, $book_id);
            if ($book && $book['stock'] > 0) {
                if ($quantity > $book['stock']) {
                    $quantity = $book['stock'];
                }
                add_to_cart($book_id, $quantity);
            }
            
            redirect(BASE_URL . '/cart.php');
        }

        // Handle update cart request
        if (isset($_POST['update_cart'])) {
            foreach ($_POST['quantity'] as $book_id => $quantity) {
                update_cart($book_id, (int)$quantity);
            }
            redirect(BASE_URL . '/cart.php');
        }

        // Handle remove from cart request
        if (isset($_GET['remove'])) {
            $book_id = (int)$_GET['remove'];
            update_cart($book_id, 0);
            redirect(BASE_URL . '/cart.php');
        }

        // Handle clear cart request
        if (isset($_GET['clear'])) {
            clear_cart();
            redirect(BASE_URL . '/cart.php');
        }

        // Get cart items
        $cart = get_cart_items($conn);
?>

<h1>Giỏ hàng</h1>

<?php if (empty($cart['items'])): ?>
    <div class="alert alert-info">
    Giỏ hàng của bạn đang trống.<a href="<?php echo BASE_URL; ?>/books.php">Tiếp tục mua sắm</a>.
    </div>
<?php else: ?>
    <div class="table-responsive">
        <form method="POST" action="">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th style="width: 15%;">Sách</th>
                        <th style="width: 30%;">Tên sách</th>
                        <th>Giá</th>
                        <th>Số lượng</th>
                        <th>Tổng cộng</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart['items'] as $item): ?>
                        <tr>
                            <td>
                                <?php 
                                $book = get_book_by_id($conn, $item['id']);
                                $image = $book && !empty($book['image']) ? BASE_URL . '/uploads/books/' . $book['image'] : 'https://via.placeholder.com/80x100?text=No+Image';
                                ?>
                                <img src="<?php echo $image; ?>" alt="<?php echo $item['title']; ?>" class="img-thumbnail" style="max-width: 80px; max-height: 100px;">
                            </td>
                            <td>
                                <h5><a href="<?php echo BASE_URL; ?>/book_details.php?id=<?php echo $item['id']; ?>"><?php echo $item['title']; ?></a></h5>
                            </td>
                            <td><?php echo format_price($item['price']); ?></td>
                            <td>
                                <div class="input-group quantity-group" style="width: 120px;">
                                    <button type="button" class="btn btn-sm btn-outline-secondary quantity-btn minus"><i class="fas fa-minus"></i></button>
                                    <input type="number" name="quantity[<?php echo $item['id']; ?>]" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $book ? $book['stock'] : 10; ?>" class="form-control text-center quantity-input" data-id="<?php echo $item['id']; ?>">
                                    <button type="button" class="btn btn-sm btn-outline-secondary quantity-btn plus"><i class="fas fa-plus"></i></button>
                                </div>
                            </td>
                            <td><?php echo format_price($item['item_total']); ?></td>
                            <td>
                                <div class="d-flex flex-column">
                                    <button type="submit" name="update_cart" class="btn btn-sm btn-outline-success mb-2 update-item-btn" data-id="<?php echo $item['id']; ?>" style="display: none;">
                                        <i class="fas fa-sync-alt"></i> Cập nhật
                                    </button>
                                    <a href="<?php echo BASE_URL; ?>/cart.php?remove=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-trash"></i> Loại bỏ
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-end"><strong>Tổng cộng:</strong></td>
                        <td><strong><?php echo format_price($cart['total']); ?></strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
            <div class="d-flex justify-content-between">
                <a href="<?php echo BASE_URL; ?>/cart.php?clear=1" class="btn btn-outline-danger">
                    <i class="fas fa-times"></i> Xóa giỏ hàng
                </a>
                <button type="submit" name="update_cart" class="btn btn-outline-primary">
                    <i class="fas fa-sync-alt"></i> Cập nhật giỏ hàng
                </button>
            </div>
        </form>
    </div>
    
    <div class="card mt-4">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Tóm tắt đơn hàng</h4>
        </div>
        <div class="card-body">
            <div class="d-flex justify-content-between mb-3">
                <span>Tổng cộng:</span>
                <span><?php echo format_price($cart['total']); ?></span>
            </div>
            <div class="d-flex justify-content-between mb-3">
                <span>Vận chuyển:</span>
                <span>Miễn phí</span>
            </div>
            <hr>
            <div class="d-flex justify-content-between mb-3">
                <strong>Tổng cộng:</strong>
                <strong><?php echo format_price($cart['total']); ?></strong>
            </div>
            
            <?php if (is_logged_in()): ?>
                <div class="d-grid">
                    <a href="<?php echo BASE_URL; ?>/checkout.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-check-circle me-2"></i>Tiến hành thanh toán
                    </a>
                </div>
            <?php else: ?>
                <div class="alert alert-warning mb-3">
                    <i class="fas fa-info-circle me-2"></i>Bạn cần phải đăng nhập trước khi thanh toán.
                </div>
                <div class="d-grid gap-2">
                    <a href="<?php echo BASE_URL; ?>/login.php?redirect=checkout.php" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt me-2"></i>Đăng nhập để thanh toán
                    </a>
                    <a href="<?php echo BASE_URL; ?>/register.php?redirect=checkout.php" class="btn btn-outline-primary">
                        <i class="fas fa-user-plus me-2"></i>Đăng ký
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="mt-4">
        <a href="<?php echo BASE_URL; ?>/books.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Tiếp tục mua sắm
        </a>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const quantityGroups = document.querySelectorAll('.quantity-group');

        quantityGroups.forEach(group => {
            const minusBtn = group.querySelector('.quantity-btn.minus');
            const plusBtn = group.querySelector('.quantity-btn.plus');
            const input = group.querySelector('.quantity-input');
            const itemId = input.getAttribute('data-id');
            const updateBtn = document.querySelector(`.update-item-btn[data-id="${itemId}"]`);

            minusBtn.addEventListener('click', function () {
                let value = parseInt(input.value);
                let min = parseInt(input.min) || 1;
                if (value > min) {
                    input.value = value - 1;
                    if (updateBtn) updateBtn.style.display = 'inline-block';
                }
            });

            plusBtn.addEventListener('click', function () {
                let value = parseInt(input.value);
                let max = parseInt(input.max) || 100;
                if (value < max) {
                    input.value = value + 1;
                    if (updateBtn) updateBtn.style.display = 'inline-block';
                }
            });

            input.addEventListener('input', function () {
                if (updateBtn) updateBtn.style.display = 'inline-block';
            });
        });
    });
</script>

<?php endif; ?>

<?php include('includes/footer.php'); ?>