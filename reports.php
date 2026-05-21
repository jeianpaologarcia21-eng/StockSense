<?php
$page_title = 'Reports - StockSense';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

// 1. Data for "Top Products by Quantity" (Horizontal Bar)
$stmt = $pdo->query("SELECT product_name, quantity FROM products ORDER BY quantity DESC LIMIT 10");
$top_products = $stmt->fetchAll();
$top_prod_labels = array_column($top_products, 'product_name');
$top_prod_data = array_column($top_products, 'quantity');

// 2. Data for "Stock by Category" (Doughnut)
$stmt = $pdo->query("SELECT c.name, SUM(p.quantity) as total_qty FROM categories c LEFT JOIN products p ON c.id = p.category_id GROUP BY c.id");
$category_stock = $stmt->fetchAll();
$cat_stock_labels = array_column($category_stock, 'name');
$cat_stock_data = array_column($category_stock, 'total_qty');

// 3. Data for "Inventory Value by Category" (Vertical Bar)
$stmt = $pdo->query("SELECT c.name, SUM(p.quantity * p.unit_cost) as total_value FROM categories c LEFT JOIN products p ON c.id = p.category_id GROUP BY c.id");
$category_value = $stmt->fetchAll();
$cat_val_labels = array_column($category_value, 'name');
$cat_val_data = array_column($category_value, 'total_value');

// 4. Data for "Stock Movement (Last 14 Days)" (Line Chart)
// Generate last 14 dates
$dates = [];
$stock_in_data = [];
$stock_out_data = [];
for ($i = 13; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $dates[] = date('M j', strtotime($date));
    
    // Get Stock In
    $stmt = $pdo->prepare("SELECT SUM(quantity) FROM transactions WHERE type = 'in' AND DATE(transaction_date) = ?");
    $stmt->execute([$date]);
    $stock_in_data[] = $stmt->fetchColumn() ?: 0;
    
    // Get Stock Out
    $stmt = $pdo->prepare("SELECT SUM(quantity) FROM transactions WHERE type = 'out' AND DATE(transaction_date) = ?");
    $stmt->execute([$date]);
    $stock_out_data[] = $stmt->fetchColumn() ?: 0;
}

// 5. Forecasting Data (Last 30 days average daily usage)
$stmt = $pdo->query("
    SELECT p.id, p.product_name, p.quantity, p.reorder_level, p.unit,
           COALESCE((SELECT SUM(quantity) FROM transactions WHERE product_id = p.id AND type = 'out' AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)), 0) as past_30_usage
    FROM products p
    HAVING past_30_usage > 0
    ORDER BY past_30_usage DESC
    LIMIT 10
");
$forecast_data = $stmt->fetchAll();
?>

