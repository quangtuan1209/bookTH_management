<?php
$page_title = "Quản lý đơn hàng";
require_once(__DIR__ . '/../config/database.php');
include('../includes/admin_header.php');

// Handle order actions
$view_id = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$customer_id = isset($_GET['customer']) ? (int)$_GET['customer'] : 0;
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';

// Update order status
if (isset($_POST['update_status']) && isset($_POST['order_id']) && isset($_POST['status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = sanitize($_POST['status']);
    
    try {
        $stmt = $conn->prepare("UPDATE orders SET status = :status WHERE id = :id");
        $stmt->bindParam(':status', $new_status);
        $stmt->bindParam(':id', $order_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $success_message = "Trạng thái đơn hàng đã được cập nhật thành công!";
    } catch(PDOException $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}
if (isset($_POST['delete_order_id'])) {
    $delete_id = (int)$_POST['delete_order_id'];
    try {
        $stmt = $conn->prepare("UPDATE orders SET isdeleted = 1 WHERE id = :id");
        $stmt->bindParam(':id', $delete_id, PDO::PARAM_INT);
        $stmt->execute();
        $success_message = "Đơn hàng đã được xóa thành công!";
    } catch(PDOException $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Get order details
$order_details = null;
$order_items = [];
if ($view_id) {
    try {
        $stmt = $conn->prepare("SELECT o.*, c.name as customer_name, c.email as customer_email, 
                                c.phone as customer_phone, c.address as customer_address 
                                FROM orders o 
                                JOIN customers c ON o.customer_id = c.id 
                                WHERE o.id = :id");
        $stmt->bindParam(':id', $view_id, PDO::PARAM_INT);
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
        } else {
            redirect(BASE_URL . '/admin/orders.php');
        }
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}

// Get all orders with search and pagination
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

try {
    $query = "SELECT o.*, c.name as customer_name 
          FROM orders o 
          JOIN customers c ON o.customer_id = c.id 
          WHERE o.isdeleted = 0";
    $params = [];
    if (!empty($search)) {
        $query .= " AND (o.id LIKE :search OR c.name LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    if (!empty($status)) {
        $query .= " AND o.status = :status";
        $params[':status'] = $status;
    }
    
    if ($customer_id) {
        $query .= " AND o.customer_id = :customer_id";
        $params[':customer_id'] = $customer_id;
    }
    
    $query .= " ORDER BY o.order_date DESC LIMIT :offset, :limit";
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
    $stmt->execute();
    $orders = $stmt->fetchAll();
    
    // Count total orders for pagination
    $query_count = "SELECT COUNT(*) as total 
                FROM orders o 
                JOIN customers c ON o.customer_id = c.id 
                WHERE o.isdeleted = 0";
    if (!empty($search)) { 
        $query_count .= " AND (o.id LIKE :search OR c.name LIKE :search)";
    }
    if (!empty($status)) {
        $query_count .= " AND o.status = :status";
    }
    if ($customer_id) {
        $query_count .= " AND o.customer_id = :customer_id";
    }
    
    $stmt_count = $conn->prepare($query_count);
    if (!empty($search)) {
        $stmt_count->bindValue(':search', "%$search%");
    }
    if (!empty($status)) {
        $stmt_count->bindValue(':status', $status);
    }
    if ($customer_id) {
        $stmt_count->bindValue(':customer_id', $customer_id);
    }
    $stmt_count->execute();
    $count_result = $stmt_count->fetch();
    $total_orders = $count_result['total'];
    $total_pages = ceil($total_orders / $per_page);
    
    // Get customer name if filtering by customer
    $customer_name = '';
    if ($customer_id) {
        $stmt = $conn->prepare("SELECT name FROM customers WHERE id = :id");
        $stmt->bindParam(':id', $customer_id, PDO::PARAM_INT);
        $stmt->execute();
        $customer = $stmt->fetch();
        if ($customer) {
            $customer_name = $customer['name'];
        }
    }
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
    $orders = [];
    $total_pages = 0;
}
?>

<?php if ($view_id && $order_details): ?>
    <!-- Order Details View -->
    <div class="mb-4">
        <a href="<?php echo BASE_URL;?>/admin/orders.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Quay lại Đơn hàng
        </a>
    </div>
    
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Đặt hàng#<?php echo $order_details['id']; ?></h5>
                    <span class="badge bg-<?php 
                        if ($order_details['status'] == 'pending') echo 'warning';
                        elseif ($order_details['status'] == 'processing') echo 'info';
                        elseif ($order_details['status'] == 'completed') echo 'success';
                        elseif ($order_details['status'] == 'cancelled') echo 'danger';
                    ?>">
                        <?php echo ucfirst($order_details['status']); ?>
                    </span>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6>Thông tin đơn hàng</h6>
                            <p>
                                <strong>Ngày đặt hàng:</strong> <?php echo date('d/m/Y H:i', strtotime($order_details['order_date'])); ?><br>
                                <strong>Trạng thái:</strong> <?php echo ucfirst($order_details['status']); ?><br>
                                <strong>Tổng số tiền:</strong> <?php echo format_price($order_details['total_amount']); ?>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <h6>Thông tin khách hàng</h6>
                            <p>
                                <strong>Họ tên:</strong> <?php echo $order_details['customer_name']; ?><br>
                                <strong>Email:</strong> <?php echo $order_details['customer_email']; ?><br>
                                <strong>Số điện thoại:</strong> <?php echo !empty($order_details['customer_phone']) ? $order_details['customer_phone'] : 'N/A'; ?><br>
                                <strong>Địa chỉ:</strong> <?php echo !empty($order_details['customer_address']) ? nl2br($order_details['customer_address']) : 'N/A'; ?>
                            </p>
                        </div>
                    </div>
                    
                    <h6>Đơn đặt hàng</h6>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">Ảnh</th>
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
                                                <img src="<?php echo BASE_URL;?>/uploads/books/<?php echo $item['image']; ?>" alt="<?php echo $item['title']; ?>" class="img-thumbnail" style="max-width: 50px;">
                                            <?php else: ?>
                                                <img src="https://via.placeholder.com/50x70?text=No+Image" alt="No Image" class="img-thumbnail">
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo $item['title']; ?></strong><br>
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
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Cập nhật trạng thái đơn hàng</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success"><?php echo $success_message; ?></div>
                    <?php endif; ?>
                    
                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger"><?php echo $error_message; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="order_id" value="<?php echo $order_details['id']; ?>">
                        
                        <div class="mb-3">
                            <label for="status" class="form-label">Trạng thái đơn hàng</label>
                            <select class="form-select" id="status" name="status">
                                <option value="pending" <?php echo $order_details['status'] == 'pending' ? 'selected' : ''; ?>>Chưa giải quyết</option>
                                <option value="processing" <?php echo $order_details['status'] == 'processing' ? 'selected' : ''; ?>>Đang xử lý</option>
                                <option value="completed" <?php echo $order_details['status'] == 'completed' ? 'selected' : ''; ?>>Đã hoàn thành</option>
                                <option value="cancelled" <?php echo $order_details['status'] == 'cancelled' ? 'selected' : ''; ?>>Đã huỷ</option>
                            </select>
                             
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" name="update_status" class="btn btn-primary">Cập nhật trạng thái</button>
                        </div>
                    </form>
                    
                    <hr>
                    
                    <div class="d-grid gap-2">
                        <a href="<?php echo BASE_URL;?>/admin/customers.php?view=<?php echo $order_details['customer_id']; ?>" class="btn btn-outline-primary">
                            <i class="fas fa-user me-2"></i>Xem Khách hàng
                        </a>
                        
                        <button class="btn btn-outline-secondary" onclick="window.print()">
                            <i class="fas fa-print me-2"></i>In đơn hàng
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- Orders List -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <?php if ($customer_id && !empty($customer_name)): ?>
                        Đơn đặt hàng cho <?php echo $customer_name; ?>
                    <?php elseif (!empty($status)): ?>
                        <?php echo ucfirst($status); ?> Đơn hàng
                    <?php else: ?>
                        Tất cả đơn hàng
                    <?php endif; ?>
                </h5>
                <div class="d-flex">
                    <form action="" method="GET" class="d-flex me-2">
                        <?php if ($customer_id): ?>
                            <input type="hidden" name="customer" value="<?php echo $customer_id; ?>">
                        <?php endif; ?>
                        <input type="text" name="search" class="form-control me-2" placeholder="Tìm kiếm theo ID đơn hàng hoặc khách hàng" value="<?php echo $search; ?>">
                        <button type="submit" class="btn btn-outline-primary">Tìm kiếm</button>
                    </form>
                    <?php if (empty($status) && empty($customer_id)): ?>
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="filterDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                Lọc
                            </button>
                            <ul class="dropdown-menu" aria-labelledby="filterDropdown">
                                <li><a class="dropdown-item" href="<?php echo BASE_URL;?>/admin/orders.php">Tất cả đơn hàng</a></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_URL;?>/admin/orders.php?status=pending">Đơn hàng đang chờ xử lý</a></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_URL;?>/admin/orders.php?status=processing">Đang xử lý đơn hàng</a></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_URL;?>/admin/orders.php?status=completed">Đơn hàng đã hoàn thành</a></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_URL;?>/admin/orders.php?status=cancelled">Đơn hàng đã huỷ</a></li>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($orders)): ?>
                <div class="alert alert-info">Không tìm thấy đơn hàng.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Mã đơn hàng</th>
                                <th>Khách hàng</th>
                                <th>Ngày đặt</th>
                                <th>Số lượng</th>
                                <th>Trạng thái</th>
                                <th>Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo $order['customer_name']; ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></td>
                                    <td><?php echo format_price($order['total_amount']); ?></td>
                                    <td>
                                        <?php if ($order['status'] == 'pending'): ?>
                                            <span class="badge bg-warning">Chưa giải quyết</span>
                                        <?php elseif ($order['status'] == 'processing'): ?>
                                            <span class="badge bg-info">Đang xử lý</span>
                                        <?php elseif ($order['status'] == 'completed'): ?>
                                            <span class="badge bg-success">Đã hoàn thành</span>
                                        <?php elseif ($order['status'] == 'cancelled'): ?>
                                            <span class="badge bg-danger">Đã huỷ</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo BASE_URL;?>/admin/orders.php?view=<?php echo $order['id']; ?>" 
                                        class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip" title="Xem chi tiết">
                                            <i class="fas fa-eye"></i>
                                        </a>            
                                        <form method="POST" action="" style="display:inline;" 
                                            onsubmit="return confirm('Bạn có chắc muốn xóa đơn hàng này không?');">
                                            <input type="hidden" name="delete_order_id" value="<?php echo $order['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" data-bs-toggle="tooltip" title="Xóa đơn hàng">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status) ? '&status=' . $status : ''; ?><?php echo $customer_id ? '&customer=' . $customer_id : ''; ?>">Mô tả</a>
                                </li>
                            <?php else: ?>
                                <li class="page-item disabled">
                                    <a class="page-link" href="#">Mô tả</a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status) ? '&status=' . $status : ''; ?><?php echo $customer_id ? '&customer=' . $customer_id : ''; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status) ? '&status=' . $status : ''; ?><?php echo $customer_id ? '&customer=' . $customer_id : ''; ?>">Tiếp</a>
                                </li>
                            <?php else: ?>
                                <li class="page-item disabled">
                                    <a class="page-link" href="#">Tiếp</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php include('../includes/admin_footer.php'); ?>
