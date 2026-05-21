<?php
$page_title = 'Transactions - StockSense';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

// Handle Stock In / Stock Out
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'record_txn') {
    $product_id = $_POST['product_id'];
    $type = $_POST['type']; // 'in' or 'out'
    $qty = (int)$_POST['quantity'];
    $reason = trim($_POST['reason']);
    $reference = trim($_POST['reference_no']);
    $user_id = $_SESSION['user_id'] ?? 1;

    try {
        if ($qty <= 0) {
            throw new Exception("Quantity must be greater than zero.");
        }

        $pdo->beginTransaction();

        // Lock row and check current stock
        $stmt = $pdo->prepare("SELECT quantity FROM products WHERE id = ? FOR UPDATE");
        $stmt->execute([$product_id]);
        $current_qty = $stmt->fetchColumn();

        if ($type == 'out' && $current_qty < $qty) {
            throw new Exception("Insufficient stock. Current quantity is $current_qty.");
        }

        // Insert transaction
        $stmt = $pdo->prepare("INSERT INTO transactions (product_id, user_id, type, quantity, reason, reference_no) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$product_id, $user_id, $type, $qty, $reason, $reference]);

        // Update product quantity
        if ($type == 'in') {
            $stmt = $pdo->prepare("UPDATE products SET quantity = quantity + ? WHERE id = ?");
        } else {
            $stmt = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
        }
        $stmt->execute([$qty, $product_id]);

        $pdo->commit();
        
        $_SESSION['flash_title'] = 'Success';
        $_SESSION['flash_msg'] = 'Transaction recorded successfully!';
        $_SESSION['flash_type'] = 'success';
        header("Location: transactions.php");
        exit;
    } catch(Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_title'] = 'Error';
        $_SESSION['flash_msg'] = $e->getMessage();
        $_SESSION['flash_type'] = 'error';
        header("Location: transactions.php");
        exit;
    }
}

// Fetch Filters
$where = [];
$params = [];

if (!empty($_GET['search'])) {
    $where[] = "(p.product_name LIKE ? OR t.reference_no LIKE ? OR t.reason LIKE ?)";
    $search_term = "%" . $_GET['search'] . "%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($_GET['type'])) {
    $where[] = "t.type = ?";
    $params[] = $_GET['type'];
}

$where_clause = "";
if (!empty($where)) {
    $where_clause = " WHERE " . implode(" AND ", $where);
}

// Fetch Transactions
$stmt = $pdo->prepare("
    SELECT t.*, p.product_name 
    FROM transactions t 
    JOIN products p ON t.product_id = p.id 
    $where_clause 
    ORDER BY t.transaction_date DESC
");
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Fetch products for modal
$stmt = $pdo->query("SELECT id, product_name, quantity, unit, serial_code FROM products ORDER BY product_name");
$products_list = $stmt->fetchAll();
?>

<div id="content">
    <div class="d-flex justify-content-between align-items-center mb-1">
        <h2 class="page-title m-0">Transactions</h2>
        <div>
            <button class="btn btn-outline-success me-2" data-bs-toggle="modal" data-bs-target="#transactionModal" onclick="setTxnType('in')">
                <i class="fas fa-arrow-down"></i> Stock In
            </button>
            <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#transactionModal" onclick="setTxnType('out')">
                <i class="fas fa-arrow-up"></i> Stock Out
            </button>
        </div>
    </div>
    <p class="page-subtitle">Stock movement history</p>

    <div class="custom-card">
        <div class="custom-card-body">
            <!-- Search and Filter -->
            <form method="GET" class="row g-3 mb-4">
                <div class="col-md-7">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control border-start-0 ps-0" name="search" placeholder="Search by product or reference... (Press Enter to search)" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                    </div>
                </div>
                <div class="col-md-5">
                    <select class="form-select" name="type" onchange="this.form.submit()">
                        <option value="">All Transactions</option>
                        <option value="in" <?= (isset($_GET['type']) && $_GET['type'] == 'in') ? 'selected' : '' ?>>Stock In</option>
                        <option value="out" <?= (isset($_GET['type']) && $_GET['type'] == 'out') ? 'selected' : '' ?>>Stock Out</option>
                    </select>
                </div>
            </form>

            <!-- Transactions Table -->
            <div class="table-responsive">
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Product</th>
                            <th>Type</th>
                            <th>Qty</th>
                            <th>Reason</th>
                            <th>Reference</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($transactions)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No transactions found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($transactions as $txn): 
                                $is_in = $txn['type'] == 'in';
                                $type_class = $is_in ? 'badge-stock-in' : 'badge-stock-out';
                                $type_text = $is_in ? 'Stock In' : 'Stock Out';
                                $icon = $is_in ? 'fa-arrow-down' : 'fa-arrow-up';
                                $qty_prefix = $is_in ? '+' : '-';
                            ?>
                            <tr>
                                <td class="text-muted" style="font-size: 0.85rem;"><?= date('M d, Y g:i A', strtotime($txn['transaction_date'])) ?></td>
                                <td class="product-name-cell"><?= htmlspecialchars($txn['product_name']) ?></td>
                                <td>
                                    <span class="badge badge-custom <?= $type_class ?>">
                                        <i class="fas <?= $icon ?> me-1"></i> <?= $type_text ?>
                                    </span>
                                </td>
                                <td class="fw-bold <?= $is_in ? 'text-success' : 'text-danger' ?>">
                                    <?= $qty_prefix . $txn['quantity'] ?>
                                </td>
                                <td><?= htmlspecialchars($txn['reason'] ?: '-') ?></td>
                                <td class="text-muted" style="font-size: 0.85rem;"><?= htmlspecialchars($txn['reference_no'] ?: '-') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Transaction Modal -->
<div class="modal fade" id="transactionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="txnModalTitle">Record Transaction</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="transactions.php">
                <input type="hidden" name="action" value="record_txn">
                <input type="hidden" name="type" id="txnType" value="in">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Product *</label>
                        <select class="form-select" name="product_id" id="txnProduct" required onchange="generateReference()">
                            <option value="" data-serial="">Select Product...</option>
                            <?php foreach($products_list as $p): ?>
                                <option value="<?= $p['id'] ?>" data-serial="<?= htmlspecialchars($p['serial_code']) ?>">
                                    <?= htmlspecialchars($p['product_name']) ?> (Qty: <?= $p['quantity'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantity *</label>
                        <input type="number" class="form-control" name="quantity" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reason</label>
                        <input type="text" class="form-control" name="reason" placeholder="e.g. Restock, Used for surgery">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reference No.</label>
                        <input type="text" class="form-control" name="reference_no" id="txnReference" placeholder="Auto-generated" readonly>
                    </div>
                </div>
                <div class="modal-footer border-top-0 px-4 pb-4">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom" id="txnSubmitBtn">Save Transaction</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
function generateReference() {
    const type = document.getElementById('txnType').value;
    const select = document.getElementById('txnProduct');
    const serial = select.options[select.selectedIndex].getAttribute('data-serial');
    
    if (!serial) {
        document.getElementById('txnReference').value = '';
        return;
    }

    const date = new Date();
    const dateString = date.getFullYear().toString() + 
                       (date.getMonth() + 1).toString().padStart(2, '0') + 
                       date.getDate().toString().padStart(2, '0');
    const randomSuffix = Math.floor(1000 + Math.random() * 9000);
    const prefix = type === 'in' ? 'IN' : 'OUT';
    
    document.getElementById('txnReference').value = prefix + '-' + serial + '-' + dateString + '-' + randomSuffix;
}

function setTxnType(type) {
    document.getElementById('txnType').value = type;
    const title = type === 'in' ? 'Stock In (Receive)' : 'Stock Out (Release)';
    document.getElementById('txnModalTitle').innerText = title;
    const btn = document.getElementById('txnSubmitBtn');
    
    // Clear reference and product selection when opening a new blank modal
    document.getElementById('txnReference').value = '';
    document.getElementById('txnProduct').value = '';
    
    if(type === 'in') {
        btn.className = 'btn btn-success';
        btn.innerText = 'Record Stock In';
    } else {
        btn.className = 'btn btn-danger';
        btn.innerText = 'Record Stock Out';
    }
}

// Check if action was passed via URL (from inventory page)
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const action = urlParams.get('action');
    const productId = urlParams.get('product_id');
    
    if ((action === 'in' || action === 'out') && productId) {
        setTxnType(action);
        document.getElementById('txnProduct').value = productId;
        generateReference(); // Generate it immediately since product is pre-selected
        var myModal = new bootstrap.Modal(document.getElementById('transactionModal'));
        myModal.show();
        
        // Remove params from URL cleanly without refreshing
        window.history.replaceState({}, document.title, window.location.pathname);
    }
});
</script>
