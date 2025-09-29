<?php
$page_title = "Quản lý sách";
$page_action_btn = "Thêm sách";
require_once(__DIR__ . '/../config/database.php');
$page_action_url =BASE_URL . "/admin/books.php?action=add";

include('../includes/admin_header.php');

// Handle book actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$delete_id = isset($_GET['delete']) ? (int)$_GET['delete'] : 0;

// Delete book
if ($delete_id) {
    try {
        // Check if book exists
        $stmt = $conn->prepare("SELECT image FROM books WHERE id = :id");
        $stmt->bindParam(':id', $delete_id, PDO::PARAM_INT);
        $stmt->execute();
        $book = $stmt->fetch();
        
        if ($book) {
            // Delete book image
            if (!empty($book['image'])) {
                $image_path = __DIR__ . '/../uploads/books/' . $book['image'];
                if (file_exists($image_path)) {
                    unlink($image_path);
                }
            }
            
            // Delete book
            $stmt = $conn->prepare("DELETE FROM books WHERE id = :id");
            $stmt->bindParam(':id', $delete_id, PDO::PARAM_INT);
            $stmt->execute();
            
            $success_message = "Đã xóa sách thành công!";
        } else {
            $error_message = "Không tìm thấy sách!";
        }
    } catch(PDOException $e) {
        $error_message = "Error: " . $e->getMessage();
    }
    
    // Redirect to books page after deletion
    redirect(BASE_URL.'/admin/books.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = isset($_POST['title']) ? sanitize($_POST['title']) : '';
    $author = isset($_POST['author']) ? sanitize($_POST['author']) : '';
    $description = isset($_POST['description']) ? sanitize($_POST['description']) : '';
    $price = isset($_POST['price']) ? (float)$_POST['price'] : 0;
    $stock = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;
    $category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $isbn = isset($_POST['isbn']) ? sanitize($_POST['isbn']) : '';
    $publisher = isset($_POST['publisher']) ? sanitize($_POST['publisher']) : '';
    $publication_year = isset($_POST['publication_year']) ? sanitize($_POST['publication_year']) : '';
    $pages = isset($_POST['pages']) ? (int)$_POST['pages'] : 0;
    $language = isset($_POST['language']) ? sanitize($_POST['language']) : '';
    
    // Validate form data
    if (empty($title) || empty($author) || empty($price)) {
        $error_message = "Vui lòng điền vào tất cả các trường bắt buộc.";
    } elseif ($price <= 0) {
        $error_message = "Giá phải lớn hơn 0.";
    } elseif ($stock < 0) {
        $error_message = "Lượng hàng tồn không thể âm.";
    } else {
        $image_name = $edit_book['image'] ?? ''; 

        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024; 

            if (!in_array($_FILES['image']['type'], $allowed_types)) {
                $error_message = "Chỉ chấp nhận hình ảnh JPG, PNG và GIF.";
            } elseif ($_FILES['image']['size'] > $max_size) {
                $error_message = "Kích thước hình ảnh không được vượt quá 2MB.";
            } else {
                $upload_dir = __DIR__ . '/../uploads/books/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                if ($edit_id && !empty($edit_book['image'])) {
                    // === EDIT: ghi đè vào ảnh cũ ===
                    $upload_path = $upload_dir . $edit_book['image'];
                    $image_name = $edit_book['image'];
                } else {
                    // === ADD: giữ nguyên tên file gốc ===
                    $image_name = basename($_FILES['image']['name']);
                    $upload_path = $upload_dir . $image_name;
                }

                // Ghi đè hoặc tạo mới file
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $error_message = "Không tải được hình ảnh.";
                    $image_name = $edit_book['image'] ?? '';
                }
            }
        }

        
        try {
            $conn->beginTransaction();
            
            if ($edit_id) {
                // Update existing book
                $query = "UPDATE books SET 
                          title = :title, 
                          author = :author, 
                          description = :description, 
                          price = :price, 
                          stock = :stock, 
                          category_id = :category_id, 
                          isbn = :isbn, 
                          publisher = :publisher, 
                          publication_year = :publication_year, 
                          pages = :pages, 
                          language = :language";
                
                // Only update image if a new one is uploaded
                if (!empty($image_name)) {
                    $query .= ", image = :image";
                }
                
                $query .= " WHERE id = :id";
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':author', $author);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':price', $price);
                $stmt->bindParam(':stock', $stock);
                $stmt->bindParam(':category_id', $category_id);
                $stmt->bindParam(':isbn', $isbn);
                $stmt->bindParam(':publisher', $publisher);
                $stmt->bindParam(':publication_year', $publication_year);
                $stmt->bindParam(':pages', $pages);
                $stmt->bindParam(':language', $language);
                
                if (!empty($image_name)) {
                    $stmt->bindParam(':image', $image_name);
                    
                    // Delete old image
                    $stmt_old = $conn->prepare("SELECT image FROM books WHERE id = :id");
                    $stmt_old->bindParam(':id', $edit_id, PDO::PARAM_INT);
                    $stmt_old->execute();
                    $old_book = $stmt_old->fetch();
                    
                    if ($old_book && !empty($old_book['image'])) {
                        $old_image_path = __DIR__ . '/../uploads/books/' . $old_book['image'];
                        if (file_exists($old_image_path)) {
                            unlink($old_image_path);
                        }
                    }
                }
                
                $stmt->bindParam(':id', $edit_id, PDO::PARAM_INT);
                $stmt->execute();
                
                $success_message = "Sách được cập nhật thành công.";
            } else {
                // Add new book
                $query = "INSERT INTO books (title, author, description, price, stock, category_id, isbn, publisher, publication_year, pages, language";
                
                if (!empty($image_name)) {
                    $query .= ", image";
                }
                
                $query .= ") VALUES (:title, :author, :description, :price, :stock, :category_id, :isbn, :publisher, :publication_year, :pages, :language";
                
                if (!empty($image_name)) {
                    $query .= ", :image";
                }
                
                $query .= ")";
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':author', $author);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':price', $price);
                $stmt->bindParam(':stock', $stock);
                $stmt->bindParam(':category_id', $category_id);
                $stmt->bindParam(':isbn', $isbn);
                $stmt->bindParam(':publisher', $publisher);
                $stmt->bindParam(':publication_year', $publication_year);
                $stmt->bindParam(':pages', $pages);
                $stmt->bindParam(':language', $language);
                
                if (!empty($image_name)) {
                    $stmt->bindParam(':image', $image_name);
                }
                
                $stmt->execute();
                
                $success_message = "Đã thêm sách thành công!";
            }
            
            $conn->commit();
            
            // Redirect to books page after successful operation
            redirect(BASE_URL. '/admin/books.php');
        } catch(PDOException $e) {
            $conn->rollBack();
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Fetch book data for editing
$edit_book = null;
if ($edit_id) {
    try {
        $stmt = $conn->prepare("SELECT * FROM books WHERE id = :id");
        $stmt->bindParam(':id', $edit_id, PDO::PARAM_INT);
        $stmt->execute();
        $edit_book = $stmt->fetch();
        
        if (!$edit_book) {
            redirect(BASE_URL. '/admin/books.php');
        }
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}

// Get all categories for dropdown
$categories = get_categories($conn);

// Get all books for listing with search and pagination
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

try {
    $query = "SELECT b.*, c.name AS category_name FROM books b 
              LEFT JOIN categories c ON b.category_id = c.id";
    $params = [];
    
    if (!empty($search)) {
        $query .= " WHERE b.title LIKE :search OR b.author LIKE :search OR b.isbn LIKE :search";
        $params[':search'] = "%$search%";
    }
    
    $query .= " ORDER BY b.id DESC LIMIT :offset, :limit";
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
    $stmt->execute();
    $books = $stmt->fetchAll();
    
    // Count total books for pagination
    $query_count = "SELECT COUNT(*) as total FROM books";
    if (!empty($search)) {
        $query_count .= " WHERE title LIKE :search OR author LIKE :search OR isbn LIKE :search";
    }
    
    $stmt_count = $conn->prepare($query_count);
    if (!empty($search)) {
        $stmt_count->bindValue(':search', "%$search%");
    }
    $stmt_count->execute();
    $count_result = $stmt_count->fetch();
    $total_books = $count_result['total'];
    $total_pages = ceil($total_books / $per_page);
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
    $books = [];
    $total_pages = 0;
}
?>

<?php if ($action == 'add' || $edit_id): ?>
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><?php echo $edit_id ? 'Sửa' : 'Thêm mới'; ?></h5>
        </div>
        <div class="card-body">
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="title" class="form-label form-required">Tiêu đề</label>
                        <input type="text" class="form-control" id="title" name="title" value="<?php echo $edit_book ? $edit_book['title'] : ''; ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="author" class="form-label form-required">Tác giả</label>
                        <input type="text" class="form-control" id="author" name="author" value="<?php echo $edit_book ? $edit_book['author'] : ''; ?>" required>
                    </div>
                </div>
                
                <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="category_id" class="form-label form-required">Danh mục</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="" disabled <?php echo (!$edit_book || !$edit_book['category_id']) ? 'selected' : ''; ?>>Chọn danh mục</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" <?php echo $edit_book && $edit_book['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                                        <?php echo $category['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                    <div class="col-md-3">
                        <label for="price" class="form-label form-required">Giá (VND)</label>
                        <input type="number" class="form-control" id="price" name="price" min="0" value="<?php echo $edit_book ? $edit_book['price'] : ''; ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label for="stock" class="form-label form-required">Hàng tồn kho</label>
                        <input type="number" class="form-control" id="stock" name="stock" min="0" value="<?php echo $edit_book ? $edit_book['stock'] : ''; ?>" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Mô tả</label>
                    <textarea class="form-control" id="description" name="description" rows="4"><?php echo $edit_book ? $edit_book['description'] : ''; ?></textarea>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="isbn" class="form-label">Mã sách</label>
                        <input type="text" class="form-control" id="isbn" name="isbn" value="<?php echo $edit_book ? $edit_book['isbn'] : ''; ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="publisher" class="form-label">Nhà xuất bản</label>
                        <input type="text" class="form-control" id="publisher" name="publisher" value="<?php echo $edit_book ? $edit_book['publisher'] : ''; ?>">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-3">
                        <label for="publication_year" class="form-label">Năm xuất bản</label>
                        <input type="text" class="form-control" id="publication_year" name="publication_year" value="<?php echo $edit_book ? $edit_book['publication_year'] : ''; ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="pages" class="form-label">Trang</label>
                        <input type="number" class="form-control" id="pages" name="pages" min="0" value="<?php echo $edit_book ? $edit_book['pages'] : ''; ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="language" class="form-label">Ngôn ngữ</label>
                        <input type="text" class="form-control" id="language" name="language" value="<?php echo $edit_book ? $edit_book['language'] : ''; ?>">
                    </div>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-6">
                        <label for="book_image" class="form-label">Ảnh bìa sách</label>
                        <input type="file" class="form-control" id="book_image" name="image" accept="image/*">
                        <small class="text-muted">Kích thước tệp tối đa: 2MB. Định dạng được phép: JPG, PNG, GIF</small>
                    </div>
                    <div class="col-md-6">
                        <?php if ($edit_book && !empty($edit_book['image'])): ?>
                            <label class="form-label">Hình ảnh hiện tại</label>
                            <div>
                                <img src="../uploads/books/<?php echo $edit_book['image']; ?>" alt="<?php echo $edit_book['title']; ?>" class="img-thumbnail" style="max-height: 150px;" id="image_preview">
                            </div>
                        <?php else: ?>
                            <img src="" alt="Image Preview" class="img-thumbnail" style="max-height: 150px; display: none;" id="image_preview">
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="<?php echo BASE_URL; ?>/admin/books.php" class="btn btn-outline-secondary">Huỷ</a>
                    <button type="submit" class="btn btn-primary"><?php echo $edit_id ? 'Cập nhật sách' : 'Thêm sách'; ?></button>
                </div>
            </form>
        </div>
    </div>
<?php else: ?>
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
        <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Tất cả sách</h5>
    <form class="d-flex" action="" method="GET">
        <div class="input-group input-group-sm" style="width: 250px;">
            <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Tìm kiếm sách...">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i>
            </button>
        </div>
    </form>
</div>
        </div>
        <div class="card-body">
            <?php if (empty($books)): ?>
                <div class="alert alert-info">Không tìm thấy sách.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Ảnh</th>
                                <th>Tiêu đề</th>
                                <th>Tác giả</th>
                                <th>Danh mục</th>
                                <th>Giá</th>
                                <th>Hàng tồn kho</th>
                                <th>Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($books as $book): ?>
                                <tr>
                                    <td><?php echo $book['id']; ?></td>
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
                                    <td><?php echo format_price($book['price']); ?></td>
                                    <td>
                                        <?php if ($book['stock'] <= 0): ?>
                                            <span class="badge bg-danger">Hết hàng</span>
                                        <?php elseif ($book['stock'] <= 5): ?>
                                            <span class="badge bg-warning"><?php echo $book['stock']; ?> Sắp hết</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><?php echo $book['stock']; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                    <a href="<?php echo BASE_URL; ?>/admin/books.php?edit=<?php echo $book['id']; ?>" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="tooltip" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>/admin/books.php?delete=<?php echo $book['id']; ?>" class="btn btn-sm btn-outline-danger delete-btn" data-bs-toggle="tooltip" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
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
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">Trước</a>
                                </li>
                            <?php else: ?>
                                <li class="page-item disabled">
                                    <a class="page-link" href="#">Trước</a>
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