<div id="content">
    <div class="d-flex justify-content-between align-items-center mb-1">
        <h2 class="page-title m-0">Reports</h2>
        <button class="btn btn-outline-secondary" onclick="window.print()">
            <i class="fas fa-print"></i> Print Report
        </button>
    </div>
    <p class="page-subtitle">Inventory analytics and insights</p>

    <style>
        /* Force inactive tabs to exist in the layout invisibly so Chart.js can render them immediately */
        .tab-content {
            position: relative;
        }
        .tab-content > .tab-pane:not(.active) {
            display: block !important;
            height: 0 !important;
            overflow: hidden !important;
            visibility: hidden !important;
            position: absolute !important;
            width: 100% !important;
        }

        /* Desktop chart body height (used as class so mobile can override) */
        .chart-body {
            height: 400px;
            position: relative;
        }

        /* =====================================================
           MOBILE RESPONSIVE — screen only, desktop untouched
           ===================================================== */
        @media screen and (max-width: 992px) {

            /* --- Prevent any horizontal overflow on the page --- */
            body {
                overflow-x: hidden;
            }
            #content {
                overflow-x: hidden;
                padding-left: 12px !important;
                padding-right: 12px !important;
            }

            /* --- Tabs: allow horizontal scroll on mobile --- */
            .table-responsive.border-0 {
                overflow-x: auto !important;
                -webkit-overflow-scrolling: touch;
                padding-bottom: 4px;
            }
            #reportTabs {
                flex-wrap: nowrap !important;
            }
            #reportTabs .nav-link {
                white-space: nowrap;
                font-size: 0.82rem;
                padding: 7px 12px;
            }

            /* --- Overview tab: force cards to stack vertically --- */
            #overview .row {
                flex-direction: column !important;
            }
            #overview .col-12,
            #overview .col-md-6,
            #overview [class*="col-"] {
                width: 100% !important;
                flex: 0 0 100% !important;
                max-width: 100% !important;
            }

            /* --- Chart body: taller on mobile so charts breathe --- */
            .chart-body {
                height: 320px !important;
                min-height: 300px !important;
                padding: 12px !important;
                overflow: hidden !important;
                width: 100% !important;
            }

            /* --- Canvas: fill full width, no clipping --- */
            .chart-body canvas {
                width: 100% !important;
                height: 100% !important;
                max-width: 100% !important;
            }

            /* --- Cards: full width, proper spacing --- */
            .custom-card {
                width: 100% !important;
                margin-bottom: 16px !important;
            }
            .custom-card-header {
                padding: 14px 16px !important;
            }
            .custom-card-header h5 {
                font-size: 0.95rem !important;
            }

            /* --- Forecast table: horizontal scroll --- */
            #forecast .table-responsive {
                overflow-x: auto !important;
                -webkit-overflow-scrolling: touch;
            }
        }

        @media print {
            body {
                background-color: #fff !important;
            }
            /* Force exact desktop pixel dimensions so mobile prints 1:1 like desktop */
            #content {
                width: 1000px !important;
                max-width: 1000px !important;
                margin: 0 !important;
                padding: 20px !important;
            }
            .row {
                display: flex !important;
                flex-wrap: nowrap !important;
                width: 100% !important;
            }
            .col-md-6 {
                width: 48% !important;
                flex: 0 0 48% !important;
                max-width: 48% !important;
                margin-right: 2%;
            }
            .custom-card {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
                margin-bottom: 25px !important;
                border: 1px solid #ddd !important;
                box-shadow: none !important;
                width: 100% !important;
            }
            #overview .custom-card-body {
                height: 250px !important; /* Exact match for top cards in image */
            }
            #overview canvas {
                height: 220px !important;
                max-height: 220px !important;
            }
            #movement .custom-card-body,
            #value .custom-card-body {
                height: 180px !important; /* Exact match for full-width charts in image */
            }
            #movement canvas,
            #value canvas {
                height: 150px !important;
                max-height: 150px !important;
            }
            #forecast .custom-card-body {
                height: auto !important;
            }
            /* Hide the tabs menu wrapper only */
            #reportTabs, .table-responsive.border-0 {
                display: none !important;
            }
            /* Restructure all tab panes for print */
            .tab-content {
                position: static !important;
                width: 100% !important;
            }
            .tab-content > .tab-pane,
            .tab-content > .tab-pane:not(.active) {
                display: block !important;
                height: auto !important;
                overflow: visible !important;
                visibility: visible !important;
                position: static !important;
                opacity: 1 !important;
                margin-bottom: 30px !important;
                width: 100% !important;
            }
            .row::after {
                content: "";
                clear: both;
                display: table;
            }
        }
    </style>

    <!-- Nav tabs -->
    <div class="table-responsive border-0">
        <ul class="nav nav-pills mb-4 gap-2 flex-nowrap" id="reportTabs" role="tablist" style="padding-bottom: 5px;">
            <li class="nav-item" role="presentation">
                <button class="nav-link active bg-light text-dark border text-nowrap" id="overview-tab" data-bs-toggle="pill" data-bs-target="#overview" type="button" role="tab">Overview</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link bg-light text-dark border text-nowrap" id="movement-tab" data-bs-toggle="pill" data-bs-target="#movement" type="button" role="tab">Stock Movement</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link bg-light text-dark border text-nowrap" id="value-tab" data-bs-toggle="pill" data-bs-target="#value" type="button" role="tab">Inventory Value</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link bg-light text-dark border text-nowrap" id="forecast-tab" data-bs-toggle="pill" data-bs-target="#forecast" type="button" role="tab">Forecasting</button>
            </li>
        </ul>
    </div>

    <!-- Tab panes -->
    <div class="tab-content" id="reportTabsContent">
        
        <!-- OVERVIEW TAB -->
        <div class="tab-pane fade show active" id="overview" role="tabpanel">
            <div class="row g-4">
                <div class="col-12 col-md-6">
                    <div class="custom-card h-100">
                        <div class="custom-card-header">
                            <h5>Top Products by Quantity</h5>
                        </div>
                        <div class="custom-card-body chart-body">
                            <canvas id="topProductsChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="custom-card h-100">
                        <div class="custom-card-header">
                            <h5>Stock by Category</h5>
                        </div>
                        <div class="custom-card-body chart-body d-flex justify-content-center">
                            <canvas id="stockCategoryChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- STOCK MOVEMENT TAB -->
        <div class="tab-pane fade" id="movement" role="tabpanel">
            <div class="custom-card">
                <div class="custom-card-header">
                    <h5>Stock Movement (Last 14 Days)</h5>
                </div>
                <div class="custom-card-body chart-body">
                    <canvas id="movementChart"></canvas>
                </div>
            </div>
        </div>

        <!-- INVENTORY VALUE TAB -->
        <div class="tab-pane fade" id="value" role="tabpanel">
            <div class="custom-card">
                <div class="custom-card-header">
                    <h5>Inventory Value by Category</h5>
                </div>
                <div class="custom-card-body chart-body">
                    <canvas id="valueChart"></canvas>
                </div>
            </div>
        </div>

        <!-- FORECASTING TAB -->
        <div class="tab-pane fade" id="forecast" role="tabpanel">
            <div class="custom-card">
                <div class="custom-card-header">
                    <h5>Restocking Predictions (Based on 30-Day Demand)</h5>
                </div>
                <div class="custom-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-custom table-hover">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Current Stock</th>
                                    <th>Past 30 Days Usage</th>
                                    <th>Daily Avg Demand</th>
                                    <th>Days of Stock Left</th>
                                    <th>Suggested Reorder Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($forecast_data)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">Not enough transaction history to generate forecasts.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach($forecast_data as $fd): 
                                        $daily_avg = $fd['past_30_usage'] / 30;
                                        $days_left = $daily_avg > 0 ? floor($fd['quantity'] / $daily_avg) : '∞';
                                        
                                        // Simple formula: Target 30 days of stock
                                        $target_stock = ceil($daily_avg * 30);
                                        $suggested_qty = max(0, $target_stock - $fd['quantity']);
                                        
                                        $status_class = $days_left !== '∞' && $days_left <= 7 ? 'text-danger fw-bold' : '';
                                    ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($fd['product_name']) ?></td>
                                        <td><?= $fd['quantity'] ?> <?= $fd['unit'] ?></td>
                                        <td><?= $fd['past_30_usage'] ?></td>
                                        <td><?= number_format($daily_avg, 2) ?> / day</td>
                                        <td class="<?= $status_class ?>"><?= $days_left ?> days</td>
                                        <td class="text-success fw-bold"><?= $suggested_qty > 0 ? "+$suggested_qty" : 'Adequate' ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Colors
    const primaryGreen = '#20c997';
    const bgColors = ['#20c997', '#f6ad55', '#63b3ed', '#b83280', '#e53e3e', '#68d391'];

    // 1. Top Products (Horizontal Bar)
    new Chart(document.getElementById('topProductsChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($top_prod_labels) ?>,
            datasets: [{
                label: 'Quantity',
                data: <?= json_encode($top_prod_data) ?>,
                backgroundColor: primaryGreen,
                borderRadius: 4
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            layout: {
                padding: { left: 10, right: 30 }
            },
            plugins: { 
                legend: { display: false }
            },
            scales: {
                x: { grid: { borderDash: [5, 5] } },
                y: { grid: { display: false }, ticks: { padding: 5 } }
            }
        }
    });

    // 2. Stock by Category (Doughnut)
    new Chart(document.getElementById('stockCategoryChart').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($cat_stock_labels) ?>,
            datasets: [{
                data: <?= json_encode($cat_stock_data) ?>,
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
                    labels: { usePointStyle: true, padding: 20 }
                }
            }
        }
    });

    // 3. Inventory Value by Category (Bar)
    new Chart(document.getElementById('valueChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($cat_val_labels) ?>,
            datasets: [{
                label: 'Total Value (₱)',
                data: <?= json_encode($cat_val_data) ?>,
                backgroundColor: '#f6ad55',
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { 
                legend: { display: false }
            },
            scales: {
                y: {
                    grid: { borderDash: [5, 5] },
                    ticks: {
                        callback: function(value) { return '₱' + value; }
                    }
                },
                x: { grid: { display: false } }
            }
        }
    });

    // 4. Stock Movement (Line)
    new Chart(document.getElementById('movementChart').getContext('2d'), {
        type: 'line',
        data: {
            labels: <?= json_encode($dates) ?>,
            datasets: [
                {
                    label: 'Stock In',
                    data: <?= json_encode($stock_in_data) ?>,
                    borderColor: '#20c997',
                    backgroundColor: 'transparent',
                    tension: 0.1,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#20c997',
                    pointBorderWidth: 2
                },
                {
                    label: 'Stock Out',
                    data: <?= json_encode($stock_out_data) ?>,
                    borderColor: '#e53e3e',
                    backgroundColor: 'transparent',
                    tension: 0.1,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#e53e3e',
                    pointBorderWidth: 2
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } }
            },
            scales: {
                y: { grid: { borderDash: [5, 5] }, beginAtZero: true },
                x: { grid: { display: false } }
            }
        }
    });

    // Active tab styling override
    document.querySelectorAll('.nav-pills .nav-link').forEach(tab => {
        tab.addEventListener('shown.bs.tab', function(e) {
            document.querySelectorAll('.nav-pills .nav-link').forEach(t => {
                t.style.backgroundColor = '#f8f9fa';
                t.style.color = '#2d3748';
                t.style.fontWeight = 'normal';
            });
            e.target.style.backgroundColor = '#fff';
            e.target.style.fontWeight = 'bold';
            e.target.style.boxShadow = '0 2px 4px rgba(0,0,0,0.05)';
        });
    });

    // Ensure doughnut charts get exact counts in legend when printing
    window.addEventListener('beforeprint', () => {
        for (let id in Chart.instances) {
            const chart = Chart.instances[id];
            
            // Append exact count to legend labels for doughnut charts
            if (chart.config.type === 'doughnut') {
                if (!chart.originalLabels) {
                    chart.originalLabels = [...chart.data.labels];
                }
                chart.data.labels = chart.originalLabels.map((label, index) => {
                    const value = chart.data.datasets[0].data[index];
                    return `${label} (${value})`;
                });
            }
            chart.update('none'); 
        }
    });

    // Cleanup labels after printing
    window.addEventListener('afterprint', () => {
        for (let id in Chart.instances) {
            const chart = Chart.instances[id];
            
            if (chart.originalLabels && chart.config.type === 'doughnut') {
                chart.data.labels = [...chart.originalLabels];
                chart.update('none');
            }
        }
    });
});
</script>
