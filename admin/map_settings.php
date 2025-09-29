<?php
$page_title = "Quản lý bản đồ";
$page_action_btn = "Xem bản đồ";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect to login if not logged in
if (!is_logged_in()) {
    header("Location: " . BASE_URL . "/login.php");
    exit();
}

// Check if user is admin
if (!is_admin()) {
    header("Location: " . BASE_URL . "/index.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Get form data
        $map_title = $_POST['map_title'] ?? '';
        $map_description = $_POST['map_description'] ?? '';
        $latitude = floatval($_POST['latitude'] ?? 21.0285);
        $longitude = floatval($_POST['longitude'] ?? 105.8542);
        $zoom_level = intval($_POST['zoom_level'] ?? 15);
        $show_popup = isset($_POST['show_popup']) ? 1 : 0;
        $popup_content = $_POST['popup_content'] ?? '';
        
        // Check if map settings exist
        $check_stmt = $conn->prepare("SELECT id FROM map_settings WHERE id = 1");
        $check_stmt->execute();
        $exists = $check_stmt->fetch();
        
        if ($exists) {
            // Update existing settings
            $update_stmt = $conn->prepare("UPDATE map_settings SET 
                map_title = ?, map_description = ?, latitude = ?, longitude = ?, 
                zoom_level = ?, show_popup = ?, popup_content = ?, updated_at = NOW() 
                WHERE id = 1");
            $update_stmt->execute([
                $map_title, $map_description, $latitude, $longitude, 
                $zoom_level, $show_popup, $popup_content
            ]);
        } else {
            // Insert new settings
            $insert_stmt = $conn->prepare("INSERT INTO map_settings 
                (map_title, map_description, latitude, longitude, zoom_level, show_popup, popup_content, created_at, updated_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
            $insert_stmt->execute([
                $map_title, $map_description, $latitude, $longitude, 
                $zoom_level, $show_popup, $popup_content
            ]);
        }
        
        $success_message = "Cập nhật cài đặt bản đồ thành công!";
        
    } catch (Exception $e) {
        $error_message = "Lỗi: " . $e->getMessage();
    }
}

// Get current map settings
$stmt = $conn->prepare("SELECT * FROM map_settings WHERE id = 1");
$stmt->execute();
$map_data = $stmt->fetch(PDO::FETCH_ASSOC);

// Default values if no data exists
if (!$map_data) {
    $map_data = [
        'map_title' => 'Book Store',
        'map_description' => 'Cửa hàng sách uy tín với hàng ngàn đầu sách đa dạng',
        'latitude' => 21.0285,
        'longitude' => 105.8542,
        'zoom_level' => 15,
        'show_popup' => 1,
        'popup_content' => 'Chào mừng bạn đến với Book Store! Chúng tôi có đầy đủ các loại sách cho mọi độ tuổi.'
    ];
}

include('../includes/admin_header.php');
?>

<div class="container-fluid px-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Quản lý bản đồ</li>
        </ol>
    </nav>

    <!-- Messages -->
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?= $success_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?= $error_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Map Settings Form -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-map-marked-alt me-2"></i>Cài đặt bản đồ
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="map_title" class="form-label">Tiêu đề bản đồ</label>
                                    <input type="text" class="form-control" id="map_title" name="map_title" 
                                           value="<?= htmlspecialchars($map_data['map_title']) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="zoom_level" class="form-label">Mức độ zoom</label>
                                    <select class="form-select" id="zoom_level" name="zoom_level">
                                        <option value="10" <?= $map_data['zoom_level'] == 10 ? 'selected' : '' ?>>10 - Rất rộng</option>
                                        <option value="12" <?= $map_data['zoom_level'] == 12 ? 'selected' : '' ?>>12 - Rộng</option>
                                        <option value="15" <?= $map_data['zoom_level'] == 15 ? 'selected' : '' ?>>15 - Vừa phải</option>
                                        <option value="17" <?= $map_data['zoom_level'] == 17 ? 'selected' : '' ?>>17 - Gần</option>
                                        <option value="19" <?= $map_data['zoom_level'] == 19 ? 'selected' : '' ?>>19 - Rất gần</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="map_description" class="form-label">Mô tả</label>
                            <textarea class="form-control" id="map_description" name="map_description" 
                                      rows="2" required><?= htmlspecialchars($map_data['map_description']) ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="latitude" class="form-label">Vĩ độ (Latitude)</label>
                                    <input type="number" step="0.000001" class="form-control" id="latitude" name="latitude" 
                                           value="<?= $map_data['latitude'] ?>" required>
                                    <div class="form-text">VD: 21.0285 (Hà Nội)</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="longitude" class="form-label">Kinh độ (Longitude)</label>
                                    <input type="number" step="0.000001" class="form-control" id="longitude" name="longitude" 
                                           value="<?= $map_data['longitude'] ?>" required>
                                    <div class="form-text">VD: 105.8542 (Hà Nội)</div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="show_popup" name="show_popup" 
                                       <?= $map_data['show_popup'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="show_popup">
                                    Hiển thị popup khi click vào marker
                                </label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="popup_content" class="form-label">Nội dung popup</label>
                            <textarea class="form-control" id="popup_content" name="popup_content" 
                                      rows="3"><?= htmlspecialchars($map_data['popup_content']) ?></textarea>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="<?= BASE_URL ?>/index.php#map" class="btn btn-outline-secondary" target="_blank">
                                <i class="fas fa-eye me-2"></i>Xem bản đồ
                            </a>
                            <div>
                                <a href="<?= BASE_URL ?>/admin/dashboard.php" class="btn btn-outline-secondary me-2">
                                    <i class="fas fa-arrow-left me-2"></i>Quay lại Dashboard
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Lưu cài đặt
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0">
                        <i class="fas fa-lightbulb me-2"></i>Hướng dẫn
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <h6>📍 Cách lấy tọa độ:</h6>
                        <ol class="small">
                            <li>Mở <a href="https://www.google.com/maps" target="_blank">Google Maps</a></li>
                            <li>Tìm kiếm địa chỉ của bạn</li>
                            <li>Click chuột phải vào vị trí</li>
                            <li>Chọn "What's here?"</li>
                            <li>Copy tọa độ hiển thị</li>
                        </ol>
                    </div>

                    <div class="mb-3">
                        <h6>🗺️ Các thành phố phổ biến:</h6>
                        <ul class="small">
                            <li><strong>Hà Nội:</strong> 21.0285, 105.8542</li>
                            <li><strong>TP.HCM:</strong> 10.8231, 106.6297</li>
                            <li><strong>Đà Nẵng:</strong> 16.0544, 108.2022</li>
                            <li><strong>Hải Phòng:</strong> 20.8449, 106.6881</li>
                            <li><strong>Cần Thơ:</strong> 10.0452, 105.7469</li>
                        </ul>
                    </div>

                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Lưu ý:</strong> Sau khi cập nhật, vào trang chủ để xem bản đồ mới.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-update popup content when description changes
    const descriptionInput = document.getElementById('map_description');
    const popupInput = document.getElementById('popup_content');
    
    if (popupInput.value.trim() === '') {
        popupInput.value = descriptionInput.value;
    }
    
    descriptionInput.addEventListener('input', function() {
        if (popupInput.value.trim() === '' || popupInput.value === descriptionInput.value) {
            popupInput.value = this.value;
        }
    });
});
</script>

<?php include('../includes/admin_footer.php'); ?>