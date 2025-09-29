<?php
$page_title = "Quản lý trang giới thiệu";
$page_action_btn = "Cập nhật";
$page_action_url = "#";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Kiểm tra quyền admin
if (!is_logged_in() || !is_admin()) {
    header('Location: ../login.php');
    exit;
}
global $conn;

$success_message = '';
$error_message = '';

// Xử lý cập nhật dữ liệu
if ($_POST) {
    try {
        $stmt = $conn->prepare("UPDATE about_page SET 
            hero_title = ?, 
            hero_subtitle = ?, 
            story_title = ?, 
            story_content = ?, 
            vision_title = ?, 
            vision_content = ?, 
            mission_title = ?, 
            mission_content = ?, 
            contact_address = ?, 
            contact_phone = ?, 
            contact_email = ?, 
            contact_hours = ?, 
            stats_books = ?, 
            stats_customers = ?, 
            stats_orders = ?, 
            stats_satisfaction = ?,
            updated_at = NOW()
            WHERE id = 1");
        
        $result = $stmt->execute([
            $_POST['hero_title'],
            $_POST['hero_subtitle'], 
            $_POST['story_title'],
            $_POST['story_content'],
            $_POST['vision_title'],
            $_POST['vision_content'],
            $_POST['mission_title'],
            $_POST['mission_content'],
            $_POST['contact_address'],
            $_POST['contact_phone'],
            $_POST['contact_email'],
            $_POST['contact_hours'],
            $_POST['stats_books'],
            $_POST['stats_customers'],
            $_POST['stats_orders'],
            $_POST['stats_satisfaction']
        ]);
        
        if ($result) {
            $success_message = "Cập nhật thông tin trang giới thiệu thành công!";
        } else {
            $error_message = "Có lỗi xảy ra khi cập nhật dữ liệu.";
        }
    } catch (PDOException $e) {
        $error_message = "Lỗi database: " . $e->getMessage();
    }
}

// Lấy dữ liệu hiện tại
$stmt = $conn->prepare("SELECT * FROM about_page WHERE id = 1");
$stmt->execute();
$about_data = $stmt->fetch(PDO::FETCH_ASSOC);

// Nếu chưa có dữ liệu, tạo record mặc định
if (!$about_data) {
    $insert_stmt = $conn->prepare("INSERT INTO about_page (hero_title, hero_subtitle, story_title, story_content, vision_title, vision_content, mission_title, mission_content, contact_address, contact_phone, contact_email, contact_hours, stats_books, stats_customers, stats_orders, stats_satisfaction) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $insert_stmt->execute([
        'Về TH Book Store',
        'Hành trình khám phá tri thức cùng chúng tôi',
        'Câu chuyện của chúng tôi',
        'TH Book Store được thành lập với sứ mệnh lan tỏa tri thức và nuôi dưỡng văn hóa đọc trong cộng đồng Việt Nam.',
        'Tầm nhìn',
        'Trở thành nền tảng sách điện tử hàng đầu Việt Nam, kết nối độc giả với hàng triệu đầu sách chất lượng từ khắp nơi trên thế giới.',
        'Sứ mệnh', 
        'Democratize knowledge - Dân chủ hóa tri thức, giúp mọi người dễ dàng tiếp cận với sách hay và nuôi dưỡng thói quen đọc sách.',
        'Số 60, thôn Trung, Liên Trung, Đan Phượng, Hà Nội',
        '0345579592',
        'admin@gmail.com',
        'Thứ 2 - Chủ nhật: 8:00 - 22:00',
        '5000+',
        '10000+', 
        '50000+',
        '99%'
    ]);
    
    // Lấy lại dữ liệu vừa tạo
    $stmt = $conn->prepare("SELECT * FROM about_page WHERE id = 1");
    $stmt->execute();
    $about_data = $stmt->fetch(PDO::FETCH_ASSOC);
}

include('../includes/admin_header.php');
?>

