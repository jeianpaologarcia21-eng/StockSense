    </div> <!-- End d-flex from header -->
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- SweetAlert2 for notifications -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- jQuery (Optional, but good for AJAX) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Notifications Script -->
    <script src="assets/js/notifications.js?v=<?= time() ?>"></script>
    
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            var sidebarCollapse = document.getElementById('sidebarCollapse');
            var sidebar = document.getElementById('sidebar');
            
            if(sidebarCollapse && sidebar) {
                sidebarCollapse.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                });
            }
            
            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', function(event) {
                var isClickInside = sidebar.contains(event.target) || sidebarCollapse.contains(event.target);
                if (!isClickInside && sidebar.classList.contains('active') && window.innerWidth <= 768) {
                    sidebar.classList.remove('active');
                }
            });
        });
    </script>
    
    <?php if (isset($_SESSION['flash_msg'])): ?>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            Swal.fire({
                title: '<?= htmlspecialchars($_SESSION['flash_title'] ?? 'Notification') ?>',
                text: '<?= htmlspecialchars($_SESSION['flash_msg']) ?>',
                icon: '<?= htmlspecialchars($_SESSION['flash_type'] ?? 'info') ?>',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        });
    </script>
    <?php 
        unset($_SESSION['flash_msg']);
        unset($_SESSION['flash_title']);
        unset($_SESSION['flash_type']);
    endif; 
    ?>
</body>
</html>
