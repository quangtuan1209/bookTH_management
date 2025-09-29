<?php
$page_title = "Sách";
include('includes/header.php');

// Get search parameters
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : null;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : null;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Get category name if category filter is applied
$category_name = '';
if ($category_id) {
    try {
        $stmt = $conn->prepare("SELECT name FROM categories WHERE id = :id");
        $stmt->bindParam(':id', $category_id, PDO::PARAM_INT);
        $stmt->execute();
        $category = $stmt->fetch();
        if ($category) {
            $category_name = $category['name'];
        }
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}

// Get books with pagination
$books = get_books($conn, $category_id, $search, $per_page, $offset);

// Count total books for pagination
try {
    $query = "SELECT COUNT(*) AS total FROM books WHERE 1=1";
    $params = [];
    
    if ($category_id) {
        $query .= " AND category_id = :category";
        $params[':category'] = $category_id;
    }
    
    if ($search) {
        $query .= " AND (title LIKE :search OR author LIKE :search OR description LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $count_result = $stmt->fetch();
    $total_books = $count_result['total'];
    $total_pages = ceil($total_books / $per_page);
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
    $total_books = 0;
    $total_pages = 0;
}
?>

<!-- Page header with filters -->
<div class="bg-light p-4 mb-4 rounded">
    <h1><?php echo $page_title; ?></h1>
    
    <?php if ($category_name): ?>
        <p class="lead">Danh mục: <?php echo $category_name; ?></p>
    <?php endif; ?>
    
    <?php if ($search): ?>
        <p class="lead">Search results for: "<?php echo $search; ?>"</p>
    <?php endif; ?>
    
    <form action="<?php echo BASE_URL; ?>/books.php" method="GET" class="mt-3">
        <div class="row g-3">
            <div class="col-md-4">
                <select name="category" class="form-select">
                    <option value="">Tất cả danh mục</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" <?php echo $category_id == $category['id'] ? 'selected' : ''; ?>>
                            <?php echo $category['name']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <input type="text" name="search" class="form-control" placeholder="Tìm kiếm theo tiêu đề, tác giả hoặc mô tả" value="<?php echo $search; ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Lọc</button>
            </div>
        </div>
    </form>
</div>

<!-- Books list -->
<div class="row">
    <?php if (empty($books)): ?>
        <div class="col-12">
            <div class="alert alert-info">Không tìm thấy sách nào. Hãy thử tìm kiếm danh mục khác.</div>
        </div>
    <?php else: ?>
        <?php foreach ($books as $book): ?>
            <div class="col-md-6 col-lg-3 mb-4">
                <div class="card book-card h-100">
                    <div class="card-img-top p-3 text-center">
                    <?php if (!empty($book['image'])): ?>
                        <img src="<?php echo BASE_URL; ?>/uploads/books/<?php echo $book['image']; ?>" alt="<?php echo $book['title']; ?>" class="img-fluid">
                        <?php else: ?>
                            <img src="https://via.placeholder.com/150x200?text=No+Image" alt="No Image Available" class="img-fluid">
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <h5 class="card-title"><?php echo $book['title']; ?></h5>
                        <p class="book-author"><?php echo $book['author']; ?></p>
                        <p class="book-price"><?php echo format_price($book['price']); ?></p>
                        <?php if ($book['stock'] > 0): ?>
                            <span class="badge bg-success">Còn hàng</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Hết hàng</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-white">
                        <div class="d-grid gap-2">
                        <a href="<?php echo BASE_URL; ?>/book_details.php?id=<?php echo $book['id']; ?>" class="btn btn-outline-primary">Xem chi tiết</a>
                            <?php if ($book['stock'] > 0): ?>
                                <a href="<?php echo BASE_URL; ?>/cart.php?add=<?php echo $book['id']; ?>" class="btn btn-primary">Thêm giỏ hàng</a>
                            <?php else: ?>
                                <button class="btn btn-secondary" disabled>Hết hàng</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
    <nav aria-label="Page navigation" class="mt-4">
        <ul class="pagination justify-content-center">
            <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo $category_id ? '&category=' . $category_id : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                        Trước   
                    </a>
                </li>
            <?php else: ?>
                <li class="page-item disabled">
                    <a class="page-link" href="#">Trước</a>
                </li>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo $category_id ? '&category=' . $category_id : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo $category_id ? '&category=' . $category_id : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                        Tiếp
                    </a>
                </li>
            <?php else: ?>
                <li class="page-item disabled">
                    <a class="page-link" href="#">Tiếp</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
<?php endif; ?>

<?php include('includes/footer.php'); ?>
