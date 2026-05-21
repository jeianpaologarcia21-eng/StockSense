<?php
$page_title = 'Alerts - StockSense';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

// Out of Stock (Quantity = 0)
$stmt = $pdo->query("SELECT * FROM products WHERE quantity <= 0 ORDER BY product_name");
$out_of_stock = $stmt->fetchAll();

// Low Stock (0 < Quantity <= Reorder Level)
$stmt = $pdo->query("SELECT * FROM products WHERE quantity > 0 AND quantity <= reorder_level ORDER BY quantity ASC");
$low_stock = $stmt->fetchAll();

// Expired Products (Expiration Date < Today)
$stmt = $pdo->query("SELECT * FROM products WHERE expiration_date IS NOT NULL AND expiration_date < CURDATE() ORDER BY expiration_date DESC");
$expired = $stmt->fetchAll();

// Expiring Soon (Today <= Expiration Date <= Today + 30 Days)
$stmt = $pdo->query("SELECT * FROM products WHERE expiration_date IS NOT NULL AND expiration_date >= CURDATE() AND expiration_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY expiration_date ASC");
$expiring_soon = $stmt->fetchAll();
?>

<div id="content">
    <h2 class="page-title">Alerts</h2>
    <p class="page-subtitle">Items that need your attention</p>

    <!-- Out of Stock -->
    <div class="custom-card border-danger mb-4">
        <div class="custom-card-header bg-white border-danger d-flex align-items-center gap-2">
            <i class="fas fa-exclamation-circle text-danger"></i>
            <h5 class="text-danger m-0">Out of Stock</h5>
            <span class="badge bg-light text-dark border ms-2"><?= count($out_of_stock) ?></span>
        </div>
        <div class="custom-card-body p-0">
            <?php if(empty($out_of_stock)): ?>
                <div class="p-4 text-muted">No items are out of stock.</div>
            <?php else: ?>
                <div class="px-4 py-2">
                    <?php foreach($out_of_stock as $p): ?>
                        <div class="alert-list-item d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-3">
                                <div class="alert-icon-wrapper alert-icon-danger">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold"><?= htmlspecialchars($p['product_name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.8rem;">Reorder level: <?= $p['reorder_level'] ?> <?= $p['unit'] ?></div>
                                </div>
                            </div>
                            <div class="text-muted" style="font-size: 0.8rem;"><?= htmlspecialchars($p['serial_code']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Low Stock -->
    <div class="custom-card border-warning mb-4">
        <div class="custom-card-header bg-white border-warning d-flex align-items-center gap-2">
            <i class="fas fa-exclamation-triangle text-warning"></i>
            <h5 class="text-warning m-0">Low Stock</h5>
            <span class="badge bg-light text-dark border ms-2"><?= count($low_stock) ?></span>
        </div>
        <div class="custom-card-body p-0">
            <?php if(empty($low_stock)): ?>
                <div class="p-4 text-muted">No items are low on stock.</div>
            <?php else: ?>
                <div class="px-4 py-2">
                    <?php foreach($low_stock as $p): ?>
                        <div class="alert-list-item d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-3">
                                <div class="alert-icon-wrapper alert-icon-warning">
                                    <i class="fas fa-boxes"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold"><?= htmlspecialchars($p['product_name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.8rem;"><?= $p['quantity'] ?> <?= $p['unit'] ?> remaining — reorder at <?= $p['reorder_level'] ?></div>
                                </div>
                            </div>
                            <div class="text-muted" style="font-size: 0.8rem;"><?= htmlspecialchars($p['serial_code']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Expired Products -->
    <div class="custom-card border-danger mb-4">
        <div class="custom-card-header bg-white border-danger d-flex align-items-center gap-2">
            <i class="fas fa-skull-crossbones text-danger"></i>
            <h5 class="text-danger m-0">Expired Products</h5>
            <span class="badge bg-light text-dark border ms-2"><?= count($expired) ?></span>
        </div>
        <div class="custom-card-body p-0">
            <?php if(empty($expired)): ?>
                <div class="p-4 text-muted">No expired products.</div>
            <?php else: ?>
                <div class="px-4 py-2">
                    <?php foreach($expired as $p): ?>
                        <div class="alert-list-item d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-3">
                                <div class="alert-icon-wrapper alert-icon-danger">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold"><?= htmlspecialchars($p['product_name']) ?></div>
                                    <div class="text-danger" style="font-size: 0.8rem;">Expired <?= date('M d, Y', strtotime($p['expiration_date'])) ?></div>
                                </div>
                            </div>
                            <div class="text-muted" style="font-size: 0.8rem;"><?= htmlspecialchars($p['serial_code']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Expiring Soon -->
    <div class="custom-card border-warning mb-4">
        <div class="custom-card-header bg-white border-warning d-flex align-items-center gap-2">
            <i class="fas fa-hourglass-half text-warning"></i>
            <h5 class="text-warning m-0">Expiring Soon (within 30 days)</h5>
            <span class="badge bg-light text-dark border ms-2"><?= count($expiring_soon) ?></span>
        </div>
        <div class="custom-card-body p-0">
            <?php if(empty($expiring_soon)): ?>
                <div class="p-4 text-muted">No products expiring soon.</div>
            <?php else: ?>
                <div class="px-4 py-2">
                    <?php foreach($expiring_soon as $p): 
                        $days_left = ceil((strtotime($p['expiration_date']) - time()) / (60 * 60 * 24));
                    ?>
                        <div class="alert-list-item d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-3">
                                <div class="alert-icon-wrapper alert-icon-warning">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold"><?= htmlspecialchars($p['product_name']) ?></div>
                                    <div class="text-warning" style="font-size: 0.8rem;">Expires <?= date('M d, Y', strtotime($p['expiration_date'])) ?> (<?= $days_left ?> days left)</div>
                                </div>
                            </div>
                            <div class="text-muted" style="font-size: 0.8rem;"><?= htmlspecialchars($p['serial_code']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