<div class="container-fluid px-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Quản lý trang giới thiệu</li>
        </ol>
    </nav>

    <!-- Messages -->
    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?= $success_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?= $error_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Main Form -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-edit me-2"></i>Chỉnh sửa nội dung trang giới thiệu
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <!-- Hero Section -->
                            <div class="col-12">
                                <h6 class="fw-bold text-primary mb-3">
                                    <i class="fas fa-star me-2"></i>Phần Hero (Banner chính)
                                </h6>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tiêu đề Hero</label>
                                <input type="text" class="form-control" name="hero_title" 
                                       value="<?= htmlspecialchars($about_data['hero_title']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phụ đề Hero</label>
                                <input type="text" class="form-control" name="hero_subtitle" 
                                       value="<?= htmlspecialchars($about_data['hero_subtitle']) ?>" required>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row">
                            <!-- Story Section -->
                            <div class="col-12">
                                <h6 class="fw-bold text-primary mb-3">
                                    <i class="fas fa-book me-2"></i>Phần câu chuyện
                                </h6>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tiêu đề câu chuyện</label>
                                <input type="text" class="form-control" name="story_title" 
                                       value="<?= htmlspecialchars($about_data['story_title']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nội dung câu chuyện</label>
                                <textarea class="form-control" name="story_content" rows="3" required><?= htmlspecialchars($about_data['story_content']) ?></textarea>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row">
                            <!-- Vision & Mission -->
                            <div class="col-12">
                                <h6 class="fw-bold text-primary mb-3">
                                    <i class="fas fa-eye me-2"></i>Tầm nhìn & Sứ mệnh
                                </h6>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tiêu đề tầm nhìn</label>
                                <input type="text" class="form-control" name="vision_title" 
                                       value="<?= htmlspecialchars($about_data['vision_title']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nội dung tầm nhìn</label>
                                <textarea class="form-control" name="vision_content" rows="3" required><?= htmlspecialchars($about_data['vision_content']) ?></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tiêu đề sứ mệnh</label>
                                <input type="text" class="form-control" name="mission_title" 
                                       value="<?= htmlspecialchars($about_data['mission_title']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nội dung sứ mệnh</label>
                                <textarea class="form-control" name="mission_content" rows="3" required><?= htmlspecialchars($about_data['mission_content']) ?></textarea>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row">
                            <!-- Contact Information -->
                            <div class="col-12">
                                <h6 class="fw-bold text-primary mb-3">
                                    <i class="fas fa-phone me-2"></i>Thông tin liên hệ
                                </h6>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Địa chỉ</label>
                                <textarea class="form-control" name="contact_address" rows="2" required><?= htmlspecialchars($about_data['contact_address']) ?></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Số điện thoại</label>
                                <input type="text" class="form-control" name="contact_phone" 
                                       value="<?= htmlspecialchars($about_data['contact_phone']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="contact_email" 
                                       value="<?= htmlspecialchars($about_data['contact_email']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Giờ làm việc</label>
                                <input type="text" class="form-control" name="contact_hours" 
                                       value="<?= htmlspecialchars($about_data['contact_hours']) ?>" required>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row">
                            <!-- Statistics -->
                            <div class="col-12">
                                <h6 class="fw-bold text-primary mb-3">
                                    <i class="fas fa-chart-bar me-2"></i>Thống kê hiển thị
                                </h6>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Số đầu sách</label>
                                <input type="text" class="form-control" name="stats_books" 
                                       value="<?= htmlspecialchars($about_data['stats_books']) ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Số khách hàng</label>
                                <input type="text" class="form-control" name="stats_customers" 
                                       value="<?= htmlspecialchars($about_data['stats_customers']) ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Số đơn hàng</label>
                                <input type="text" class="form-control" name="stats_orders" 
                                       value="<?= htmlspecialchars($about_data['stats_orders']) ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Tỷ lệ hài lòng</label>
                                <input type="text" class="form-control" name="stats_satisfaction" 
                                       value="<?= htmlspecialchars($about_data['stats_satisfaction']) ?>" required>
                            </div>
                        </div>

                        <hr class="my-4">

                        <!-- Action Buttons -->
                        <div class="row">
                            <div class="col-12">
                                <div class="d-flex justify-content-between">
                                    <a href="../about.php" class="btn btn-outline-secondary" target="_blank">
                                        <i class="fas fa-eye me-2"></i>Xem trang giới thiệu
                                    </a>
                                    <div>
                                        <a href="dashboard.php" class="btn btn-outline-secondary me-2">
                                            <i class="fas fa-arrow-left me-2"></i>Quay lại Dashboard
                                        </a>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Cập nhật thông tin
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-save draft functionality (optional)
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    const inputs = form.querySelectorAll('input, textarea');
    
    // Load saved data from localStorage
    inputs.forEach(input => {
        const saved = localStorage.getItem('about_page_' + input.name);
        if (saved && input.value === '') {
            input.value = saved;
        }
    });
    
    // Save on input change
    inputs.forEach(input => {
        input.addEventListener('input', function() {
            localStorage.setItem('about_page_' + this.name, this.value);
        });
    });
    
    // Clear localStorage on successful submit
    form.addEventListener('submit', function() {
        inputs.forEach(input => {
            localStorage.removeItem('about_page_' + input.name);
        });
    });
});
</script>

<?php include('../includes/admin_footer.php'); ?>