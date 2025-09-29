<?php
$page_title = "Giới thiệu";
include('./includes/header.php');
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<div class="container py-4">
    <div class="row mb-5">
        <div class="col-12">
            <div class="bg-gradient bg-primary text-white rounded p-5 text-center shadow">
                <h1 class="display-4 fw-bold mb-3">Về TH Book Store</h1>
                <p class="lead">Hành trình khám phá tri thức cùng chúng tôi</p>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <section class="mb-5">
                <h2 class="fw-bold mb-4">Câu chuyện của chúng tôi</h2>
                <p class="lead">
                    TH Book Store được thành lập với sứ mệnh lan tỏa tri thức và nuôi dưỡng văn hóa đọc trong cộng đồng Việt Nam.
                </p>
            </section>

            <!-- Vision & Mission -->
            <section class="row mb-5">
                <div class="col-md-6">
                    <img src="./uploads/books/about.jpg" 
                                class="d-block w-100" 
                                alt="<?php echo htmlspecialchars($book['title']); ?>">
                </div>
                <div class="col-md-6">
                    <h4>Tầm nhìn</h4>
                    <p>Trở thành nền tảng sách điện tử hàng đầu Việt Nam, kết nối độc giả với hàng triệu đầu sách chất lượng từ khắp nơi trên thế giới.</p>
                    
                    <h4>Sứ mệnh</h4>
                    <p>Democratize knowledge - Dân chủ hóa tri thức, giúp mọi người dễ dàng tiếp cận với sách hay và nuôi dưỡng thói quen đọc sách.</p>
                </div>
            </section>
            <section class="mb-5">
                <h3 class="fw-bold mb-4">Giá trị cốt lõi</h3>
                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 border-0 shadow-sm text-center">
                            <div class="card-body">
                                <i class="fas fa-heart fa-3x text-danger mb-3"></i>
                                <h5>Đam mê</h5>
                                <p class="text-muted">Yêu sách, yêu tri thức và luôn nỗ lực mang đến trải nghiệm tốt nhất cho độc giả.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 border-0 shadow-sm text-center">
                            <div class="card-body">
                                <i class="fas fa-shield-alt fa-3x text-success mb-3"></i>
                                <h5>Tin cậy</h5>
                                <p class="text-muted">Cam kết chất lượng sản phẩm, dịch vụ chăm sóc khách hàng tận tâm.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 border-0 shadow-sm text-center">
                            <div class="card-body">
                                <i class="fas fa-rocket fa-3x text-warning mb-3"></i>
                                <h5>Đổi mới</h5>
                                <p class="text-muted">Không ngừng cải tiến công nghệ để mang đến trải nghiệm mua sắm hiện đại.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Services -->
            <section class="mb-5">
                <h3 class="fw-bold mb-4">Dịch vụ của chúng tôi</h3>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="d-flex">
                            <i class="fas fa-book text-primary fa-lg me-3"></i>
                            <div>
                                <h6 class="fw-bold">Sách phong phú</h6>
                                <p class="text-muted">Hàng nghìn đầu sách từ văn học, kinh tế đến khoa học, thiếu nhi.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex">
                            <i class="fas fa-shipping-fast text-success fa-lg me-3"></i>
                            <div>
                                <h6 class="fw-bold">Giao hàng nhanh</h6>
                                <p class="text-muted">Toàn quốc 1-3 ngày, miễn phí với đơn hàng trên 200k.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex">
                            <i class="fas fa-undo text-warning fa-lg me-3"></i>
                            <div>
                                <h6 class="fw-bold">Đổi trả dễ dàng</h6>
                                <p class="text-muted">Chính sách đổi trả trong 7 ngày, không cần lý do.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex">
                            <i class="fas fa-headset text-info fa-lg me-3"></i>
                            <div>
                                <h6 class="fw-bold">Hỗ trợ 24/7</h6>
                                <p class="text-muted">Đội ngũ CSKH luôn sẵn sàng hỗ trợ bạn.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Contact Info -->
            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Thông tin liên hệ</h6>
                </div>
                <div class="card-body">
                    <p><i class="fas fa-map-marker-alt text-primary me-2"></i> Số 60, thôn Trung, Liên Trung, Đan Phượng, Hà Nội</p>
                    <p><i class="fas fa-phone text-primary me-2"></i> 0345579592</p>
                    <p><i class="fas fa-envelope text-primary me-2"></i> admin@gmail.com</p>
                    <p><i class="fas fa-clock text-primary me-2"></i> Thứ 2 - Chủ nhật: 8:00 - 22:00</p>
                </div>
            </div>

            <!-- Stats -->
            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Thống kê</h6>
                </div>
                <div class="card-body text-center">
                    <div class="row">
                        <div class="col-6 mb-3">
                            <h4 class="text-primary">5000+</h4>
                            <small class="text-muted">Đầu sách</small>
                        </div>
                        <div class="col-6 mb-3">
                            <h4 class="text-success">10000+</h4>
                            <small class="text-muted">Khách hàng</small>
                        </div>
                        <div class="col-6">
                            <h4 class="text-warning">50000+</h4>
                            <small class="text-muted">Đơn hàng</small>
                        </div>
                        <div class="col-6">
                            <h4 class="text-info">99%</h4>
                            <small class="text-muted">Hài lòng</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Team -->
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-users me-2"></i>Đội ngũ</h6>
                </div>
                <div class="card-body">
                    <div class="team-member mb-3 d-flex align-items-center">
                        <i class="bi bi-person-circle me-3" style="font-size: 50px; color: #6c757d;"></i>
                        <div>
                            <h6 class="mb-0">Nguyễn Văn A</h6>
                            <small class="text-muted">Giám đốc điều hành</small>
                        </div>
                    </div>
                    <div class="team-member mb-3 d-flex align-items-center">
                        <i class="bi bi-person-circle me-3" style="font-size: 50px; color: #6c757d;"></i>
                        <div>
                            <h6 class="mb-0">Trần Thị B</h6>
                            <small class="text-muted">Trưởng phòng Marketing</small>
                        </div>
                    </div>
                    <div class="team-member d-flex align-items-center">
                        <i class="bi bi-person-circle me-3" style="font-size: 50px; color: #6c757d;"></i>
                        <div>
                            <h6 class="mb-0">Lê Văn C</h6>
                            <small class="text-muted">Trưởng phòng Công nghệ</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('./includes/footer.php'); ?>
