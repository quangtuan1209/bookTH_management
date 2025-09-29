<?php
$page_title = "Hồ sơ cá nhân";
include('includes/header.php');

// Redirect to login if not logged in
if (!is_logged_in()) {
    redirect(BASE_URL . '/login.php?redirect=profile.php');
}

// Get customer info
$customer_id = $_SESSION['user_id'];
$customer = get_customer_by_id($conn, $customer_id);

// Initialize messages
$success_message = '';
$error_message = '';

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // 1. Update profile form
    if (isset($_POST['update_profile'])) {
        $name = isset($_POST['name']) ? sanitize($_POST['name']) : '';
        $email = isset($_POST['email']) ? sanitize($_POST['email']) : '';
        $phone = isset($_POST['phone']) ? sanitize($_POST['phone']) : '';
        $address = isset($_POST['address']) ? sanitize($_POST['address']) : '';

        if (empty($name) || empty($email)) {
            $error_message = "Tên và email là những trường bắt buộc!";
        } else {
            try {
                $stmt = $conn->prepare("UPDATE customers SET name = :name, email = :email, phone = :phone, address = :address WHERE id = :id");
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':address', $address);
                $stmt->bindParam(':id', $customer_id, PDO::PARAM_INT);
                $stmt->execute();

                $success_message = "Hồ sơ được cập nhật thành công!";

                // Update customer info in memory
                $customer['name'] = $name;
                $customer['email'] = $email;
                $customer['phone'] = $phone;
                $customer['address'] = $address;
            } catch (PDOException $e) {
                $error_message = "Error: " . $e->getMessage();
            }
        }
    }

    // 2. Change password form
    elseif (isset($_POST['change_password'])) {
        $current_password = isset($_POST['current_password']) ? $_POST['current_password'] : '';
        $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
        $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error_message = "Tất cả các trường mật khẩu đều bắt buộc!";
        } elseif ($new_password != $confirm_password) {
            $error_message = "Mật khẩu mới không khớp!";
        } elseif (strlen($new_password) < 6) {
            $error_message = "Mật khẩu mới phải dài ít nhất 6 ký tự!";
        } else {
            try {
                // Verify current password
                $stmt = $conn->prepare("SELECT password FROM users WHERE id = :id");
                $stmt->bindParam(':id', $customer_id, PDO::PARAM_INT);
                $stmt->execute();
                $user = $stmt->fetch();

                if ($user && password_verify($current_password, $user['password'])) {
                    // Update password
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password = :password WHERE id = :id");
                    $stmt->bindParam(':password', $hashed_password);
                    $stmt->bindParam(':id', $customer_id, PDO::PARAM_INT);
                    $stmt->execute();

                    $success_message = "Thay đổi mật khẩu thành công!";
                } else {
                    $error_message = "Mật khẩu hiện tại không đúng!";
                }
            } catch (PDOException $e) {
                $error_message = "Error: " . $e->getMessage();
            }
        }
    }
}

// Get order statistics
try {
    $stmt = $conn->prepare("SELECT 
                            COUNT(*) as total_orders, 
                            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
                            SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END) as total_spent
                            FROM orders 
                            WHERE customer_id = :customer_id");
    $stmt->bindParam(':customer_id', $customer_id, PDO::PARAM_INT);
    $stmt->execute();
    $order_stats = $stmt->fetch();
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
    $order_stats = [
        'total_orders' => 0,
        'completed_orders' => 0,
        'total_spent' => 0
    ];
}
?>

<h1><?php echo $page_title; ?></h1>

<?php if (!empty($success_message)): ?>
    <div class="alert alert-success"><?php echo $success_message; ?></div>
<?php endif; ?>

<?php if (!empty($error_message)): ?>
    <div class="alert alert-danger"><?php echo $error_message; ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Thông tin tài khoản</h5>
            </div>
            <div class="card-body">
                <p><strong>Họ tên:</strong> <?php echo $_SESSION['username']; ?></p>
                <p><strong>Loại tài khoản:</strong> <?php echo ucfirst($_SESSION['user_role']); ?></p>

                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                        <i class="fas fa-key me-2"></i>Thay đổi mật khẩu
                    </button>
                    <a href="<?php echo BASE_URL; ?>/orders.php" class="btn btn-outline-primary">
                        <i class="fas fa-list me-2"></i>Xem đơn hàng 
                    </a>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Tóm tắt đơn hàng</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <h4><?php echo $order_stats['total_orders']; ?></h4>
                        <p class="text-muted">Tổng số đơn hàng</p>
                    </div>
                    <div class="col-6">
                        <h4><?php echo $order_stats['completed_orders']; ?></h4>
                        <p class="text-muted">Hoàn thành</p>
                    </div>
                </div>
                <hr>
                <div class="text-center">
                    <h5>Tổng số tiền đã thanh toán</h5>
                    <h3 class="text-success"><?php echo format_price($order_stats['total_spent']); ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Thông tin cá nhân</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label form-required">Họ tên</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo $customer['name']; ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label form-required">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo $customer['email']; ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Số điện thoại</label>
                        <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo $customer['phone']; ?>">
                    </div>

                    <div class="mb-3">
                        <label for="address" class="form-label">Địa chỉ giao hàng</label>
                        <textarea class="form-control" id="address" name="address" rows="3"><?php echo $customer['address']; ?></textarea>
                    </div>

                    <button type="submit" name="update_profile" class="btn btn-primary">Cập nhật hồ sơ</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Change Password Modal -->
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="changePasswordModalLabel">Thay đổi mật khẩu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Mật khẩu hiện tại</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label">Mật khẩu mới</label>
                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Nhập lại mật khẩu mới</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Huỷ</button>
                    <button type="submit" name="change_password" class="btn btn-primary">Thay đổi mật khẩu</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include('includes/footer.php'); ?>
