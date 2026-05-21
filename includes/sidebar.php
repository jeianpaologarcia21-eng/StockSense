<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar -->
<nav id="sidebar">
    <div class="sidebar-header">
        <div class="logo-icon">
            <i class="fas fa-stethoscope text-white"></i>
        </div>
        <div>
            <h3>StockSense</h3>
            <span>VM Veterinary Clinic</span>
        </div>
    </div>

    <ul class="list-unstyled components">
        <li class="<?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
            <a href="index.php"><i class="fas fa-th-large fa-fw"></i> Dashboard</a>
        </li>
        <li class="<?php echo $current_page == 'inventory.php' ? 'active' : ''; ?>">
            <a href="inventory.php"><i class="fas fa-box fa-fw"></i> Inventory</a>
        </li>
        <li class="<?php echo $current_page == 'transactions.php' ? 'active' : ''; ?>">
            <a href="transactions.php"><i class="fas fa-exchange-alt fa-fw"></i> Transactions</a>
        </li>
        <li class="<?php echo $current_page == 'alerts.php' ? 'active' : ''; ?>">
            <a href="alerts.php"><i class="fas fa-exclamation-triangle fa-fw"></i> Alerts</a>
        </li>
        <li class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
            <a href="reports.php"><i class="fas fa-chart-bar fa-fw"></i> Reports</a>
        </li>
    </ul>

    <div class="sidebar-bottom">
        <a href="logout.php"><i class="fas fa-sign-out-alt fa-fw"></i> Logout</a>
        <div class="version-text">StockSense v1.0</div>
    </div>
</nav>

<!-- Mobile Navbar (Only visible on small screens) -->
<nav class="navbar bg-white d-md-none border-bottom w-100 position-fixed d-flex justify-content-between align-items-center" style="top:0; z-index:990; padding: 12px 20px;">
    <div class="d-flex align-items-center gap-3">
        <button id="sidebarCollapse" class="btn btn-light border" type="button">
            <i class="fas fa-bars"></i>
        </button>
        <span class="navbar-brand mb-0 h5 fw-bold m-0" style="color: var(--text-main);">
            <i class="fas fa-stethoscope" style="color: var(--primary-color);"></i> StockSense
        </span>
    </div>
    
    <!-- Mobile Notification Bell -->
    <?php if ($current_page == 'index.php'): ?>
    <div class="notification-dropdown position-relative">
        <button class="btn btn-light border position-relative" type="button" id="mobileNotifBtn" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" style="border-radius: 50%;">
            <i class="fas fa-bell text-muted"></i>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notif-badge d-none">
                0
            </span>
        </button>
        <div class="dropdown-menu dropdown-menu-end shadow-sm border-0 notification-panel" aria-labelledby="mobileNotifBtn" style="width: 320px; max-width: 90vw;">
            <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                <h6 class="m-0 fw-bold">Notifications</h6>
                <button class="btn btn-sm btn-link text-decoration-none p-0 mark-all-read">Mark all read</button>
            </div>
            <div class="notification-list overflow-auto" style="max-height: 400px;">
                <!-- Filled via JS -->
            </div>
        </div>
    </div>
    <?php endif; ?>
</nav>

<!-- Desktop Notification Bell (Floating top right) -->
<?php if ($current_page == 'index.php'): ?>
<div class="d-none d-md-block position-absolute notification-dropdown" style="top: 25px; right: 40px; z-index: 1040;">
    <button class="btn bg-white shadow-sm border position-relative" type="button" id="desktopNotifBtn" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" style="border-radius: 50%; width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease;">
        <i class="fas fa-bell fs-5 text-secondary notif-icon"></i>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notif-badge d-none" style="font-size: 0.75rem; border: 2px solid #fff;">
            0
        </span>
    </button>
    <div class="dropdown-menu dropdown-menu-end shadow border-0 notification-panel mt-2 dropdown-menu-notifications" aria-labelledby="desktopNotifBtn">
        <div class="d-flex justify-content-between align-items-center p-3 bg-light border-bottom">
            <h6 class="m-0 fw-bold"><i class="fas fa-bell me-2 text-primary-custom"></i> Notifications</h6>
            <button class="btn btn-sm btn-link text-decoration-none p-0 mark-all-read text-muted">Mark all read</button>
        </div>
        
        <!-- Filters -->
        <div class="d-flex px-3 py-2 border-bottom gap-2 overflow-auto hide-scrollbar bg-white" id="notif-filters">
            <span class="badge bg-secondary notif-filter active cursor-pointer" data-filter="all">All</span>
            <span class="badge bg-light text-dark border notif-filter cursor-pointer" data-filter="low_stock">Low Stock</span>
            <span class="badge bg-light text-dark border notif-filter cursor-pointer" data-filter="expiring">Expiring Soon</span>
            <span class="badge bg-light text-dark border notif-filter cursor-pointer" data-filter="critical">Critical</span>
            <span class="badge bg-light text-dark border notif-filter cursor-pointer" data-filter="expired">Expired</span>
        </div>

        <div class="notification-list overflow-auto bg-white notification-list-container">
            <div class="text-center p-4 text-muted no-notifs">
                <i class="fas fa-check-circle fs-3 mb-2 text-success" style="opacity: 0.5"></i>
                <p class="m-0 small">You're all caught up!</p>
            </div>
        </div>
        <div class="p-2 bg-light text-center border-top">
            <a href="alerts.php" class="text-decoration-none small text-muted">View Alerts Page</a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Toast Container for urgent alerts -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1060;">
    <!-- Toasts injected here via JS -->
</div>
