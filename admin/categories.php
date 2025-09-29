<?php
$page_title = "Quản lý danh mục";
$page_action_btn = "Thêm danh mục";
require_once(__DIR__ . '/../config/database.php');
$page_action_url = BASE_URL . "/admin/categories.php?action=add";

include('../includes/admin_header.php');

// Handle category actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$delete_id = isset($_GET['delete']) ? (int)$_GET['delete'] : 0;

// Delete category
if ($delete_id) {
    try {
        // Check if category exists
        $stmt = $conn->prepare("SELECT COUNT(*) as book_count FROM books WHERE category_id = :id");
        $stmt->bindParam(':id', $delete_id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        
        if ($result['book_count'] > 0) {
            $error_message = "Không thể xóa danh mục vì nó chứa sách. Trước tiên hãy chỉ định lại hoặc xóa những cuốn sách đó!";
        } else {
            // Delete category
            $stmt = $conn->prepare("DELETE FROM categories WHERE id = :id");
            $stmt->bindParam(':id', $delete_id, PDO::PARAM_INT);
            $stmt->execute();
            
            $success_message = "Đã xóa danh mục thành công.";
        }
    } catch(PDOException $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = isset($_POST['name']) ? sanitize($_POST['name']) : '';
    $description = isset($_POST['description']) ? sanitize($_POST['description']) : '';
    
    // Validate form data
    if (empty($name)) {
        $error_message = "Vui lòng nhập tên danh mục!";
    } else {
        try {
            if ($edit_id) {
                // Update existing category
                $stmt = $conn->prepare("UPDATE categories SET name = :name, description = :description WHERE id = :id");
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':id', $edit_id, PDO::PARAM_INT);
                $stmt->execute();
                
                $success_message = "Danh mục được cập nhật thành công!";
            } else {
                // Add new category
                $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (:name, :description)");
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->execute();
                
                $success_message = "Danh mục đã được thêm thành công!";
            }
            
            // Redirect to categories page after successful operation
            redirect(BASE_URL . '/admin/categories.php');
        } catch(PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Fetch category data for editing
$edit_category = null;
if ($edit_id) {
    try {
        $stmt = $conn->prepare("SELECT * FROM categories WHERE id = :id");
        $stmt->bindParam(':id', $edit_id, PDO::PARAM_INT);
        $stmt->execute();
        $edit_category = $stmt->fetch();
        
        if (!$edit_category) {
            redirect(BASE_URL . '/admin/categories.php');
        }
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}

// Get all categories for listing
try {
    $keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';

    $sql = "SELECT c.*, COUNT(b.id) AS book_count 
            FROM categories c
            LEFT JOIN books b ON c.id = b.category_id
            WHERE 1=1";

    $params = [];

    // Nếu nhập từ khóa
    if (!empty($keyword)) {
        if (ctype_digit($keyword)) {
            // Nếu toàn số thì tìm theo ID hoặc tên
            $sql .= " AND (c.id = :id OR c.name LIKE :name)";
            $params[':id'] = (int)$keyword;
            $params[':name'] = "%" . $keyword . "%";
        } else {
            // Nếu có chữ thì chỉ tìm theo tên
            $sql .= " AND c.name LIKE :name";
            $params[':name'] = "%" . $keyword . "%";
        }
    }

    $sql .= " GROUP BY c.id ORDER BY c.name";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $categories = $stmt->fetchAll();

} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
    $categories = [];
}
?>

<?php if ($action == 'add' || $edit_id): ?>
    <!-- Add/Edit Category Form -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><?php echo $edit_id ? 'Chỉnh sửa danh mục' : 'Thêm danh mục mới'; ?></h5>
        </div>
        <div class="card-body">
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="name" class="form-label form-required">Tên danh mục</label>
                    <input type="text" class="form-control" id="name" name="name" value="<?php echo $edit_category ? $edit_category['name'] : ''; ?>" required>
                </div>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Mô tả</label>
                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo $edit_category ? $edit_category['description'] : ''; ?></textarea>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="<?php echo BASE_URL; ?>/admin/categories.php" class="btn btn-outline-secondary">Huỷ</a>
                    <button type="submit" class="btn btn-primary"><?php echo $edit_id ? 'Cập nhật danh mục' : 'Thêm danh mục'; ?></button>
                </div>
            </form>
        </div>
    </div>
<?php else: ?>
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger"><?php echo $error_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Quản lý danh mục</h5>
        <form method="GET" action="" class="d-flex">
            <div class="input-group input-group-sm" style="width: 280px;">
                <input type="text" name="keyword" class="form-control"
                       placeholder="Nhập ID hoặc tên danh mục..."
                       value="<?php echo isset($_GET['keyword']) ? htmlspecialchars($_GET['keyword']) : ''; ?>">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </form>
    </div>

    <div class="card-body">
        <?php if (empty($categories)): ?>
            <div class="alert alert-info mb-0">Không tìm thấy danh mục.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table">
                        <tr>
                            <th>ID</th>
                            <th>Tên danh mục</th>
                            <th>Mô tả</th>
                            <th>Số lượng sách</th>
                            <th class="text-center">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?php echo $category['id']; ?></td>
                                <td><?php echo $category['name']; ?></td>
                                <td><?php echo !empty($category['description']) ? $category['description'] : '<em>No description</em>'; ?></td>
                                <td><?php echo $category['book_count']; ?></td>
                                <td class="text-center">
                                    <a href="<?php echo BASE_URL; ?>/admin/categories.php?edit=<?php echo $category['id']; ?>"
                                       class="btn btn-sm btn-outline-primary me-1"
                                       data-bs-toggle="tooltip" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($category['book_count'] == 0): ?>
                                        <a href="<?php echo BASE_URL; ?>/admin/categories.php?delete=<?php echo $category['id']; ?>"
                                           class="btn btn-sm btn-outline-danger delete-btn"
                                           data-bs-toggle="tooltip" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" disabled
                                                data-bs-toggle="tooltip" title="Category has books">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php endif; ?>

<?php include('../includes/admin_footer.php'); ?>