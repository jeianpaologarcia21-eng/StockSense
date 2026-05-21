<?php
$page_title = 'Inventory - StockSense';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

// Handle Add Product Form Submission
$form_errors = [];
$old_input = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_product') {
    // Collect and trim all inputs
    $name     = trim($_POST['product_name'] ?? '');
    $code     = trim($_POST['serial_code'] ?? '');
    $cat_id   = trim($_POST['category_id'] ?? '');
    $unit     = $_POST['unit'] ?? 'Pieces';
    $qty      = trim($_POST['quantity'] ?? '');
    $reorder  = trim($_POST['reorder_level'] ?? '10');
    $cost     = trim($_POST['unit_cost'] ?? '');
    $price    = trim($_POST['selling_price'] ?? '');
    $expiry   = trim($_POST['expiration_date'] ?? '');
    $supplier = trim($_POST['supplier'] ?? '');
    $desc     = trim($_POST['description'] ?? '');

    // Keep old input for repopulating the form on error
    $old_input = compact('name','code','cat_id','unit','qty','reorder','cost','price','expiry','supplier','desc');

    // --- Validation rules ---
    if ($name === '') {
        $form_errors['product_name'] = 'Product name is required.';
    } else {
        // Duplicate name check
        $dup = $pdo->prepare("SELECT id FROM products WHERE LOWER(TRIM(product_name)) = LOWER(?)");
        $dup->execute([$name]);
        if ($dup->fetch()) {
            $form_errors['product_name'] = "A product named \"$name\" already exists.";
        }
    }

    if ($cat_id === '' || $cat_id === '0') {
        $form_errors['category_id'] = 'Please select a category.';
    }

    if ($qty === '') {
        $form_errors['quantity'] = 'Quantity is required.';
    } elseif (!is_numeric($qty) || (int)$qty < 0) {
        $form_errors['quantity'] = 'Quantity must be 0 or a positive number.';
    }

    if ($cost === '') {
        $form_errors['unit_cost'] = 'Unit cost is required.';
    } elseif (!is_numeric($cost) || (float)$cost < 0) {
        $form_errors['unit_cost'] = 'Unit cost must be 0 or a positive number.';
    }

    if ($price === '') {
        $form_errors['selling_price'] = 'Selling price is required.';
    } elseif (!is_numeric($price) || (float)$price < 0) {
        $form_errors['selling_price'] = 'Selling price must be 0 or a positive number.';
    }

    if ($supplier === '') {
        $form_errors['supplier'] = 'Supplier name is required.';
    }

    // If no errors, insert into DB
    if (empty($form_errors)) {
        if (empty($code)) {
            $code = 'PRD-' . strtoupper(substr(md5(uniqid()), 0, 6));
        }
        $expiry_val = $expiry !== '' ? $expiry : null;

        try {
            $stmt = $pdo->prepare("INSERT INTO products (serial_code, product_name, category_id, unit, quantity, reorder_level, unit_cost, selling_price, expiration_date, supplier, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$code, $name, $cat_id, $unit, (int)$qty, (int)$reorder, (float)$cost, (float)$price, $expiry_val, $supplier, $desc]);

            $_SESSION['flash_title'] = 'Success';
            $_SESSION['flash_msg']   = 'Product added successfully!';
            $_SESSION['flash_type']  = 'success';
            header("Location: inventory.php");
            exit;
        } catch(PDOException $e) {
            $_SESSION['flash_title'] = 'Error';
            if ($e->errorInfo[1] == 1062) {
                $form_errors['serial_code'] = "The serial code '$code' is already in use.";
            } else {
                $form_errors['_general'] = "Failed to add product: " . $e->getMessage();
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'edit_product') {
    $id       = (int)($_POST['product_id'] ?? 0);
    $name     = trim($_POST['product_name'] ?? '');
    $code     = trim($_POST['serial_code'] ?? '');
    $cat_id   = trim($_POST['category_id'] ?? '');
    $unit     = $_POST['unit'] ?? 'Pieces';
    $qty      = trim($_POST['quantity'] ?? '');
    $reorder  = trim($_POST['reorder_level'] ?? '10');
    $cost     = trim($_POST['unit_cost'] ?? '');
    $price    = trim($_POST['selling_price'] ?? '');
    $expiry   = trim($_POST['expiration_date'] ?? '');
    $supplier = trim($_POST['supplier'] ?? '');
    $desc     = trim($_POST['description'] ?? '');

    // Validation
    if ($name === '') {
        $form_errors['product_name'] = 'Product name is required.';
    } else {
        $dup = $pdo->prepare("SELECT id FROM products WHERE LOWER(TRIM(product_name)) = LOWER(?) AND id != ?");
        $dup->execute([$name, $id]);
        if ($dup->fetch()) {
            $form_errors['product_name'] = "A product named \"$name\" already exists.";
        }
    }
    if ($cat_id === '' || $cat_id === '0') { $form_errors['category_id'] = 'Please select a category.'; }
    if ($qty === '') { $form_errors['quantity'] = 'Quantity is required.'; } elseif (!is_numeric($qty) || (int)$qty < 0) { $form_errors['quantity'] = 'Quantity must be 0 or a positive number.'; }
    if ($cost === '') { $form_errors['unit_cost'] = 'Unit cost is required.'; } elseif (!is_numeric($cost) || (float)$cost < 0) { $form_errors['unit_cost'] = 'Unit cost must be 0 or a positive number.'; }
    if ($price === '') { $form_errors['selling_price'] = 'Selling price is required.'; } elseif (!is_numeric($price) || (float)$price < 0) { $form_errors['selling_price'] = 'Selling price must be 0 or a positive number.'; }
    if ($supplier === '') { $form_errors['supplier'] = 'Supplier name is required.'; }

    if (empty($form_errors)) {
        $expiry_val = $expiry !== '' ? $expiry : null;
        try {
            $stmt = $pdo->prepare("UPDATE products SET serial_code = ?, product_name = ?, category_id = ?, unit = ?, quantity = ?, reorder_level = ?, unit_cost = ?, selling_price = ?, expiration_date = ?, supplier = ?, description = ? WHERE id = ?");
            $stmt->execute([$code, $name, $cat_id, $unit, (int)$qty, (int)$reorder, (float)$cost, (float)$price, $expiry_val, $supplier, $desc, $id]);
            $_SESSION['flash_title'] = 'Updated!';
            $_SESSION['flash_msg']   = 'Product updated successfully!';
            $_SESSION['flash_type']  = 'success';
            header("Location: inventory.php");
            exit;
        } catch(PDOException $e) {
            $_SESSION['flash_title'] = 'Error';
            if ($e->errorInfo[1] == 1062) {
                $form_errors['serial_code'] = "The serial code '$code' is already in use.";
            } else {
                $form_errors['_general'] = "Failed to update product: " . $e->getMessage();
            }
        }
    }
}

// Handle Delete Product
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash_title'] = 'Deleted!';
        $_SESSION['flash_msg'] = 'Product has been deleted.';
        $_SESSION['flash_type'] = 'success';
    } catch(PDOException $e) {
        $_SESSION['flash_title'] = 'Error';
        $_SESSION['flash_msg'] = 'Failed to delete product. It might be linked to existing records.';
        $_SESSION['flash_type'] = 'error';
    }
    header("Location: inventory.php");
    exit;
}

// Fetch Categories for Filter and Modal
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Search and Filter Logic
$where = [];
$params = [];

if (!empty($_GET['search'])) {
    $where[] = "(p.product_name LIKE ? OR p.serial_code LIKE ?)";
    $search_term = "%" . $_GET['search'] . "%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($_GET['category'])) {
    $where[] = "p.category_id = ?";
    $params[] = $_GET['category'];
}

$where_clause = "";
if (!empty($where)) {
    $where_clause = " WHERE " . implode(" AND ", $where);
}

// Fetch Products
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    $where_clause 
    ORDER BY p.product_name ASC
");
$stmt->execute($params);
$products = $stmt->fetchAll();
$total_registered = count($products);
?>

<div id="content">
    <div class="d-flex justify-content-between align-items-center mb-1">
        <h2 class="page-title m-0">Inventory</h2>
        <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addProductModal">
            <i class="fas fa-plus"></i> Add Product
        </button>
    </div>
    <p class="page-subtitle"><?= $total_registered ?> products registered</p>

    <div class="custom-card">
        <div class="custom-card-body">
            <!-- Search and Filter -->
            <form method="GET" class="row g-3 mb-4">
                <div class="col-md-7">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control border-start-0 ps-0" name="search" placeholder="Search products or serial code... (Press Enter to search)" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                    </div>
                </div>
                <div class="col-md-5">
                    <select class="form-select" name="category" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <!-- Products Table -->
            <div class="table-responsive">
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Qty</th>
                            <th>Status</th>
                            <th>Expiry</th>
                            <th>Cost</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($products)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No products found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($products as $p): 
                                // Status Logic
                                if ($p['quantity'] <= 0) {
                                    $status_class = 'badge-out-stock';
                                    $status_text = 'Out of Stock';
                                } elseif ($p['quantity'] <= $p['reorder_level']) {
                                    $status_class = 'badge-low-stock';
                                    $status_text = 'Low Stock';
                                } else {
                                    $status_class = 'badge-in-stock';
                                    $status_text = 'In Stock';
                                }

                                // Expiry Logic
                                $expiry_text = '-';
                                $expiry_class = '';
                                if ($p['expiration_date']) {
                                    $days_left = (strtotime($p['expiration_date']) - time()) / (60 * 60 * 24);
                                    if ($days_left < 0) {
                                        $expiry_text = 'Expired';
                                        $expiry_class = 'text-danger fw-semibold';
                                    } elseif ($days_left <= 30) {
                                        $expiry_text = ceil($days_left) . 'd left';
                                        $expiry_class = 'text-warning fw-semibold';
                                    } else {
                                        $expiry_text = date('M j, Y', strtotime($p['expiration_date']));
                                    }
                                }
                            ?>
                            <tr>
                                <td>
                                    <span class="product-name-cell"><?= htmlspecialchars($p['product_name']) ?></span>
                                    <span class="product-code-cell"><?= htmlspecialchars($p['serial_code']) ?></span>
                                </td>
                                <td><?= htmlspecialchars($p['category_name']) ?></td>
                                <td class="fw-semibold"><?= $p['quantity'] ?> <span class="text-muted fw-normal" style="font-size: 0.8rem;"><?= htmlspecialchars($p['unit']) ?></span></td>
                                <td><span class="badge badge-custom <?= $status_class ?>"><?= $status_text ?></span></td>
                                <td class="<?= $expiry_class ?>"><?= $expiry_text ?></td>
                                <td>₱<?= number_format($p['unit_cost'], 2) ?></td>
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-link text-muted" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-h"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                            <li><a class="dropdown-item edit-btn" href="#" data-bs-toggle="modal" data-bs-target="#editProductModal" data-product='<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>'><i class="fas fa-edit fa-fw text-muted me-2"></i> Edit</a></li>
                                            <li><a class="dropdown-item" href="transactions.php?action=in&product_id=<?= $p['id'] ?>"><i class="fas fa-arrow-down fa-fw text-success me-2"></i> Stock In</a></li>
                                            <li><a class="dropdown-item" href="transactions.php?action=out&product_id=<?= $p['id'] ?>"><i class="fas fa-arrow-up fa-fw text-danger me-2"></i> Stock Out</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item text-danger" href="javascript:void(0);" onclick="confirmDelete(<?= $p['id'] ?>)"><i class="fas fa-trash fa-fw me-2"></i> Delete</a></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="inventory.php" id="addProductForm" novalidate>
                <input type="hidden" name="action" value="add_product">
                <div class="modal-body">

                    <?php if (!empty($form_errors['_general'])): ?>
                        <div class="alert alert-danger py-2"><?= htmlspecialchars($form_errors['_general']) ?></div>
                    <?php endif; ?>

                    <div class="row g-3">
                        <!-- Product Name -->
                        <div class="col-md-6">
                            <label class="form-label">Product Name <span class="text-danger">*</span></label>
                            <input type="text" id="product_name" class="form-control <?= isset($form_errors['product_name']) ? 'is-invalid' : '' ?>"
                                   name="product_name" value="<?= htmlspecialchars($old_input['name'] ?? '') ?>">
                            <div class="invalid-feedback"><?= $form_errors['product_name'] ?? 'Product name is required.' ?></div>
                        </div>

                        <!-- Serial Code -->
                        <div class="col-md-6">
                            <label class="form-label">Serial Code</label>
                            <input type="text" class="form-control <?= isset($form_errors['serial_code']) ? 'is-invalid' : '' ?>"
                                   name="serial_code" value="<?= htmlspecialchars($old_input['code'] ?? '') ?>"
                                   placeholder="Leave blank to auto-generate">
                            <div class="invalid-feedback"><?= $form_errors['serial_code'] ?? '' ?></div>
                        </div>

                        <!-- Category -->
                        <div class="col-md-6">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select id="category_id" class="form-select <?= isset($form_errors['category_id']) ? 'is-invalid' : '' ?>" name="category_id">
                                <option value="">Select Category</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (($old_input['cat_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"><?= $form_errors['category_id'] ?? 'Please select a category.' ?></div>
                        </div>

                        <!-- Unit -->
                        <div class="col-md-6">
                            <label class="form-label">Unit</label>
                            <select class="form-select" name="unit">
                                <?php foreach(['Pieces','Boxes','Vials','Bottles','Sachets','Tubes'] as $u): ?>
                                    <option value="<?= $u ?>" <?= (($old_input['unit'] ?? 'Pieces') == $u) ? 'selected' : '' ?>><?= $u ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Quantity -->
                        <div class="col-md-6">
                            <label class="form-label">Quantity <span class="text-danger">*</span></label>
                            <input type="number" id="quantity" class="form-control <?= isset($form_errors['quantity']) ? 'is-invalid' : '' ?>"
                                   name="quantity" value="<?= htmlspecialchars($old_input['qty'] ?? '0') ?>" min="0">
                            <div class="invalid-feedback"><?= $form_errors['quantity'] ?? 'Quantity must be 0 or a positive number.' ?></div>
                        </div>

                        <!-- Reorder Level -->
                        <div class="col-md-6">
                            <label class="form-label">Reorder Level</label>
                            <input type="number" class="form-control" name="reorder_level"
                                   value="<?= htmlspecialchars($old_input['reorder'] ?? '10') ?>" min="0">
                        </div>

                        <!-- Unit Cost -->
                        <div class="col-md-6">
                            <label class="form-label">Unit Cost (₱) <span class="text-danger">*</span></label>
                            <input type="number" id="unit_cost" class="form-control <?= isset($form_errors['unit_cost']) ? 'is-invalid' : '' ?>"
                                   name="unit_cost" value="<?= htmlspecialchars($old_input['cost'] ?? '0') ?>" step="0.01" min="0">
                            <div class="invalid-feedback"><?= $form_errors['unit_cost'] ?? 'Unit cost must be 0 or a positive number.' ?></div>
                        </div>

                        <!-- Selling Price -->
                        <div class="col-md-6">
                            <label class="form-label">Selling Price (₱) <span class="text-danger">*</span></label>
                            <input type="number" id="selling_price" class="form-control <?= isset($form_errors['selling_price']) ? 'is-invalid' : '' ?>"
                                   name="selling_price" value="<?= htmlspecialchars($old_input['price'] ?? '0') ?>" step="0.01" min="0">
                            <div class="invalid-feedback"><?= $form_errors['selling_price'] ?? 'Selling price must be 0 or a positive number.' ?></div>
                        </div>

                        <!-- Expiration Date -->
                        <div class="col-md-6">
                            <label class="form-label">Expiration Date</label>
                            <input type="date" class="form-control" name="expiration_date"
                                   value="<?= htmlspecialchars($old_input['expiry'] ?? '') ?>">
                        </div>

                        <!-- Supplier -->
                        <div class="col-md-6">
                            <label class="form-label">Supplier <span class="text-danger">*</span></label>
                            <input type="text" id="supplier" class="form-control <?= isset($form_errors['supplier']) ? 'is-invalid' : '' ?>"
                                   name="supplier" value="<?= htmlspecialchars($old_input['supplier'] ?? '') ?>">
                            <div class="invalid-feedback"><?= $form_errors['supplier'] ?? 'Supplier name is required.' ?></div>
                        </div>

                        <!-- Description -->
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($old_input['desc'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 px-4 pb-4">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom">Add Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Product Modal -->
<div class="modal fade" id="editProductModal" tabindex="-1" aria-labelledby="editProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="editProductModalLabel">Edit Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="inventory.php" method="POST" id="editProductForm">
                <div class="modal-body px-4">
                    <?php if(isset($form_errors['_general'])): ?>
                        <div class="alert alert-danger"><?= $form_errors['_general'] ?></div>
                    <?php endif; ?>
                    
                    <input type="hidden" name="action" value="edit_product">
                    <input type="hidden" name="product_id" id="edit_product_id">
                    
                    <div class="row g-3">
                        <!-- Product Name -->
                        <div class="col-md-6">
                            <label class="form-label">Product Name <span class="text-danger">*</span></label>
                            <input type="text" id="edit_product_name" class="form-control" name="product_name" required>
                            <div class="invalid-feedback">Product name is required.</div>
                        </div>

                        <!-- Serial Code -->
                        <div class="col-md-6">
                            <label class="form-label">Serial Code</label>
                            <input type="text" id="edit_serial_code" class="form-control" name="serial_code">
                        </div>

                        <!-- Category -->
                        <div class="col-md-6">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select id="edit_category_id" class="form-select" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>">
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select a category.</div>
                        </div>

                        <!-- Unit -->
                        <div class="col-md-6">
                            <label class="form-label">Unit</label>
                            <select id="edit_unit" class="form-select" name="unit">
                                <?php foreach(['Pieces','Boxes','Vials','Bottles','Sachets','Tubes'] as $u): ?>
                                    <option value="<?= $u ?>"><?= $u ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Quantity -->
                        <div class="col-md-6">
                            <label class="form-label">Quantity <span class="text-danger">*</span></label>
                            <input type="number" id="edit_quantity" class="form-control" name="quantity" min="0" required>
                            <div class="invalid-feedback">Quantity must be 0 or a positive number.</div>
                        </div>

                        <!-- Reorder Level -->
                        <div class="col-md-6">
                            <label class="form-label">Reorder Level</label>
                            <input type="number" id="edit_reorder_level" class="form-control" name="reorder_level" min="0">
                        </div>

                        <!-- Unit Cost -->
                        <div class="col-md-6">
                            <label class="form-label">Unit Cost (₱) <span class="text-danger">*</span></label>
                            <input type="number" id="edit_unit_cost" class="form-control" name="unit_cost" step="0.01" min="0" required>
                            <div class="invalid-feedback">Unit cost must be 0 or a positive number.</div>
                        </div>

                        <!-- Selling Price -->
                        <div class="col-md-6">
                            <label class="form-label">Selling Price (₱) <span class="text-danger">*</span></label>
                            <input type="number" id="edit_selling_price" class="form-control" name="selling_price" step="0.01" min="0" required>
                            <div class="invalid-feedback">Selling price must be 0 or a positive number.</div>
                        </div>

                        <!-- Expiration Date -->
                        <div class="col-md-6">
                            <label class="form-label">Expiration Date</label>
                            <input type="date" id="edit_expiration_date" class="form-control" name="expiration_date">
                        </div>

                        <!-- Supplier -->
                        <div class="col-md-6">
                            <label class="form-label">Supplier <span class="text-danger">*</span></label>
                            <input type="text" id="edit_supplier" class="form-control" name="supplier" required>
                            <div class="invalid-feedback">Supplier name is required.</div>
                        </div>

                        <!-- Description -->
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea id="edit_description" class="form-control" name="description" rows="3"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 px-4 pb-4">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>

<script>
// ── Auto-open modal if backend returned errors ──────────────────────────────
<?php if (!empty($form_errors)): ?>
document.addEventListener('DOMContentLoaded', function () {
    var modal = new bootstrap.Modal(document.getElementById('addProductModal'));
    modal.show();
});
<?php endif; ?>

// ── Frontend (JS) real-time + submit validation ─────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('addProductForm');

    // Helper: mark field invalid
    function setInvalid(field, msg) {
        field.classList.add('is-invalid');
        field.classList.remove('is-valid');
        let fb = field.nextElementSibling;
        if (fb && fb.classList.contains('invalid-feedback')) fb.textContent = msg;
    }

    // Helper: mark field valid
    function setValid(field) {
        field.classList.remove('is-invalid');
        field.classList.add('is-valid');
    }

    // ── Real-time validation ────────────────────────────────────────────────
    function validateField(field) {
        const id  = field.id;
        const val = field.value.trim();

        if (id === 'product_name') {
            if (val === '') { setInvalid(field, 'Product name is required.'); return false; }
            setValid(field); return true;
        }
        if (id === 'category_id') {
            if (val === '' || val === '0') { setInvalid(field, 'Please select a category.'); return false; }
            setValid(field); return true;
        }
        if (id === 'quantity') {
            if (val === '' || isNaN(val) || Number(val) < 0) { setInvalid(field, 'Quantity must be 0 or a positive number.'); return false; }
            setValid(field); return true;
        }
        if (id === 'unit_cost') {
            if (val === '' || isNaN(val) || Number(val) < 0) { setInvalid(field, 'Unit cost must be 0 or a positive number.'); return false; }
            setValid(field); return true;
        }
        if (id === 'selling_price') {
            if (val === '' || isNaN(val) || Number(val) < 0) { setInvalid(field, 'Selling price must be 0 or a positive number.'); return false; }
            setValid(field); return true;
        }
        if (id === 'supplier') {
            if (val === '') { setInvalid(field, 'Supplier name is required.'); return false; }
            setValid(field); return true;
        }
        return true;
    }

    let formSubmitted = false;

    // Attach input/change listeners to validated fields (only validate AFTER first submit attempt)
    ['product_name','category_id','quantity','unit_cost','selling_price','supplier'].forEach(function(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('input', function () { if(formSubmitted) validateField(el); });
        el.addEventListener('change', function () { if(formSubmitted) validateField(el); });
    });

    // ── On submit: validate ALL, stop if any fail ───────────────────────────
    form.addEventListener('submit', function (e) {
        formSubmitted = true;
        let firstInvalid = null;
        let valid = true;

        ['product_name','category_id','quantity','unit_cost','selling_price','supplier'].forEach(function(id) {
            const el = document.getElementById(id);
            if (!el) return;
            if (!validateField(el)) {
                valid = false;
                if (!firstInvalid) firstInvalid = el;
            }
        });

        if (!valid) {
            e.preventDefault();
            e.stopPropagation();
            if (firstInvalid) firstInvalid.focus();
        }
    });

    // ── Edit Modal Population ───────────────────────────────────────────────
    document.querySelectorAll('.edit-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const product = JSON.parse(this.getAttribute('data-product'));
            document.getElementById('edit_product_id').value = product.id;
            document.getElementById('edit_product_name').value = product.product_name;
            document.getElementById('edit_serial_code').value = product.serial_code;
            document.getElementById('edit_category_id').value = product.category_id;
            document.getElementById('edit_unit').value = product.unit;
            document.getElementById('edit_quantity').value = product.quantity;
            document.getElementById('edit_reorder_level').value = product.reorder_level;
            document.getElementById('edit_unit_cost').value = product.unit_cost;
            document.getElementById('edit_selling_price').value = product.selling_price;
            document.getElementById('edit_expiration_date').value = product.expiration_date || '';
            document.getElementById('edit_supplier').value = product.supplier;
            document.getElementById('edit_description').value = product.description || '';
        });
    });

    // ── Edit Form Validation (Similar to Add Form) ──────────────────────────
    const editForm = document.getElementById('editProductForm');
    let editFormSubmitted = false;
    
    ['edit_product_name','edit_category_id','edit_quantity','edit_unit_cost','edit_selling_price','edit_supplier'].forEach(function(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('input', function () { if(editFormSubmitted) validateField(el); });
        el.addEventListener('change', function () { if(editFormSubmitted) validateField(el); });
    });

    editForm.addEventListener('submit', function(e) {
        editFormSubmitted = true;
        let firstInvalid = null;
        let valid = true;

        ['edit_product_name','edit_category_id','edit_quantity','edit_unit_cost','edit_selling_price','edit_supplier'].forEach(function(id) {
            const el = document.getElementById(id);
            if (!el) return;
            if (!validateField(el)) {
                valid = false;
                if (!firstInvalid) firstInvalid = el;
            }
        });

        if (!valid) {
            e.preventDefault();
            e.stopPropagation();
            if (firstInvalid) firstInvalid.focus();
        }
    });
});

// ── Delete confirmation ────────────────────────────────────────────────────
function confirmDelete(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e53e3e',
        cancelButtonColor: '#718096',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'inventory.php?delete=' + id;
        }
    });
}
</script>
