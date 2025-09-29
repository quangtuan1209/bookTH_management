<?php
$page_title = "Bảng điều khiển";
require_once(__DIR__ . '/../config/database.php');
include('../includes/admin_header.php');

// Get quick statistics
try {
    // Count total books
    $stmt = $conn->query("SELECT COUNT(*) as count FROM books");
    $total_books = $stmt->fetch()['count'];

    // Count total categories
    $stmt = $conn->query("SELECT COUNT(*) as count FROM categories");
    $total_categories = $stmt->fetch()['count'];

    // Count total customers
    $stmt = $conn->query("SELECT COUNT(*) as count FROM customers");
    $total_customers = $stmt->fetch()['count'];

    // Count total orders
    $stmt = $conn->query("SELECT COUNT(*) as count FROM orders WHERE isdeleted = 0");
    $total_orders = $stmt->fetch()['count'];


    // Calculate total revenue
    $stmt = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE status = 'completed'");
    $total_revenue = $stmt->fetch()['total'] ?? 0;

    // Get recent orders
    $stmt = $conn->query("SELECT o.*, c.name as customer_name FROM orders o 
                       LEFT JOIN customers c ON o.customer_id = c.id 
                       WHERE o.isdeleted = 0
                       ORDER BY o.order_date DESC LIMIT 5");
    $recent_orders = $stmt->fetchAll();

    // Get low stock books
    $stmt = $conn->query("SELECT * FROM books WHERE stock <= 5 ORDER BY stock ASC LIMIT 5");
    $low_stock = $stmt->fetchAll();

    $stmt = $conn->query("SELECT DATE_FORMAT(order_date, '%Y-%m') as month, SUM(total_amount) as revenue 
                      FROM orders 
                      WHERE status = 'completed' AND isdeleted = 0 
                        AND order_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH) 
                      GROUP BY month ORDER BY month");
    $monthly_revenue = $stmt->fetchAll();

} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>

<!-- Dashboard Stats -->
<div class="row g-4 mb-4">
    <?php 
    $cards = [
        ['title'=>'Tổng số sách','count'=>$total_books,'icon'=>'fa-book','color'=>'primary','link'=>'books.php'],
        ['title'=>'Tổng số đơn hàng','count'=>$total_orders,'icon'=>'fa-shopping-cart','color'=>'warning','link'=>'orders.php'],
        ['title'=>'Tổng số khách hàng','count'=>$total_customers,'icon'=>'fa-users','color'=>'danger','link'=>'customers.php'],
        ['title'=>'Tổng doanh thu','count'=>format_price($total_revenue),'icon'=>'fa-dollar-sign','color'=>'success','link'=>'reports.php']
    ];
    foreach($cards as $c): ?>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 h-100 hover-scale">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase text-muted mb-2"><?php echo $c['title']; ?></h6>
                    <h3 class="fw-bold"><?php echo $c['count']; ?></h3>
                </div>
                <div class="icon bg-<?php echo $c['color']; ?> bg-opacity-10 p-3 rounded-circle">
                    <i class="fas <?php echo $c['icon']; ?> fa-2x text-<?php echo $c['color']; ?>"></i>
                </div>
            </div>
            <div class="card-footer bg-transparent border-top-0">
                <a href="<?php echo BASE_URL.'/admin/'.$c['link']; ?>" class="text-<?php echo $c['color']; ?> small text-decoration-none">Xem chi tiết <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <!-- Revenue Chart -->
    <div class="col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-light">
                <h5 class="mb-0">Doanh thu hàng tháng</h5>
            </div>
            <div class="card-body">
                <canvas id="revenueChart" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Low Stock -->
    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-light">
                <h5 class="mb-0">Sách sắp hết hàng</h5>
            </div>
            <div class="card-body">
                <?php if(empty($low_stock)): ?>
                    <div class="alert alert-success mb-0">Tất cả sách đều đầy đủ.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Sách</th>
                                    <th>Hàng tồn</th>
                                    <th>Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($low_stock as $book): ?>
                                    <tr>
                                        <td><?php echo $book['title']; ?></td>
                                        <td>
                                            <?php if($book['stock'] <= 0): ?>
                                                <span class="badge bg-danger">Hết hàng</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning"><?php echo $book['stock']; ?> còn</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="<?php echo BASE_URL; ?>/admin/books.php?edit=<?php echo $book['id']; ?>" class="btn btn-sm btn-outline-primary">Cập nhật</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Orders -->
<div class="card shadow-sm mt-4">
    <div class="card-header bg-light">
        <h5 class="mb-0">Đơn hàng gần đây</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mã</th>
                        <th>Khách hàng</th>
                        <th>Ngày</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($recent_orders as $order): ?>
                        <tr>
                            <td>#<?php echo $order['id']; ?></td>
                            <td><?php echo $order['customer_name']; ?></td>
                            <td><?php echo date('d M Y', strtotime($order['order_date'])); ?></td>
                            <td><?php echo format_price($order['total_amount']); ?></td>
                            <td>
                                <?php 
                                $status_colors = [
                                    'pending'=>'warning',
                                    'processing'=>'info',
                                    'completed'=>'success',
                                    'cancelled'=>'danger'
                                ]; 
                                ?>
                                <span class="badge bg-<?php echo $status_colors[$order['status']]; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo BASE_URL; ?>/admin/orders.php?view=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">Xem</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Chart Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    var ctx = document.getElementById('revenueChart').getContext('2d');
    var months = [];
    var revenues = [];
    
    <?php foreach ($monthly_revenue as $data): ?>
        months.push('<?php echo date("M Y", strtotime($data['month'] . "-01")); ?>');
        revenues.push(<?php echo $data['revenue']; ?>);
    <?php endforeach; ?>
    
    new Chart(ctx, {
        type: 'bar', // <-- chuyển sang biểu đồ cột
        data: {
            labels: months,
            datasets: [{
                label: 'Doanh thu',
                data: revenues,
                backgroundColor: 'rgba(40, 167, 69, 0.7)', // màu cột
                borderColor: 'rgba(40, 167, 69, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ' + context.parsed.y.toLocaleString() + ' VND';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString() + ' VND';
                        }
                    }
                }
            }
        }
    });
});
</script>

<style>
.hover-scale:hover {
    transform: translateY(-5px);
    transition: all 0.3s ease;
}
.card .icon {
    display:flex;
    justify-content:center;
    align-items:center;
    width:60px;
    height:60px;
}
</style>

<?php include('../includes/admin_footer.php'); ?>
