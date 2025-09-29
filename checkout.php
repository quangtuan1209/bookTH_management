<?php
$page_title = "Thanh toán";
include('includes/header.php');

// Redirect to login if not logged in
if (!is_logged_in()) {
    redirect(BASE_URL . '/login.php?redirect=checkout.php');
}

// Redirect to cart if cart is empty
$cart = get_cart_items($conn);
if (empty($cart['items'])) {
    redirect(BASE_URL . '/cart.php');
}

// Get customer information
$customer = get_customer_by_id($conn, $_SESSION['user_id']);

// Handle checkout process
if (isset($_POST['place_order'])) {
    // Update customer information if provided
    if ($_POST['name'] && $_POST['email'] && $_POST['phone'] && $_POST['address']) {
        try {
            $stmt = $conn->prepare("UPDATE customers SET name = :name, email = :email, phone = :phone, address = :address WHERE id = :id");
            $stmt->bindParam(':name', $_POST['name']);
            $stmt->bindParam(':email', $_POST['email']);
            $stmt->bindParam(':phone', $_POST['phone']);
            $stmt->bindParam(':address', $_POST['address']);
            $stmt->bindParam(':id', $_SESSION['user_id'], PDO::PARAM_INT);
            $stmt->execute();
            
            // Update customer information in memory
            $customer['name'] = $_POST['name'];
            $customer['email'] = $_POST['email'];
            $customer['phone'] = $_POST['phone'];
            $customer['address'] = $_POST['address'];
        } catch(PDOException $e) {
            echo "Error: " . $e->getMessage();
        }
    }
    
    // Create new order
    $order_id = create_order($conn, $_SESSION['user_id'], $cart['items'], $cart['total']);
    
    if ($order_id) {
        // Clear cart after successful order
        clear_cart();
        
        // Redirect to thank you page
        redirect(BASE_URL . '/thank_you.php?order_id=' . $order_id);
    }
}
?>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">Thông tin vận chuyển</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label form-required">Họ tên</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo $customer ? $customer['name'] : ''; ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label form-required">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo $customer ? $customer['email'] : ''; ?>" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="phone" class="form-label form-required">Số điện thoại</label>
                            <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo $customer ? $customer['phone'] : ''; ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="address" class="form-label form-required">Địa chỉ giao hàng</label>
                            <textarea class="form-control" id="address" name="address" rows="3" required><?php echo $customer ? $customer['address'] : ''; ?></textarea>
                        </div>
                    </div>
                    
                    <div class="card mb-4">
                        <div class="card-body">
                            <h6>Chi tiết tài khoản ngân hàng:</h6>
                            <p>
                                MB - Ngân hàng Quân đội VN<br>
                                Tên tài khoản: Nguyen Quang Tuan<br>
                                Số tài khoản: 0345579592
                            </p>
                            <div class="text-center mb-3">
                                <img src="./uploads/books/qr.png" 
                                    alt="QR Thanh toán" 
                                    class="img-fluid" 
                                    style="max-width: 150px; cursor: pointer;" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#qrModal">
                            </div>

                            <div class="alert alert-info">
                                <small>Vui lòng thanh toán trong vòng 24 giờ. Đơn hàng của bạn sẽ được xử lý sau khi xác nhận thanh toán.</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal fade" id="qrModal" tabindex="-1" aria-labelledby="qrModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                        <div class="modal-body text-center">
                            <img src="./uploads/books/qr.png" alt="QR Thanh toán" class="img-fluid">
                        </div>
                        </div>
                    </div>
                    </div>
                    <div class="d-grid">
                        <button type="submit" name="place_order" class="btn btn-primary btn-lg">
                            <i class="fas fa-check-circle me-2"></i>Đặt hàng
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">Thông tin đơn hàng</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <tbody>
                            <?php foreach ($cart['items'] as $item): ?>
                                <tr>
                                    <td>
                                        <?php echo $item['title']; ?> <span class="text-muted">x <?php echo $item['quantity']; ?></span>
                                    </td>
                                    <td class="text-end"><?php echo format_price($item['item_total']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <hr>
                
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
                
                <div class="mt-3">
                <a href="<?php echo BASE_URL; ?>/cart.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-edit me-2"></i>Chỉnh sửa giỏ hàng
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const bankTransfer = document.getElementById('bank_transfer');
        const cod = document.getElementById('cod');
        const bankDetails = document.getElementById('bank_details');
        
        bankTransfer.addEventListener('change', function() {
            if (this.checked) {
                bankDetails.style.display = 'block';
            }
        });
        
        cod.addEventListener('change', function() {
            if (this.checked) {
                bankDetails.style.display = 'none';
            }
        });
    });
</script>

<?php include('includes/footer.php'); ?>
