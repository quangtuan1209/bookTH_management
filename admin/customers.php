<?php
$page_title = "Quản lý khách hàng";
require_once(__DIR__ . '/../config/database.php');
include('../includes/admin_header.php');

// Handle customer actions
$view_id = isset($_GET['view']) ? (int)$_GET['view'] : 0;

// Get customer details
$customer_details = null;
if ($view_id) {
    try {
        $stmt = $conn->prepare("SELECT c.*, u.username, u.role 
                                FROM customers c 
                                JOIN users u ON c.id = u.id 
                                WHERE c.id = :id");
        $stmt->bindParam(':id', $view_id, PDO::PARAM_INT);
        $stmt->execute();
        $customer_details = $stmt->fetch();
        
        if ($customer_details) {
            // Get customer orders
            $stmt = $conn->prepare("SELECT * FROM orders WHERE customer_id = :id and isdeleted = 0 ORDER BY order_date DESC");
            $stmt->bindParam(':id', $view_id, PDO::PARAM_INT);
            $stmt->execute();
            $customer_orders = $stmt->fetchAll();
        } else {
            redirect(BASE_URL.'/admin/customers.php');
        }
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
if (isset($_POST['delete_customer_id'])) {
    $delete_id = (int)$_POST['delete_customer_id'];
    $stmt = $conn->prepare("UPDATE customers SET isdeleted = 1 WHERE id = :id");
    $stmt->bindParam(':id', $delete_id, PDO::PARAM_INT);
    $stmt->execute();
    header("Location: customers.php");
    exit;
}
// Get all customers with search and pagination
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

try {
    $query = "SELECT c.*, u.username, COUNT(o.id) AS order_count, 
              SUM(CASE WHEN o.status = 'completed' THEN o.total_amount ELSE 0 END) AS total_spent
              FROM customers c 
              JOIN users u ON c.id = u.id
              LEFT JOIN orders o ON c.id = o.customer_id
              WHERE c.isdeleted = 0";
    $params = [];
    
    if (!empty($search)) {
        $query .= " WHERE c.name LIKE :search OR c.email LIKE :search OR c.phone LIKE :search OR u.username LIKE :search";
        $params[':search'] = "%$search%";
    }
    
    $query .= " GROUP BY c.id ORDER BY c.id DESC LIMIT :offset, :limit";
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
    $stmt->execute();
    $customers = $stmt->fetchAll();
    
    // Count total customers for pagination
    $query_count = "SELECT COUNT(*) as total FROM customers c JOIN users u ON c.id = u.id WHERE c.isdeleted = 0";
    if (!empty($search)) {
        $query_count .= " WHERE c.name LIKE :search OR c.email LIKE :search OR c.phone LIKE :search OR u.username LIKE :search";
    }
    
    $stmt_count = $conn->prepare($query_count);
    if (!empty($search)) {
        $stmt_count->bindValue(':search', "%$search%");
    }
    $stmt_count->execute();
    $count_result = $stmt_count->fetch();
    $total_customers = $count_result['total'];
    $total_pages = ceil($total_customers / $per_page);
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
    $customers = [];
    $total_pages = 0;
}
?>

<?php if ($view_id && $customer_details): ?>
    <!-- Customer Details View -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Thông tin khách hàng</h5>
                </div>
                <div class="card-body">
                    <table class="table">
                        <tr>
                            <th style="width: 30%;">Tên tài khoản</th>
                            <td><?php echo $customer_details['username']; ?></td>
                        </tr>
                        <tr>
                            <th>Họ tên</th>
                            <td><?php echo $customer_details['name']; ?></td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td><?php echo $customer_details['email']; ?></td>
                        </tr>
                        <tr>
                            <th>Số điện thoại</th>
                            <td><?php echo !empty($customer_details['phone']) ? $customer_details['phone'] : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <th>Địa chỉ</th>
                            <td><?php echo !empty($customer_details['address']) ? nl2br($customer_details['address']) : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <th>Ngày đăng ký</th>
                            <td><?php echo !empty($customer_details['created_at']) ? date('d/m/Y ', strtotime($customer_details['created_at'])) : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <th>Vai trò</th>
                            <td>
                                <span class="badge bg-<?php echo $customer_details['role'] == 'admin' ? 'danger' : 'primary'; ?>">
                                    <?php echo ucfirst($customer_details['role']); ?>
                                </span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Thông tin đặt hàng</h5>
                </div>
                <div class="card-body">
                    <?php
                    $total_orders = count($customer_orders);
                    $completed_orders = 0;
                    $pending_orders = 0;
                    $total_spent = 0;
                    
                    foreach ($customer_orders as $order) {
                        if ($order['status'] == 'completed') {
                            $completed_orders++;
                            $total_spent += $order['total_amount'];
                        } else if ($order['status'] == 'pending' || $order['status'] == 'processing') {
                            $pending_orders++;
                        }
                    }
                    ?>
                    
                    <div class="row text-center">
                        <div class="col-4">
                            <h5><?php echo $total_orders; ?></h5>
                            <p class="text-muted">Tổng số đơn hàng</p>
                        </div>
                        <div class="col-4">
                            <h5><?php echo $completed_orders; ?></h5>
                            <p class="text-muted">Hoàn thành</p>
                        </div>
                        <div class="col-4">
                            <h5><?php echo $pending_orders; ?></h5>
                            <p class="text-muted">Chưa giải quyết</p>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="text-center mb-3">
                        <h5>Tổng số tiền đã thanh toán</h5>
                        <h3 class="text-success"><?php echo format_price($total_spent); ?></h3>
                    </div>
                    
                    <?php if ($total_orders > 0): ?>
                        <div class="d-grid">
                            <a href="<?php echo BASE_URL;?>/admin/orders.php?customer=<?php echo $view_id; ?>" class="btn btn-outline-primary">Xem tất cả đơn hàng</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Orders -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Đơn hàng gần đây</h5>
        </div>
        <div class="card-body">
            <?php if (empty($customer_orders)): ?>
                <div class="alert alert-info">Khách hàng này chưa có đơn hàng nào.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Mã đơn hàng</th>
                                <th>Ngày đặt</th>
                                <th>Số lượng</th>
                                <th>Trạng thái</th>
                                <th>Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customer_orders as $order): ?>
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
                                            <span class="badge bg-success">Đã hoàn thành</span>
                                        <?php elseif ($order['status'] == 'cancelled'): ?>
                                            <span class="badge bg-danger">Đã hủy</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo BASE_URL; ?>/admin/orders.php?view=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">Xem chi tiết</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="mt-4">
        <a href="<?php echo BASE_URL; ?>/admin/customers.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Quay lại
        </a>
    </div>
<?php else: ?>
    <!-- Customers List -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Tất cả khách hàng</h5>
                <form class="d-flex" action="" method="GET">
                    <div class="input-group input-group-sm" style="width: 250px;">
                        <input type="text" class="form-control" name="search" value="<?php echo $search; ?>" placeholder="Tìm kiếm theo tên, email hoặc tên người dùng">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($customers)): ?>
                <div class="alert alert-info">Không tìm thấy khách hàng!</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tên người dùng</th>
                                <th>Họ tên</th>
                                <th>Email</th>
                                <th>Đặt hàng</th>
                                <th>Tổng chi tiêu</th>
                                <th>Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $customer): ?>
                                <tr>
                                    <td><?php echo $customer['id']; ?></td>
                                    <td><?php echo $customer['username']; ?></td>
                                    <td><?php echo $customer['name']; ?></td>
                                    <td><?php echo $customer['email']; ?></td>
                                    <td><?php echo $customer['order_count']; ?></td>
                                    <td><?php echo format_price($customer['total_spent'] ?? 0); ?></td>
                                    <td>
                                        <a href="<?php echo BASE_URL; ?>/admin/customers.php?view=<?php echo $customer['id']; ?>" 
                                        class="btn btn-sm btn-outline-primary" 
                                        data-bs-toggle="tooltip" 
                                        title="Xem chi tiết">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <form method="POST" action="" style="display:inline;">
                                            <input type="hidden" name="delete_customer_id" value="<?php echo $customer['id']; ?>">
                                            <button type="submit" 
                                                    class="btn btn-sm btn-outline-danger" 
                                                    data-bs-toggle="tooltip" 
                                                    title="Xóa"
                                                    onclick="return confirm('Bạn có chắc muốn xóa khách hàng này không?');">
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
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">Mô tả</a>
                                </li>
                            <?php else: ?>
                                <li class="page-item disabled">
                                    <a class="page-link" href="#">Mô tả</a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">Tiếp</a>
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
