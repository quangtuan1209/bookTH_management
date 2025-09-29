<?php
$page_title = "Báo cáo";
require_once(__DIR__ . '/../config/database.php');
include('../includes/admin_header.php');

// --- Xử lý dữ liệu ---
$period = isset($_GET['period']) ? sanitize($_GET['period']) : 'monthly';
$start_date = isset($_GET['start_date']) ? sanitize($_GET['start_date']) : date('Y-m-d', strtotime('-1 month'));
$end_date = isset($_GET['end_date']) ? sanitize($_GET['end_date']) : date('Y-m-d');

// Thống kê doanh thu theo period
$revenue_stats = get_revenue_stats($conn, $period);

// Sách bán chạy
$bestselling_books = get_bestselling_books($conn, 10);

// Bán hàng theo danh mục
try {
    $stmt = $conn->query("SELECT c.name, COUNT(oi.id) as books_sold, SUM(oi.quantity * oi.price) as revenue
                          FROM order_items oi
                          JOIN orders o ON oi.order_id = o.id
                          JOIN books b ON oi.book_id = b.id
                          JOIN categories c ON b.category_id = c.id
                          WHERE o.status = 'completed' AND o.isdeleted = 0
                          GROUP BY c.id
                          ORDER BY revenue DESC");
    $category_sales = $stmt->fetchAll();
} catch(PDOException $e) {
    $category_sales = [];
}

// Báo cáo theo phạm vi ngày tùy chỉnh
$custom_sales_data = [];
if ($start_date && $end_date) {
    try {
        $stmt = $conn->prepare("SELECT DATE(order_date) as date, SUM(total_amount) as revenue, COUNT(*) as orders
                                FROM orders
                                WHERE status = 'completed' AND isdeleted = 0
                                  AND order_date BETWEEN :start_date AND :end_date
                                GROUP BY DATE(order_date)
                                ORDER BY date");
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();
        $custom_sales_data = $stmt->fetchAll();
    } catch(PDOException $e) {}
}

// Tóm tắt số liệu
try {
    $stmt = $conn->query("SELECT COUNT(*) as total FROM orders WHERE isdeleted = 0");
    $total_orders = $stmt->fetch()['total'];
    
    $stmt = $conn->query("SELECT COUNT(*) as total FROM orders WHERE status = 'completed' AND isdeleted = 0");
    $completed_orders = $stmt->fetch()['total'];
    
    $stmt = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE status = 'completed' AND isdeleted = 0");
    $total_revenue = $stmt->fetch()['total'] ?? 0;
    
    $stmt = $conn->query("SELECT SUM(quantity) as total 
                          FROM order_items oi 
                          JOIN orders o ON oi.order_id = o.id 
                          WHERE o.status = 'completed' AND o.isdeleted = 0");
    $total_books_sold = $stmt->fetch()['total'] ?? 0;
} catch(PDOException $e) {
    $total_orders = $completed_orders = $total_revenue = $total_books_sold = 0;
}
?>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted">Tổng doanh thu</h6>
                        <h3 class="fw-bold text-success"><?php echo format_price($total_revenue); ?></h3>
                    </div>
                    <div class="bg-success bg-opacity-10 p-3 rounded">
                        <i class="fas fa-dollar-sign fa-2x text-success"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted">Đơn hàng đã hoàn thành</h6>
                        <h3 class="fw-bold text-primary"><?php echo $completed_orders; ?> / <?php echo $total_orders; ?></h3>
                    </div>
                    <div class="bg-primary bg-opacity-10 p-3 rounded">
                        <i class="fas fa-shopping-cart fa-2x text-primary"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted">Sách đã bán</h6>
                        <h3 class="fw-bold text-warning"><?php echo number_format($total_books_sold); ?></h3>
                    </div>
                    <div class="bg-warning bg-opacity-10 p-3 rounded">
                        <i class="fas fa-book fa-2x text-warning"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue Chart -->
    <div class="card mb-3 shadow-sm">
        <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Phân tích doanh thu</h6>
            <div class="btn-group btn-group-sm" role="group">
                <a href="<?php echo BASE_URL; ?>/admin/reports.php?period=daily" class="btn <?php echo $period=='daily'?'btn-primary':'btn-outline-primary'; ?>">Ngày</a>
                <a href="<?php echo BASE_URL; ?>/admin/reports.php?period=monthly" class="btn <?php echo $period=='monthly'?'btn-primary':'btn-outline-primary'; ?>">Tháng</a>
                <a href="<?php echo BASE_URL; ?>/admin/reports.php?period=yearly" class="btn <?php echo $period=='yearly'?'btn-primary':'btn-outline-primary'; ?>">Năm</a>
            </div>
        </div>
        <div class="card-body py-2 px-3">
            <canvas id="revenueChart" height="100"></canvas>
        </div>
    </div>
    <div class="row">
        <!-- Bestselling Books -->
        <div class="col-md-6 mb-2">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Sách bán chạy nhất</h5>
                </div>
                <div class="card-body p-0">
                    <?php if(empty($bestselling_books)): ?>
                        <div class="alert alert-info m-3">Không có dữ liệu bán hàng.</div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Sách</th>
                                    <th>Tác giả</th>
                                    <th>Số lượng</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $rank=1; foreach($bestselling_books as $book): ?>
                                <tr>
                                    <td><?php echo $rank++; ?></td>
                                    <td><?php echo $book['title']; ?></td>
                                    <td><?php echo $book['author']; ?></td>
                                    <td><?php echo $book['total_sold']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    <!-- Category & Bestselling Books  -->
        <div class="col-md-6 mb-2">
            <div class="card shadow-sm">
                <div class="card-header bg-light py-2"><h6 class="mb-0">Bán hàng theo danh mục</h6></div>
                <div class="card-body py-2 px-3">
                    <?php if(empty($category_sales)): ?>
                        <div class="alert alert-info">Không có dữ liệu.</div>
                    <?php else: ?>
                        <canvas id="categorySalesChart" height="150"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<!-- Biểu đồ phạm vi ngày  -->
<div class="card mb-3 shadow-sm">
    <div class="card-header bg-light py-2"><h6 class="mb-0">Báo cáo theo ngày tùy chỉnh</h6></div>
    <div class="card-body py-2 px-3">
        <form method="GET" action="<?php echo BASE_URL; ?>/admin/reports.php" class="row g-2 mb-2">
            <div class="col-4"><input type="date" class="form-control form-control-sm" name="start_date" value="<?php echo $start_date; ?>"></div>
            <div class="col-4"><input type="date" class="form-control form-control-sm" name="end_date" value="<?php echo $end_date; ?>"></div>
            <div class="col-4"><button class="btn btn-primary btn-sm w-100">Xem</button></div>
        </form>
        <?php if(!empty($custom_sales_data)): ?>
            <canvas id="customDateChart" height="100"></canvas>
        <?php else: ?>
            <div class="alert alert-info m-0">Không có dữ liệu.</div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- Revenue Chart ---
    var ctx = document.getElementById('revenueChart').getContext('2d');
    var periods = [], revenues = [];
    <?php foreach($revenue_stats as $data): ?>
        <?php if($period=='monthly'): ?>
            periods.push('<?php echo date("M Y", strtotime($data['period']."-01")); ?>');
        <?php elseif($period=='yearly'): ?>
            periods.push('<?php echo $data['period']; ?>');
        <?php else: ?>
            periods.push('<?php echo date("d M", strtotime($data['period'])); ?>');
        <?php endif; ?>
        revenues.push(<?php echo $data['revenue']; ?>);
    <?php endforeach; ?>
    periods.reverse(); revenues.reverse();

    new Chart(ctx, {
        type:'bar',
        data: {
            labels: periods,
            datasets:[{
                label:'Doanh thu (VND)',
                data:revenues,
                backgroundColor:'rgba(40,167,69,0.7)',
                borderColor:'rgba(40,167,69,1)',
                borderWidth:1,
                borderRadius:5,
                barPercentage:0.6,
                categoryPercentage:0.7
            }]
        },
        options:{
            responsive:true,
            plugins:{legend:{display:false}},
            scales:{
                y:{
                    beginAtZero:true,
                    ticks:{callback:function(value){return value.toLocaleString()+' VND';}},
                    grid:{color:'rgba(0,0,0,0.05)'}
                },
                x:{grid:{display:false}}
            }
        }
    });

    // --- Category Sales Chart ---
    <?php if(!empty($category_sales)): ?>
    var ctxCat = document.getElementById('categorySalesChart').getContext('2d');
    var cats=[], catRev=[];
    <?php foreach($category_sales as $data): ?>
        cats.push('<?php echo $data['name']; ?>');
        catRev.push(<?php echo $data['revenue']; ?>);
    <?php endforeach; ?>
    new Chart(ctxCat,{
        type:'pie',
        data:{labels:cats,datasets:[{data:catRev,backgroundColor:[
            'rgba(255,99,132,0.7)','rgba(54,162,235,0.7)','rgba(255,206,86,0.7)',
            'rgba(75,192,192,0.7)','rgba(153,102,255,0.7)','rgba(255,159,64,0.7)'
        ]}]},
        options:{responsive:true,plugins:{legend:{position:'right'},tooltip:{callbacks:{label:function(context){
            var total = context.dataset.data.reduce((a,b)=>a+b,0);
            var val = context.parsed || 0;
            return context.label + ': ' + val.toLocaleString() + ' VND ('+Math.round((val/total)*100)+'%)';
        }}}}}
    });
    <?php endif; ?>

    // --- Custom Date Chart ---
    <?php if(!empty($custom_sales_data)): ?>
    var ctxCustom = document.getElementById('customDateChart').getContext('2d');
    var dates=[], dailyRev=[];
    <?php foreach($custom_sales_data as $data): ?>
        dates.push('<?php echo date("d M", strtotime($data['date'])); ?>');
        dailyRev.push(<?php echo $data['revenue']; ?>);
    <?php endforeach; ?>
    new Chart(ctxCustom,{
        type:'bar',
        data:{labels:dates,datasets:[{label:'Doanh thu',data:dailyRev,backgroundColor:'rgba(40,167,69,0.7)',borderColor:'rgba(40,167,69,1)',borderWidth:1,borderRadius:5}]},
        options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{callback:function(value){return value.toLocaleString()+' VND';}},grid:{color:'rgba(0,0,0,0.05)'}},x:{grid:{display:false}}}}
    });
    <?php endif; ?>
});
</script>

<?php include('../includes/admin_footer.php'); ?>
