<?php
$page_title = "Cảm ơn bạn";
include('includes/header.php');

// Check if order ID is provided
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

// Get order details if order ID is valid
$order = null;
if ($order_id > 0) {
    try {
        $stmt = $conn->prepare("SELECT * FROM orders WHERE id = :id");
        $stmt->bindParam(':id', $order_id, PDO::PARAM_INT);
        $stmt->execute();
        $order = $stmt->fetch();
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}

// If order not found or doesn't belong to logged in user, redirect to home
if (!$order || $order['customer_id'] != $_SESSION['user_id']) {
    redirect(BASE_URL. '/');
}
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body text-center">
                <div class="py-4">
                    <i class="fas fa-check-circle text-success fa-5x mb-3"></i>
                    <h2>Cảm ơn bạn đã đặt hàng!</h2>
                    <p class="lead">Đơn hàng của bạn đã được nhận và đang được xử lý.</p>
                    <h5 class="mt-4">Đặt hàng #<?php echo $order_id; ?></h5>
                </div>
                
                <div class="alert alert-info mb-4">
                    <p class="mb-0">Chúng tôi đã gửi email xác nhận đến địa chỉ email đã đăng ký của bạn. Bạn cũng có thể kiểm tra trạng thái đơn hàng của mình trong phần "Đơn hàng" trong tài khoản của bạn.</p>
                    </div>
                
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5>Thông tin đơn hàng</h5>
                                <p><strong>Ngày đặt hàng:</strong> <?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?><br>
                                <strong>Trạng thái đơn hàng:</strong> <?php echo ucfirst($order['status']); ?><br>
                                <strong>Tổng số tiền:</strong> <?php echo format_price($order['total_amount']); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5>Quá trình xử lý</h5>
                                <p>Đơn hàng của bạn sẽ được xử lý và vận chuyển sớm nhất có thể. Bạn sẽ nhận được một email có thông tin theo dõi sau khi đơn hàng của bạn được vận chuyển.</p>
                                </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-center gap-3">
                    <a href="<?php echo BASE_URL;?>/orders.php" class="btn btn-outline-primary">
                        <i class="fas fa-list me-2"></i>Xem đơn hàng
                    </a>
                    <a href="<?php echo BASE_URL;?>/books.php" class="btn btn-primary">
                        <i class="fas fa-book me-2"></i>Tiếp tục mua sắm
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('includes/footer.php'); ?>
