<?php
// Xóa thông báo lỗi cũ nếu không phải là POST request
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    // Xóa biến lỗi khỏi session (nếu có)
    if (isset($_SESSION['login_error'])) {
        unset($_SESSION['login_error']);
    }
}

$page_title = "Đăng nhập";
include('includes/header.php');

// If already logged in, redirect to home
if (is_logged_in()) {
    redirect(BASE_URL . '/');
}

// Get redirect URL if provided
$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : '';

// Chỉ xử lý khi form được submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = isset($_POST['username']) ? sanitize($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    if (empty($username) || empty($password)) {
        $_SESSION['login_error'] = "Vui lòng nhập tên người dùng và mật khẩu!";
    } else {
        // Attempt to log in
        if (login($conn, $username, $password)) {
            // Xóa lỗi nếu đăng nhập thành công
            if (isset($_SESSION['login_error'])) {
                unset($_SESSION['login_error']);
            }
            
            // Redirect to appropriate page
            if (!empty($redirect)) {
                redirect(BASE_URL . '/' . $redirect);
            } else if (is_admin()) {
                redirect(BASE_URL . '/admin/dashboard.php');
            } else {
                redirect(BASE_URL . '/');
            }
            exit;
        } else {
            $_SESSION['login_error'] = "Tên người dùng hoặc mật khẩu không hợp lệ!";
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="mb-0"><?php echo $page_title; ?></h3>
            </div>
            <div class="card-body">
                <?php if (isset($_SESSION['login_error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['login_error']; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="username" class="form-label">Tên tài khoản</label>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Nhập tài khoản" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Mật khẩu</label>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Nhập mật khẩu" required>
                    </div>
                    <?php if (!empty($redirect)): ?>
                        <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">
                    <?php endif; ?>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Đăng nhập</button>
                    </div>
                </form>
                
                <div class="mt-4 text-center">
                    <p>Bạn chưa có tài khoản? <a href="<?php echo BASE_URL; ?>/register.php<?php echo !empty($redirect) ? '?redirect=' . htmlspecialchars($redirect) : ''; ?>">Đăng ký</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Thêm script để tự động xóa thông báo lỗi sau khi trang load
document.addEventListener('DOMContentLoaded', function() {
    // Xóa thông báo lỗi khi người dùng bắt đầu nhập vào form
    document.querySelectorAll('input').forEach(function(input) {
        input.addEventListener('input', function() {
            var alertElement = document.querySelector('.alert');
            if (alertElement) {
                alertElement.style.display = 'none';
            }
        });
    });
});
</script>

<?php include('includes/footer.php'); ?>