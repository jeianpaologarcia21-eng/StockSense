<?php
$page_title = 'Dashboard - StockSense';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

// Dashboard Queries (Basic counts)
$stmt = $pdo->query("SELECT COUNT(*) FROM products");
$total_products = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE quantity <= reorder_level");
$low_stock_items = $stmt->fetchColumn();

// Expiring within the NEXT 30 days (not yet expired)
$stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE expiration_date IS NOT NULL AND expiration_date >= CURDATE() AND expiration_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
$expiring_soon = $stmt->fetchColumn();

// Total Inventory Value (quantity * unit_cost)
$stmt = $pdo->query("SELECT SUM(quantity * unit_cost) FROM products");
$inventory_value = $stmt->fetchColumn() ?: 0;

// Fetch Recent Transactions
$stmt = $pdo->query("SELECT t.*, p.product_name FROM transactions t JOIN products p ON t.product_id = p.id ORDER BY t.transaction_date DESC LIMIT 4");
$recent_transactions = $stmt->fetchAll();

// Fetch Alerts (Expiring Soon only — NOT already expired)
$stmt = $pdo->query("SELECT product_name, expiration_date FROM products WHERE expiration_date IS NOT NULL AND expiration_date >= CURDATE() AND expiration_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY expiration_date ASC LIMIT 4");
$alerts = $stmt->fetchAll();

// Chart Data (Stock by Category)
$stmt = $pdo->query("SELECT c.name, SUM(p.quantity) as total_qty FROM categories c LEFT JOIN products p ON c.id = p.category_id GROUP BY c.id");
$category_data = $stmt->fetchAll();
$cat_labels = [];
$cat_counts = [];
foreach($category_data as $row) {
    $cat_labels[] = $row['name'];
    $cat_counts[] = (int)$row['total_qty'];
}
?>

<!-- Page Content -->
<div id="content">
    <h2 class="page-title">Dashboard</h2>
    <p class="page-subtitle">Overview of your clinic's inventory status</p>

    <!-- Stat Cards -->
    <div class="row g-4 mb-4">
        <!-- Total Products -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-12">
            <div class="stat-card light-green">
                <div class="stat-card-info">
                    <h5>Total Products</h5>
                    <h2><?= number_format($total_products) ?></h2>
                    <p><?= $total_products ?> total items in stock</p>
                </div>
                <div class="stat-card-icon">
                    <i class="fas fa-box"></i>
                </div>
            </div>
        </div>
        <!-- Low Stock Items -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-12">
            <div class="stat-card light-yellow">
                <div class="stat-card-info">
                    <h5>Low Stock Items</h5>
                    <h2><?= number_format($low_stock_items) ?></h2>
                    <p>Items below reorder level</p>
                </div>
                <div class="stat-card-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
            </div>
        </div>
        <!-- Expiring Soon -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-12">
            <div class="stat-card light-red">
                <div class="stat-card-info">
                    <h5>Expiring Soon</h5>
                    <h2><?= number_format($expiring_soon) ?></h2>
                    <p>Within next 30 days</p>
                </div>
                <div class="stat-card-icon">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>
        <!-- Inventory Value -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-12">
            <div class="stat-card light-blue">
                <div class="stat-card-info">
                    <h5>Inventory Value</h5>
                    <h2>₱<?= number_format($inventory_value, 2) ?></h2>
                    <p>Total cost value</p>
                </div>
                <div class="stat-card-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Dashboard Row -->
    <div class="row g-4">
        <!-- Chart -->
        <div class="col-lg-4 col-md-12">
            <div class="custom-card h-100">
                <div class="custom-card-header">
                    <h5>Stock by Category</h5>
                </div>
                <div class="custom-card-body d-flex justify-content-center align-items-center" style="height: 300px;">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Alerts -->
        <div class="col-lg-4 col-md-6 col-12">
            <div class="custom-card h-100">
                <div class="custom-card-header">
                    <h5>Alerts</h5>
                </div>
                <div class="custom-card-body p-0">
                    <?php if(empty($alerts)): ?>
                        <div class="p-4 text-center text-muted">No alerts at the moment.</div>
                    <?php else: ?>
                        <div class="px-3 py-2">
                        <?php foreach($alerts as $alert): 
                            $is_expired = strtotime($alert['expiration_date']) < time();
                            $icon_class = $is_expired ? 'alert-icon-danger' : 'alert-icon-warning';
                            $text_class = $is_expired ? 'text-danger' : 'text-warning';
                            $status_text = $is_expired ? 'has expired' : 'is expiring soon';
                        ?>
                            <div class="alert-list-item">
                                <div class="alert-icon-wrapper flex-shrink-0 <?= $icon_class ?>">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                                <div class="flex-grow-1 overflow-hidden ms-2">
                                    <div class="fw-semibold text-truncate" title="<?= htmlspecialchars($alert['product_name']) ?>"><?= htmlspecialchars($alert['product_name']) ?></div>
                                    <div class="text-muted text-truncate" style="font-size: 0.8rem;">
                                        <?= $status_text ?><br>
                                        <?= $is_expired ? 'Expired' : 'Expires' ?> <?= date('M d, Y', strtotime($alert['expiration_date'])) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="col-lg-4 col-md-6 col-12">
            <div class="custom-card h-100">
                <div class="custom-card-header">
                    <h5>Recent Transactions</h5>
                </div>
                <div class="custom-card-body p-0">
                    <?php if(empty($recent_transactions)): ?>
                        <div class="p-4 text-center text-muted">No recent transactions.</div>
                    <?php else: ?>
                        <div class="px-3 py-2">
                        <?php foreach($recent_transactions as $txn): 
                            $is_in = $txn['type'] == 'in';
                            $icon_class = $is_in ? 'text-success' : 'text-danger';
                            $qty_prefix = $is_in ? '+' : '-';
                        ?>
                            <div class="alert-list-item">
                                <div class="alert-icon-wrapper flex-shrink-0" style="background-color: #f8f9fa; border: 1px solid #e2e8f0;">
                                    <i class="fas <?= $is_in ? 'fa-arrow-down text-success' : 'fa-arrow-up text-danger' ?>"></i>
                                </div>
                                <div class="flex-grow-1 overflow-hidden ms-2">
                                    <div class="fw-semibold text-truncate" title="<?= htmlspecialchars($txn['product_name']) ?>"><?= htmlspecialchars($txn['product_name']) ?></div>
                                    <div class="text-muted text-truncate" style="font-size: 0.8rem;" title="<?= htmlspecialchars($txn['reason'] ?: 'No reason provided') ?>">
                                        <?= htmlspecialchars($txn['reason'] ?: 'No reason provided') ?>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.7rem;"><?= date('M d, Y, h:i A', strtotime($txn['transaction_date'])) ?></div>
                                </div>
                                <div class="fw-bold ms-2 flex-shrink-0 <?= $icon_class ?>">
                                    <?= $qty_prefix . $txn['quantity'] ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
