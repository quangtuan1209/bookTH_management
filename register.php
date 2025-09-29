<?php
$page_title = "Đăng ký";
include('includes/header.php');

// If already logged in, redirect to home
if (is_logged_in()) {
    redirect(BASE_URL . '/');
}

// Get redirect URL if provided
$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : '';

// Handle registration form submission
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = isset($_POST['username']) ? sanitize($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $password_confirm = isset($_POST['password_confirm']) ? $_POST['password_confirm'] : '';
    $name = isset($_POST['name']) ? sanitize($_POST['name']) : '';
    $email = isset($_POST['email']) ? sanitize($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? sanitize($_POST['phone']) : '';
    $address = isset($_POST['address']) ? sanitize($_POST['address']) : '';
    
    // Validate form data
    if (empty($username) || empty($password) || empty($name) || empty($email)) {
        $error = "Please fill in all required fields.";
    } elseif ($password != $password_confirm) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        // Check if username already exists
        try {
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = :username");
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $error = "Username already exists. Please choose another.";
            } else {
                // Begin transaction
                $conn->beginTransaction();
                
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Create user account
                $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (:username, :password, 'customer')");
                $stmt->bindParam(':username', $username);
                $stmt->bindParam(':password', $hashed_password);
                $stmt->execute();
                
                $user_id = $conn->lastInsertId();
                
                // Create customer profile
                $stmt = $conn->prepare("INSERT INTO customers (id, name, email, phone, address) VALUES (:id, :name, :email, :phone, :address)");
                $stmt->bindParam(':id', $user_id);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':address', $address);
                $stmt->execute();
                
                $conn->commit();
                
                // Auto login after registration
                $_SESSION['user_id'] = $user_id;
                $_SESSION['username'] = $username;
                $_SESSION['user_role'] = 'customer';
                
                $success = "Registration successful! You are now logged in.";
                
                // Thay thế header() bằng JavaScript sau 2 giây
                echo "<script>
                    setTimeout(function() {
                        window.location.href = '" . BASE_URL . "/" . (!empty($redirect) ? $redirect : '') . "';
                    }, 2000);
                </script>";
            }
        } catch(PDOException $e) {
            $conn->rollBack();
            $error = "Registration failed: " . $e->getMessage();
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3 class="mb-0"><?php echo $page_title; ?></h3>
            </div>
            <div class="card-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php else: ?>
                    <form method="POST" action="">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="username" class="form-label form-required">Tên tài khoản</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="col-md-6">
                                <label for="name" class="form-label form-required">Họ tên</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="email" class="form-label form-required">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Số điện thoại</label>
                                <input type="tel" class="form-control" id="phone" name="phone">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Địa chỉ</label>
                            <textarea class="form-control" id="address" name="address" rows="3"></textarea>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="password" class="form-label form-required">Mật khẩu</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                                <small class="text-muted">Mật khẩu phải dài ít nhất 6 ký tự.</small>
                            </div>
                            <div class="col-md-6">
                                <label for="password_confirm" class="form-label form-required">Xác nhận mật khẩu</label>
                                <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
                            </div>
                        </div>
                        <?php if (!empty($redirect)): ?>
                            <input type="hidden" name="redirect" value="<?php echo $redirect; ?>">
                        <?php endif; ?>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Đăng ký</button>
                        </div>
                    </form>
                <?php endif; ?>
                
                <div class="mt-4 text-center">
                    <p>Bạn đã có tài khoản? <a href="<?php echo BASE_URL; ?>/login.php<?php echo !empty($redirect) ? '?redirect=' . $redirect : ''; ?>">Đăng nhập</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('includes/footer.php'); ?>