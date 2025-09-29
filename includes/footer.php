</main>
<footer class="py-4 bg-dark text-white mt-5">
    <div class="container">
        <div class="row">
            <!-- Về chúng tôi -->
            <div class="col-md-3">
                <h5>Về chúng tôi</h5>
                <p>Mỗi cuốn sách là một hành trình tri thức – chúng tôi ở đây để giúp bạn bắt đầu hành trình ấy với chi phí dễ tiếp cận và những lựa chọn tuyệt vời.</p>
            </div>

            <!-- Liên kết nhanh -->
            <div class="col-md-3">
                <h5>Liên kết nhanh</h5>
                <ul class="list-unstyled">
                    <li><a href="<?php echo BASE_URL;?>/" class="text-white">Trang chủ</a></li>
                    <li><a href="<?php echo BASE_URL;?>/books.php" class="text-white">Sách</a></li>
                    <li><a href="<?php echo BASE_URL;?>/about.php" class="text-white">Giới thiệu</a></li>
                    <li><a href="<?php echo BASE_URL;?>/cart.php" class="text-white">Giỏ hàng</a></li>
                    <?php if (is_logged_in()): ?>
                        <li><a href="<?php echo BASE_URL;?>/profile.php" class="text-white">Hồ sơ cá nhân</a></li>
                        <li><a href="<?php echo BASE_URL;?>/orders.php" class="text-white">Đơn hàng</a></li>
                    <?php else: ?>
                        <li><a href="<?php echo BASE_URL;?>/login.php" class="text-white">Đăng nhập</a></li>
                        <li><a href="<?php echo BASE_URL;?>/register.php" class="text-white">Đăng ký</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Liên hệ -->
            <div class="col-md-3">
                <h5>Liên hệ với chúng tôi</h5>
                <address>
                    <p><i class="fas fa-map-marker-alt me-2"></i>Liên Trung, Đan Phượng, Hà Nội</p>
                    <p><i class="fas fa-phone me-2"></i>0345579592</p>
                    <p><i class="fas fa-envelope me-2"></i>admin@gmail.com</p>
                    <p><i class="fas fa-clock me-2"></i>Thứ 2 - Chủ nhật: 8:00 - 22:00</p>
                </address>
            </div>

            <!-- Bản đồ + mạng xã hội -->
            <div class="col-md-3">
                <h5>TH_Book Store</h5>
                <div class="map-container mb-3" style="border-radius: 8px; overflow: hidden;">
                   <iframe src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d22715.162983595947!2d105.75311887422453!3d21.07915410376491!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3134552defbed8e9%3A0x1584f79c805eb017!2zVHLGsOG7nW5nIMSQ4bqhaSBo4buNYyBN4buPIC0gxJDhu4thIGNo4bqldA!5e1!3m2!1svi!2sus!4v1758523895819!5m2!1svi!2sus" 
                    width="100%" 
                    height="200" 
                    style="border:0;" 
                    allowfullscreen="" 
                    loading="lazy" >
                    
                </iframe>
                </div>     
                <div class="d-flex gap-2">
                    <a href="#" class="text-white" title="Facebook"><i class="fab fa-facebook"></i></a>
                    <a href="#" class="text-white" title="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="text-white" title="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="text-white" title="YouTube"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
        </div>
        <hr>
        <div class="text-center">
            <p>&copy; <?php echo date('Y'); ?> TH_Book Store</p>
        </div>
    </div>
</footer>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Custom JS -->
<script src="/assets/js/script.js"></script>
</body>
</html>
