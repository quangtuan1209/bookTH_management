document.addEventListener('DOMContentLoaded', function() {
    // Cart quantity buttons
    const quantityButtons = document.querySelectorAll('.quantity-btn');
    if (quantityButtons) {
        quantityButtons.forEach(button => {
            button.addEventListener('click', function() {
                const input = this.parentElement.querySelector('input[type="number"]');
                const currentValue = parseInt(input.value);
                const isPlus = this.classList.contains('plus');
                
                if (isPlus) {
                    input.value = currentValue + 1;
                } else if (currentValue > 1) {
                    input.value = currentValue - 1;
                }
                
                // If we're on the cart page, automatically update
                const updateBtn = this.closest('tr').querySelector('.update-cart-btn');
                if (updateBtn) {
                    updateBtn.click();
                }
            });
        });
    }
    
    // Image preview for book upload
    const bookImageInput = document.getElementById('book_image');
    const imagePreview = document.getElementById('image_preview');
    
    if (bookImageInput && imagePreview) {
        bookImageInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    imagePreview.src = e.target.result;
                    imagePreview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        });
    }
    
    // Confirm deletion
    const deleteButtons = document.querySelectorAll('.delete-btn');
    if (deleteButtons) {
        deleteButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
                    e.preventDefault();
                }
            });
        });
    }
    
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    });
    
    // Revenue chart on admin reports page
    const revenueChart = document.getElementById('revenueChart');
    if (revenueChart) {
        // Chart data will be initialized from the PHP page
    }
    
    // Best selling books chart on admin reports page
    const bestsellingChart = document.getElementById('bestsellingChart');
    if (bestsellingChart) {
        // Chart data will be initialized from the PHP page
    }
});
