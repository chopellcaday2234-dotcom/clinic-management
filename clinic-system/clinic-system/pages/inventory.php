<?php
// ============================================================
// pages/inventory.php - Medicine Inventory
// ============================================================
session_start();
define('BASE_URL', '../');
require_once '../config/connection.php';
require_once '../includes/auth.php';
requireLogin();
requireRole(['admin','staff']);

$page_title  = 'Inventory';
$active_page = 'inventory';

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM inventory WHERE id = $id");
    $_SESSION['flash'] = ['type'=>'success','msg'=>'Medicine deleted.'];
    header("Location: inventory.php");
    exit();
}

// Handle stock update (add/deduct)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['stock_action'])) {
    $inv_id = (int)$_POST['inv_id'];
    $qty    = (int)$_POST['qty'];
    $action = $_POST['stock_action'];

    if ($qty <= 0) {
        $_SESSION['flash'] = ['type'=>'danger','msg'=>'Quantity must be greater than 0.'];
    } else {
        $current = mysqli_fetch_row(mysqli_query($conn, "SELECT quantity FROM inventory WHERE id=$inv_id"))[0];
        if ($action === 'deduct') {
            if ($qty > $current) {
                $_SESSION['flash'] = ['type'=>'danger','msg'=>'Insufficient stock to deduct.'];
            } else {
                mysqli_query($conn, "UPDATE inventory SET quantity = quantity - $qty WHERE id=$inv_id");
                $_SESSION['flash'] = ['type'=>'success','msg'=>"Deducted $qty units from stock."];
            }
        } else {
            mysqli_query($conn, "UPDATE inventory SET quantity = quantity + $qty WHERE id=$inv_id");
            $_SESSION['flash'] = ['type'=>'success','msg'=>"Added $qty units to stock."];
        }
    }
    header("Location: inventory.php");
    exit();
}

// Search
$search = trim($_GET['search'] ?? '');
$where  = '';
if ($search !== '') {
    $s = mysqli_real_escape_string($conn, $search);
    $where = "WHERE medicine_name LIKE '%$s%' OR category LIKE '%$s%'";
}

$medicines = mysqli_query($conn, "SELECT * FROM inventory $where ORDER BY medicine_name");

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

include '../includes/header.php';
?>

<?php if($flash): ?>
<div class="alert alert-<?php echo $flash['type']; ?>">
    <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($flash['msg']); ?>
</div>
<?php endif; ?>

<!-- Stock Update Modal (simple inline) -->
<div id="stockModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:999;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:12px;padding:28px;min-width:300px;box-shadow:0 20px 60px rgba(0,0,0,.3);">
        <h3 style="margin-bottom:16px;font-size:16px;" id="modalTitle">Update Stock</h3>
        <form method="POST" id="stockForm">
            <input type="hidden" name="inv_id" id="modalInvId">
            <input type="hidden" name="stock_action" id="modalAction">
            <div class="form-group">
                <label>Quantity</label>
                <input type="number" name="qty" class="form-control" min="1" value="1" required id="modalQty">
            </div>
            <div style="display:flex;gap:10px;margin-top:16px;">
                <button type="submit" class="btn btn-primary" id="modalBtn">Confirm</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fa-solid fa-pills"></i> Medicine Inventory</h3>
        <a href="inventory_form.php" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Add Medicine
        </a>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar">
            <input type="text" name="search" class="form-control"
                   placeholder="Search medicine or category..."
                   value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
            <?php if($search): ?>
            <a href="inventory.php" class="btn btn-outline btn-sm">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Medicine Name</th>
                    <th>Category</th>
                    <th>Stock</th>
                    <th>Unit</th>
                    <th>Price (₱)</th>
                    <th>Expiry</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if(mysqli_num_rows($medicines) > 0):
                $i = 1;
                while($row = mysqli_fetch_assoc($medicines)):
                $low = $row['quantity'] <= 5; ?>
            <tr <?php echo $low?'style="background:#fff5f5;"':''; ?>>
                <td><?php echo $i++; ?></td>
                <td><strong><?php echo htmlspecialchars($row['medicine_name']); ?></strong></td>
                <td><?php echo htmlspecialchars($row['category'] ?: '—'); ?></td>
                <td class="<?php echo $low?'low-stock':''; ?>">
                    <?php echo $row['quantity']; ?>
                    <?php if($low): ?> <span style="font-size:11px;background:#fee2e2;color:#dc2626;padding:2px 6px;border-radius:4px;">LOW</span><?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($row['unit']); ?></td>
                <td><?php echo number_format($row['price'], 2); ?></td>
                <td><?php echo $row['expiry_date'] ? date('M d, Y', strtotime($row['expiry_date'])) : '—'; ?></td>
                <td>
                    <div class="actions-group">
                        <button class="btn btn-success btn-sm" title="Add Stock"
                                onclick="openModal(<?php echo $row['id']; ?>, 'add', '<?php echo htmlspecialchars(addslashes($row['medicine_name'])); ?>')">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                        <button class="btn btn-warning btn-sm" title="Deduct Stock"
                                onclick="openModal(<?php echo $row['id']; ?>, 'deduct', '<?php echo htmlspecialchars(addslashes($row['medicine_name'])); ?>')">
                            <i class="fa-solid fa-minus"></i>
                        </button>
                        <a href="inventory_form.php?id=<?php echo $row['id']; ?>" class="btn btn-info btn-sm" title="Edit">
                            <i class="fa-solid fa-pen"></i>
                        </a>
                        <?php if(currentRole()==='admin'): ?>
                        <a href="inventory.php?delete=<?php echo $row['id']; ?>"
                           class="btn btn-danger btn-sm" title="Delete"
                           onclick="return confirm('Delete this medicine?')">
                            <i class="fa-solid fa-trash"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="8">
                <div class="empty-state">
                    <i class="fa-solid fa-pills"></i>
                    <p>No medicines in inventory.</p>
                </div>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function openModal(id, action, name) {
    document.getElementById('modalInvId').value = id;
    document.getElementById('modalAction').value = action;
    document.getElementById('modalTitle').textContent = (action === 'add' ? 'Add Stock — ' : 'Deduct Stock — ') + name;
    document.getElementById('modalBtn').textContent = action === 'add' ? 'Add Stock' : 'Deduct Stock';
    document.getElementById('modalBtn').className = 'btn ' + (action === 'add' ? 'btn-success' : 'btn-warning');
    document.getElementById('modalQty').value = 1;
    document.getElementById('stockModal').style.display = 'flex';
}
function closeModal() {
    document.getElementById('stockModal').style.display = 'none';
}
</script>

<?php include '../includes/footer.php'; ?>
