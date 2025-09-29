<?php
$page_title = "Quản lý hàng tồn kho";
require_once(__DIR__ . '/../config/database.php');
include('../includes/admin_header.php');

// Handle inventory update
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_stock'])) {
    $updates = $_POST['stock'];
    
    try {
        $conn->beginTransaction();
        
        foreach ($updates as $book_id => $stock) {
            $book_id = (int)$book_id;
            $stock = (int)$stock;
            
            if ($stock < 0) {
                throw new Exception("Hàng tồn không thể âm!");
            }
            
            $stmt = $conn->prepare("UPDATE books SET stock = :stock WHERE id = :id");
            $stmt->bindParam(':stock', $stock, PDO::PARAM_INT);
            $stmt->bindParam(':id', $book_id, PDO::PARAM_INT);
            $stmt->execute();
        }
        
        $conn->commit();
        $success_message = "Hàng tồn kho được cập nhật thành công!";
    } catch (Exception $e) {
        $conn->rollBack();
        $error_message = "Error: " . $e->getMessage();
    }
}

// Add stock in bulk
if (isset($_POST['add_stock']) && isset($_POST['book_id']) && isset($_POST['quantity'])) {
    $book_id = (int)$_POST['book_id'];
    $quantity = (int)$_POST['quantity'];
    
    try {
        if ($quantity <= 0) {
            throw new Exception("Số lượng phải là số dương!");
        }
        
        $stmt = $conn->prepare("UPDATE books SET stock = stock + :quantity WHERE id = :id");
        $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
        $stmt->bindParam(':id', $book_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $success_message = "Đã thêm hàng thành công!";
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Get inventory with search and pagination
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$stock_status = isset($_GET['stock_status']) ? sanitize($_GET['stock_status']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

try {
    $query = "SELECT b.*, c.name AS category_name FROM books b 
              LEFT JOIN categories c ON b.category_id = c.id
              WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $query .= " AND (b.title LIKE :search OR b.author LIKE :search OR b.isbn LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    if ($category_id > 0) {
        $query .= " AND b.category_id = :category_id";
        $params[':category_id'] = $category_id;
    }
    
    if ($stock_status == 'out_of_stock') {
        $query .= " AND b.stock = 0";
    } elseif ($stock_status == 'low_stock') {
        $query .= " AND b.stock <= 5 AND b.stock > 0";
    } elseif ($stock_status == 'in_stock') {
        $query .= " AND b.stock > 5";
    }
    
    $query .= " ORDER BY b.stock ASC, b.title ASC LIMIT :offset, :limit";
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
    $stmt->execute();
    $books = $stmt->fetchAll();
    
    // Count total books for pagination
    $query_count = "SELECT COUNT(*) as total FROM books b WHERE 1=1";
    if (!empty($search)) {
        $query_count .= " AND (b.title LIKE :search OR b.author LIKE :search OR b.isbn LIKE :search)";
    }
    if ($category_id > 0) {
        $query_count .= " AND b.category_id = :category_id";
    }
    if ($stock_status == 'out_of_stock') {
        $query_count .= " AND b.stock = 0";
    } elseif ($stock_status == 'low_stock') {
        $query_count .= " AND b.stock <= 5 AND b.stock > 0";
    } elseif ($stock_status == 'in_stock') {
        $query_count .= " AND b.stock > 5";
    }
    
    $stmt_count = $conn->prepare($query_count);
    if (!empty($search)) {
        $stmt_count->bindValue(':search', "%$search%");
    }
    if ($category_id > 0) {
        $stmt_count->bindValue(':category_id', $category_id);
    }
    $stmt_count->execute();
    $count_result = $stmt_count->fetch();
    $total_books = $count_result['total'];
    $total_pages = ceil($total_books / $per_page);
    
    // Get categories for filter
    $categories = get_categories($conn);
    
    // Get inventory statistics
    $stmt = $conn->query("SELECT COUNT(*) as total_books, 
                          SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as out_of_stock,
                          SUM(CASE WHEN stock <= 5 AND stock > 0 THEN 1 ELSE 0 END) as low_stock,
                          SUM(CASE WHEN stock > 5 THEN 1 ELSE 0 END) as in_stock,
                          SUM(stock) as total_stock
                          FROM books");
    $inventory_stats = $stmt->fetch();
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
    $books = [];
    $total_pages = 0;
    $inventory_stats = [
        'total_books' => 0,
        'out_of_stock' => 0,
        'low_stock' => 0,
        'in_stock' => 0,
        'total_stock' => 0
    ];
}
?>

<!-- Inventory Stats -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="text-primary"><?php echo $inventory_stats['total_books']; ?></h5>
                <p class="text-muted mb-0">Tổng số sách</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="text-success"><?php echo $inventory_stats['in_stock']; ?></h5>
                <p class="text-muted mb-0">Còn hàng</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="text-warning"><?php echo $inventory_stats['low_stock']; ?></h5>
                <p class="text-muted mb-0">Sắp hết</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="text-danger"><?php echo $inventory_stats['out_of_stock']; ?></h5>
                <p class="text-muted mb-0">Hết hàng</p>
            </div>
        </div>
    </div>
</div>

<!-- Inventory Management -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Hàng tồn kho</h5>
            <div class="d-flex">
                <form action="" method="GET" class="d-flex me-2">
                    <input type="text" name="search" class="form-control me-2" placeholder="Tìm kiếm theo tiêu đề, tác giả hoặc mã sách" value="<?php echo $search; ?>">
                    <select name="category" class="form-select me-2" style="width: 150px;">
                        <option value="0">Tất cả danh mục</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" <?php echo $category_id == $category['id'] ? 'selected' : ''; ?>>
                                <?php echo $category['name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="stock_status" class="form-select me-2" style="width: 150px;">
                        <option value="">Tất cả hàng tồn kho</option>
                        <option value="in_stock" <?php echo $stock_status == 'in_stock' ? 'selected' : ''; ?>>Còn hàng</option>
                        <option value="low_stock" <?php echo $stock_status == 'low_stock' ? 'selected' : ''; ?>>Sắp hết</option>
                        <option value="out_of_stock" <?php echo $stock_status == 'out_of_stock' ? 'selected' : ''; ?>>Hết hàng</option>
                    </select>
                    <button type="submit" class="btn btn-outline-primary">Lọc</button>
                </form>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if (isset($success_message) && !empty($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_message) && !empty($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <?php if (empty($books)): ?>
            <div class="alert alert-info">Không tìm thấy sách nào phù hợp với tiêu chí của bạn.</div>
        <?php else: ?>
            <form method="POST" action="">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Ảnh</th>
                                <th>Tiêu đề</th>
                                <th>Tác giả</th>
                                <th>Danh mục</th>
                                <th>Lượng tồn hiện tại</th>
                                <th>Trạng thái</th>
                                <th>Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($books as $book): ?>
                                <tr>
                                    <td>
                                    <?php if (!empty($book['image'])): ?>
                                        <img src="../uploads/books/<?php echo $book['image']; ?>" alt="<?php echo $book['title']; ?>" class="img-thumbnail" style="max-width: 50px;">
                                    <?php else: ?>
                                        <img src="https://via.placeholder.com/50x70?text=No+Image" alt="No Image" class="img-thumbnail">
                                    <?php endif; ?>
                                    </td>
                                    <td><?php echo $book['title']; ?></td>
                                    <td><?php echo $book['author']; ?></td>
                                    <td><?php echo $book['category_name'] ?? 'Uncategorized'; ?></td>
                                    <td>
                                        <input type="number" name="stock[<?php echo $book['id']; ?>]" value="<?php echo $book['stock']; ?>" min="0" class="form-control form-control-sm" style="width: 80px;">
                                    </td>
                                    <td>
                                        <?php if ($book['stock'] <= 0): ?>
                                            <span class="badge bg-danger">Hết hàng</span>
                                        <?php elseif ($book['stock'] <= 5): ?>
                                            <span class="badge bg-warning"><?php echo $book['stock']; ?> Sắp hết</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Còn hàng</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addStockModal<?php echo $book['id']; ?>">
                                            <i class="fas fa-plus-circle"></i> Thêm hàng vào kho
                                        </button>
                                        <!-- Add Stock Modal -->
                                        <div class="modal fade" id="addStockModal<?php echo $book['id']; ?>" tabindex="-1" aria-labelledby="addStockModalLabel<?php echo $book['id']; ?>" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="addStockModalLabel<?php echo $book['id']; ?>">Thêm hàng vào kho - <?php echo $book['title']; ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <form method="POST" action="">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                                            <div class="mb-3">
                                                                <label for="quantity<?php echo $book['id']; ?>" class="form-label">Số lượng thêm</label>
                                                                <input type="number" class="form-control" id="quantity<?php echo $book['id']; ?>" name="quantity" min="1" value="1" required>
                                                            </div>
                                                            <p>Lượng hàng tồn hiện tại: <strong><?php echo $book['stock']; ?></strong></p>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Huỷ</button>
                                                            <button type="submit" name="add_stock" class="btn btn-primary">Thêm số lượng hàng vào kho</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-3">
                    <button type="submit" name="update_stock" class="btn btn-primary">Cập nhật hàng tồn kho</button>
                </div>
            </form>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php
                        $query_params = [];
                        if (!empty($search)) $query_params[] = 'search=' . urlencode($search);
                        if ($category_id > 0) $query_params[] = 'category=' . $category_id;
                        if (!empty($stock_status)) $query_params[] = 'stock_status=' . $stock_status;
                        $query_string = !empty($query_params) ? '&' . implode('&', $query_params) : '';
                        ?>
                        
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo $query_string; ?>">Trước</a>
                            </li>
                        <?php else: ?>
                            <li class="page-item disabled">
                                <a class="page-link" href="#">Trước</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?><?php echo $query_string; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo $query_string; ?>">Tiếp</a>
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

<?php include('../includes/admin_footer.php'); ?>
