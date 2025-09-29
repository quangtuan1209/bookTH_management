<?php
$page_title = "Đơn hàng đã đặt";
include('includes/header.php');

// Redirect to login if not logged in
if (!is_logged_in()) {
    redirect(BASE_URL . '/login.php?redirect=orders.php');
}

// View specific order
$view_id = isset($_GET['view']) ? (int)$_GET['view'] : 0;

// Get customer orders
try {
    $stmt = $conn->prepare("SELECT * FROM orders WHERE customer_id = :customer_id ORDER BY order_date DESC");
    $stmt->bindParam(':customer_id', $_SESSION['user_id'], PDO::PARAM_INT);
    $stmt->execute();
    $orders = $stmt->fetchAll();
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
    $orders = [];
}

// Get order details
$order_details = null;
$order_items = [];
if ($view_id) {
    try {
        $stmt = $conn->prepare("SELECT * FROM orders WHERE id = :id AND customer_id = :customer_id");
        $stmt->bindParam(':id', $view_id, PDO::PARAM_INT);
        $stmt->bindParam(':customer_id', $_SESSION['user_id'], PDO::PARAM_INT);
        $stmt->execute();
        $order_details = $stmt->fetch();
        
        if ($order_details) {
            // Get order items
            $stmt = $conn->prepare("SELECT oi.*, b.title, b.image, b.author 
                                    FROM order_items oi 
                                    JOIN books b ON oi.book_id = b.id 
                                    WHERE oi.order_id = :order_id");
            $stmt->bindParam(':order_id', $view_id, PDO::PARAM_INT);
            $stmt->execute();
            $order_items = $stmt->fetchAll();
        }
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>

<?php if ($view_id && $order_details): ?>
    <!-- Order Details View -->
    <div class="mb-4">
        <a href="<?php echo BASE_URL; ?>/orders.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Quay lại đơn hàng
        </a>
    </div>
    
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Đặt hàng #<?php echo $order_details['id']; ?></h4>
            <span class="badge bg-<?php 
                if ($order_details['status'] == 'Chờ xử lý') echo 'warning';
                elseif ($order_details['status'] == 'Đang xử lý') echo 'info';
                elseif ($order_details['status'] == 'Đã hoàn thành') echo 'success';
                elseif ($order_details['status'] == 'Đã huỷ') echo 'danger';
            ?>">
                <?php echo ucfirst($order_details['status']); ?>
            </span>
        </div>
        <div class="card-body">
            <div class="row mb-4">
                <div class="col-md-6">
                    <h5>Thông tin đơn hàng</h5>
                    <p>
                        <strong>Ngày đặt hàng:</strong> <?php echo date('d M Y H:i', strtotime($order_details['order_date'])); ?><br>
                        <strong>Trạng thái đơn hàng:</strong> <?php echo ucfirst($order_details['status']); ?><br>
                        <strong>Tổng số tiền:</strong> <?php echo format_price($order_details['total_amount']); ?>
                    </p>
                </div>
                <div class="col-md-6">
                    <?php
                    // Get customer details
                    $customer = get_customer_by_id($conn, $_SESSION['user_id']);
                    ?>
                    <h5>Thông tin đơn hàng</h5>
                    <p>
                        <strong>Họ Tên:</strong> <?php echo $customer['name']; ?><br>
                        <strong>Email:</strong> <?php echo $customer['email']; ?><br>
                        <strong>Số điện thoại:</strong> <?php echo !empty($customer['phone']) ? $customer['phone'] : 'N/A'; ?><br>
                        <strong>Địa chỉ:</strong> <?php echo !empty($customer['address']) ? nl2br($customer['address']) : 'N/A'; ?>
                    </p>
                </div>
            </div>
            
            <h5>Đặt hàng</h5>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width: 60px;">Hình ảnh</th>
                            <th>Sách</th>
                            <th>Giá</th>
                            <th>Số lượng</th>
                            <th>Tổng cộng</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order_items as $item): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($item['image'])): ?>
                                        <img src="<?php echo BASE_URL; ?>/uploads/books/<?php echo $item['image']; ?>" alt="<?php echo $item['title']; ?>" class="img-thumbnail" style="max-width: 50px;">
                                    <?php else: ?>
                                        <img src="https://via.placeholder.com/50x70?text=No+Image" alt="No Image" class="img-thumbnail">
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>/book_details.php?id=<?php echo $item['book_id']; ?>"><?php echo $item['title']; ?></a><br>
                                    <small class="text-muted"><?php echo $item['author']; ?></small>
                                </td>
                                <td><?php echo format_price($item['price']); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td><?php echo format_price($item['price'] * $item['quantity']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" class="text-end"><strong>Tổng cộng:</strong></td>
                            <td><strong><?php echo format_price($order_details['total_amount']); ?></strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- Orders List -->
    <h1><?php echo $page_title; ?></h1>
    
    <?php if (empty($orders)): ?>
        <div class="alert alert-info">
            <p>Bạn vẫn chưa đặt hàng nào!</p>
            <a href="<?php echo BASE_URL; ?>/books.php" class="btn btn-primary mt-2">Bắt đầu mua sắm</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Mã đơn hàng</th>
                        <th>Ngày đặt hàng</th>
                        <th>Số lượng</th>
                        <th>Trạng thái</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?php echo $order['id']; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></td>

                            <td><?php echo format_price($order['total_amount']); ?></td>
                            <td>
                                <?php if ($order['status'] == 'pending'): ?>
                                    <span class="badge bg-warning">Chưa giải quyết</span>
                                <?php elseif ($order['status'] == 'processing'): ?>
                                    <span class="badge bg-info">Đang xử lý</span>
                                <?php elseif ($order['status'] == 'completed'): ?>
                                    <span class="badge bg-success">Hoàn thành</span>
                                <?php elseif ($order['status'] == 'cancelled'): ?>
                                    <span class="badge bg-danger">Đã hủy</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?php echo BASE_URL; ?>/orders.php?view=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">Xem chi tiết</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php include('includes/footer.php'); ?>