document.addEventListener("DOMContentLoaded", function() {
    var ctx = document.getElementById('categoryChart').getContext('2d');
    var catLabels = <?= json_encode($cat_labels) ?>;
    var catCounts = <?= json_encode($cat_counts) ?>;
    
    // Custom colors matching the wireframe
    var bgColors = [
        '#20c997', // Medicine (Teal/Green)
        '#f6ad55', // Vaccine (Orange/Yellow)
        '#63b3ed', // Grooming (Blue)
        '#b83280', // Surgical (Purple-ish)
        '#e53e3e', // Food (Red)
        '#68d391'  // Supplement (Light green)
    ];

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: catLabels,
            datasets: [{
                data: catCounts,
                backgroundColor: bgColors,
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 20,
                        font: {
                            family: "'Inter', sans-serif",
                            size: 11
                        }
                    }
                }
            }
        }
    });

    // Ensure chart resizes correctly and appends exact count for printing
    window.addEventListener('beforeprint', () => {
        for (let id in Chart.instances) {
            const chart = Chart.instances[id];
            
            // Save original labels
            if (!chart.originalLabels) {
                chart.originalLabels = [...chart.data.labels];
            }
            
            // Append count
            if (chart.config.type === 'doughnut') {
                chart.data.labels = chart.originalLabels.map((label, index) => {
                    const value = chart.data.datasets[0].data[index];
                    return `${label} (${value})`;
                });
            }
            
            chart.resize();
            chart.update('none');
        }
    });

    // Cleanup after printing
    window.addEventListener('afterprint', () => {
        for (let id in Chart.instances) {
            const chart = Chart.instances[id];
            
            // Restore original labels
            if (chart.originalLabels) {
                chart.data.labels = [...chart.originalLabels];
            }
            
            chart.resize();
            chart.update('none');
        }
    });
});
</script>
