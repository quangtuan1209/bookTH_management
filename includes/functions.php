<?php
session_start();
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function is_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin';
}

function redirect($location) {
    // Kiểm tra nếu BASE_URL đã được định nghĩa
    if (defined('BASE_URL')) {
        // Không thêm BASE_URL nếu $location đã chứa BASE_URL
        // Hoặc nếu là URL đầy đủ (bắt đầu bằng http:// hoặc https://)
        if (strpos($location, BASE_URL) === 0 || strpos($location, 'http://') === 0 || strpos($location, 'https://') === 0) {
            echo "<script>window.location.href='$location';</script>";
        } else {
            echo "<script>window.location.href='" . BASE_URL . $location . "';</script>";
        }
    } else {
        // Nếu BASE_URL chưa được định nghĩa, chỉ chuyển hướng đến $location
        echo "<script>window.location.href='$location';</script>";
    }
    exit;
}
// Sanitize user input
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Format price to display with currency
function format_price($price) {
    return number_format($price, 0, ',', '.') . ' VND';
}

// Get categories for dropdown menu
function get_categories($conn) {
    try {
        $stmt = $conn->query("SELECT * FROM categories ORDER BY name");
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
        return [];
    }
}

// Get books with optional filters
function get_books($conn, $category = null, $search = null, $limit = null, $offset = 0) {
    try {
        $query = "SELECT b.*, c.name AS category_name 
                  FROM books b 
                  LEFT JOIN categories c ON b.category_id = c.id
                  WHERE 1=1";
        $params = [];
        
        if ($category) {
            $query .= " AND b.category_id = :category";
            $params[':category'] = $category;
        }
        
        if ($search) {
            $query .= " AND (b.title LIKE :search OR b.author LIKE :search OR b.description LIKE :search)";
            $params[':search'] = "%$search%";
        }
        
        $query .= " ORDER BY b.title";
        
        if ($limit) {
            $query .= " LIMIT :offset, :limit";
            $params[':limit'] = $limit;
            $params[':offset'] = $offset;
        }
        
        $stmt = $conn->prepare($query);
        foreach ($params as $key => $value) {
            if ($key == ':limit' || $key == ':offset') {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }
        $stmt->execute();
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
        return [];
    }
}

// Get a specific book by ID
function get_book_by_id($conn, $id) {
    try {
        $stmt = $conn->prepare("SELECT b.*, c.name AS category_name 
                                FROM books b 
                                LEFT JOIN categories c ON b.category_id = c.id
                                WHERE b.id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
        return false;
    }
}

// Add to cart - Using database
function add_to_cart($book_id, $quantity = 1) {
    global $conn;
    
    // Check if user is logged in
    if (!is_logged_in()) {
        return false;
    }
    
    $user_id = $_SESSION['user_id'];
    
    try {
        // Check if item already exists in cart
        $stmt = $conn->prepare("SELECT quantity FROM cart WHERE user_id = :user_id AND book_id = :book_id");
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':book_id', $book_id, PDO::PARAM_INT);
        $stmt->execute();
        $existing = $stmt->fetch();
        
        if ($existing) {
            // Update existing quantity
            $new_quantity = $existing['quantity'] + $quantity;
            $stmt = $conn->prepare("UPDATE cart SET quantity = :quantity, updated_at = CURRENT_TIMESTAMP WHERE user_id = :user_id AND book_id = :book_id");
            $stmt->bindParam(':quantity', $new_quantity, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindParam(':book_id', $book_id, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            // Insert new item
            $stmt = $conn->prepare("INSERT INTO cart (user_id, book_id, quantity) VALUES (:user_id, :book_id, :quantity)");
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindParam(':book_id', $book_id, PDO::PARAM_INT);
            $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
            $stmt->execute();
        }
        
        return true;
    } catch(PDOException $e) {
        error_log("Error adding to cart: " . $e->getMessage());
        return false;
    }
}

// Update cart - Using database
function update_cart($book_id, $quantity) {
    global $conn;
    
    // Check if user is logged in
    if (!is_logged_in()) {
        return false;
    }
    
    $user_id = $_SESSION['user_id'];
    
    try {
        if ($quantity <= 0) {
            // Remove item from cart
            $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = :user_id AND book_id = :book_id");
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindParam(':book_id', $book_id, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            // Update quantity (or insert if doesn't exist)
            $stmt = $conn->prepare("
                INSERT INTO cart (user_id, book_id, quantity)
                VALUES (:user_id, :book_id, :quantity)
                ON DUPLICATE KEY UPDATE
                quantity = VALUES(quantity),
                updated_at = CURRENT_TIMESTAMP
            ");
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindParam(':book_id', $book_id, PDO::PARAM_INT);
            $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
            $stmt->execute();
        }
        
        return true;
    } catch(PDOException $e) {
        error_log("Error updating cart: " . $e->getMessage());
        return false;
    }
}

// Get cart items - Using database
function get_cart_items($conn) {
    // Return empty cart if user not logged in
    if (!is_logged_in()) {
        return [
            'items' => [],
            'total' => 0
        ];
    }
    
    $user_id = $_SESSION['user_id'];
    
    try {
        $stmt = $conn->prepare("
            SELECT c.book_id as id, c.quantity, b.title, b.price, b.image, b.author,
                   (c.quantity * b.price) as item_total
            FROM cart c
            JOIN books b ON c.book_id = b.id
            WHERE c.user_id = :user_id
            ORDER BY c.created_at DESC
        ");
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll();
        
        // Calculate total
        $total = 0;
        foreach ($items as $item) {
            $total += $item['item_total'];
        }
        
        return [
            'items' => $items,
            'total' => $total
        ];
    } catch(PDOException $e) {
        error_log("Error getting cart items: " . $e->getMessage());
        return [
            'items' => [],
            'total' => 0
        ];
    }
}

// Clear cart - Using database
function clear_cart() {
    global $conn;
    
    // Check if user is logged in
    if (!is_logged_in()) {
        return false;
    }
    
    $user_id = $_SESSION['user_id'];
    
    try {
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = :user_id");
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        
        return true;
    } catch(PDOException $e) {
        error_log("Error clearing cart: " . $e->getMessage());
        return false;
    }
}

// Get customer by ID
function get_customer_by_id($conn, $id) {
    try {
        $stmt = $conn->prepare("SELECT * FROM customers WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
        return false;
    }
}
// Get cart count - Using database
function get_cart_count($conn) {
    // Return 0 if user not logged in
    if (!is_logged_in()) {
        return 0;
    }
    
    $user_id = $_SESSION['user_id'];
    
    try {
        $stmt = $conn->prepare("SELECT SUM(quantity) as total_items FROM cart WHERE user_id = :user_id");
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        
        return (int)($result['total_items'] ?? 0);
    } catch(PDOException $e) {
        error_log("Error getting cart count: " . $e->getMessage());
        return 0;
    }
}
// Create new order
function create_order($conn, $customer_id, $items, $total, $status = 'pending') {
    try {
        $conn->beginTransaction();
        
        // Create order
        $stmt = $conn->prepare("INSERT INTO orders (customer_id, total_amount, status, order_date) 
                              VALUES (:customer_id, :total, :status, NOW())");
        $stmt->bindParam(':customer_id', $customer_id, PDO::PARAM_INT);
        $stmt->bindParam(':total', $total);
        $stmt->bindParam(':status', $status);
        $stmt->execute();
        
        $order_id = $conn->lastInsertId();
        
        // Add order items
        foreach ($items as $item) {
            $stmt = $conn->prepare("INSERT INTO order_items (order_id, book_id, quantity, price) 
                                  VALUES (:order_id, :book_id, :quantity, :price)");
            $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
            $stmt->bindParam(':book_id', $item['id'], PDO::PARAM_INT);
            $stmt->bindParam(':quantity', $item['quantity'], PDO::PARAM_INT);
            $stmt->bindParam(':price', $item['price']);
            $stmt->execute();
            
            // Update inventory
            $stmt = $conn->prepare("UPDATE books SET stock = stock - :quantity WHERE id = :book_id");
            $stmt->bindParam(':quantity', $item['quantity'], PDO::PARAM_INT);
            $stmt->bindParam(':book_id', $item['id'], PDO::PARAM_INT);
            $stmt->execute();
        }
        
        $conn->commit();
        return $order_id;
    } catch(PDOException $e) {
        $conn->rollBack();
        echo "Error: " . $e->getMessage();
        return false;
    }
}

// Get bestselling books
function get_bestselling_books($conn, $limit = 5) {
    try {
        $stmt = $conn->prepare("SELECT b.*, SUM(oi.quantity) AS total_sold 
                              FROM books b 
                              JOIN order_items oi ON b.id = oi.book_id 
                              JOIN orders o ON oi.order_id = o.id 
                              WHERE o.status = 'completed' 
                              GROUP BY b.id 
                              ORDER BY total_sold DESC 
                              LIMIT :limit");
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
        return [];
    }
}

// Get revenue statistics
function get_revenue_stats($conn, $period = 'monthly') {
    try {
        if ($period == 'monthly') {
            $query = "SELECT DATE_FORMAT(order_date, '%Y-%m') AS period, SUM(total_amount) AS revenue 
                      FROM orders WHERE status = 'completed' 
                      GROUP BY DATE_FORMAT(order_date, '%Y-%m') 
                      ORDER BY period DESC LIMIT 12";
        } else if ($period == 'yearly') {
            $query = "SELECT YEAR(order_date) AS period, SUM(total_amount) AS revenue 
                      FROM orders WHERE status = 'completed' 
                      GROUP BY YEAR(order_date) 
                      ORDER BY period DESC LIMIT 5";
        } else {
            $query = "SELECT DATE(order_date) AS period, SUM(total_amount) AS revenue 
                      FROM orders WHERE status = 'completed' 
                      GROUP BY DATE(order_date) 
                      ORDER BY period DESC LIMIT 30";
        }
        
        $stmt = $conn->query($query);
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
        return [];
    }
}

function login($conn, $username, $password) {
    try {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = :username");
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        $user = $stmt->fetch();
        
        if ($user) {
            // Thêm debug
            echo "Debug - Kiểm tra mật khẩu.<br>";
            $verify = password_verify($password, $user['password']);
            echo "Debug - Kết quả xác minh: " . ($verify ? "Đúng" : "Sai") . "<br>";
            
            if ($verify) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_role'] = $user['role'];
                echo "Debug - Đăng nhập thành công với vai trò: " . $user['role'] . "<br>";
                return true;
            }
        }
        return false;
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
        return false;
    }
}
// Logout function
function logout() {
    session_unset();
    session_destroy();
}
?>