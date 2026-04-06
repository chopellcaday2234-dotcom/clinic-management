<?php
// ============================================================
// pages/billing.php - Billing List
// ============================================================
session_start();
define('BASE_URL', '../');
require_once '../config/connection.php';
require_once '../includes/auth.php';
requireLogin();
requireRole(['admin','staff']);

$page_title  = 'Billing';
$active_page = 'billing';

// Toggle paid/unpaid
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $current = mysqli_fetch_row(mysqli_query($conn, "SELECT status FROM billing WHERE id=$id"))[0];
    $new_status = $current === 'Paid' ? 'Unpaid' : 'Paid';
    mysqli_query($conn, "UPDATE billing SET status='$new_status' WHERE id=$id");
    $_SESSION['flash'] = ['type'=>'success','msg'=>"Bill marked as $new_status."];
    header("Location: billing.php");
    exit();
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM billing WHERE id=$id");
    $_SESSION['flash'] = ['type'=>'success','msg'=>'Bill deleted.'];
    header("Location: billing.php");
    exit();
}

// Filter
$filter = $_GET['filter'] ?? '';
$where  = "WHERE 1";
if ($filter !== '') {
    $f = mysqli_real_escape_string($conn, $filter);
    $where .= " AND b.status='$f'";
}

$bills = mysqli_query($conn,
    "SELECT b.*, p.name AS patient_name
     FROM billing b
     JOIN patients p ON b.patient_id = p.id
     $where
     ORDER BY b.bill_date DESC, b.created_at DESC");

// Summary stats
$total_revenue = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) FROM billing WHERE status='Paid'"))[0];
$total_unpaid  = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) FROM billing WHERE status='Unpaid'"))[0];

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

include '../includes/header.php';
?>

<?php if($flash): ?>
<div class="alert alert-<?php echo $flash['type']; ?>">
    <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($flash['msg']); ?>
</div>
<?php endif; ?>

<!-- Summary Cards -->
<div class="stats-grid" style="margin-bottom:20px;">
    <div class="stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-peso-sign"></i></div>
        <div><div class="stat-value">₱<?php echo number_format($total_revenue, 2); ?></div><div class="stat-label">Total Collected</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="fa-solid fa-clock"></i></div>
        <div><div class="stat-value">₱<?php echo number_format($total_unpaid, 2); ?></div><div class="stat-label">Outstanding Balance</div></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fa-solid fa-file-invoice-dollar"></i> Bills</h3>
        <a href="billing_form.php" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Create Bill
        </a>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar">
            <label style="font-size:13px;font-weight:600;margin-right:4px;">Filter:</label>
            <select name="filter" class="form-control" style="max-width:160px;" onchange="this.form.submit()">
                <option value="">All</option>
                <option value="Paid"   <?php echo $filter==='Paid'?'selected':''; ?>>Paid</option>
                <option value="Unpaid" <?php echo $filter==='Unpaid'?'selected':''; ?>>Unpaid</option>
            </select>
            <?php if($filter): ?>
            <a href="billing.php" class="btn btn-outline btn-sm">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Patient</th>
                    <th>Description</th>
                    <th>Amount (₱)</th>
                    <th>Bill Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if(mysqli_num_rows($bills) > 0):
                $i = 1;
                while($row = mysqli_fetch_assoc($bills)): ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><strong><?php echo htmlspecialchars($row['patient_name']); ?></strong></td>
                <td><?php echo htmlspecialchars($row['description'] ?: '—'); ?></td>
                <td><strong>₱<?php echo number_format($row['amount'], 2); ?></strong></td>
                <td><?php echo date('M d, Y', strtotime($row['bill_date'])); ?></td>
                <td><span class="badge badge-<?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span></td>
                <td>
                    <div class="actions-group">
                        <a href="billing.php?toggle=<?php echo $row['id']; ?>"
                           class="btn btn-<?php echo $row['status']==='Paid'?'warning':'success'; ?> btn-sm"
                           title="<?php echo $row['status']==='Paid'?'Mark Unpaid':'Mark Paid'; ?>"
                           onclick="return confirm('Change payment status?')">
                            <i class="fa-solid fa-<?php echo $row['status']==='Paid'?'rotate-left':'check'; ?>"></i>
                            <?php echo $row['status']==='Paid'?'Unpaid':'Mark Paid'; ?>
                        </a>
                        <a href="billing_form.php?id=<?php echo $row['id']; ?>" class="btn btn-info btn-sm" title="Edit">
                            <i class="fa-solid fa-pen"></i>
                        </a>
                        <?php if(currentRole()==='admin'): ?>
                        <a href="billing.php?delete=<?php echo $row['id']; ?>"
                           class="btn btn-danger btn-sm" title="Delete"
                           onclick="return confirm('Delete this bill?')">
                            <i class="fa-solid fa-trash"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="7">
                <div class="empty-state">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                    <p>No bills found.</p>
                </div>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
