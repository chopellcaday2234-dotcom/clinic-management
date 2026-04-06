<?php
// ============================================================
// pages/inventory_form.php - Add / Edit Medicine
// ============================================================
session_start();
define('BASE_URL', '../');
require_once '../config/connection.php';
require_once '../includes/auth.php';
requireLogin();
requireRole(['admin','staff']);

$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit = ($id > 0);

$page_title  = $edit ? 'Edit Medicine' : 'Add Medicine';
$active_page = 'inventory';

$defaults = ['medicine_name'=>'','category'=>'','quantity'=>0,'unit'=>'pcs','price'=>'','expiry_date'=>''];

if ($edit) {
    $r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM inventory WHERE id=$id"));
    if (!$r) { header("Location: inventory.php"); exit(); }
    $defaults = $r;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['medicine_name'] ?? '');
    $cat     = trim($_POST['category']      ?? '');
    $qty     = (int)($_POST['quantity']     ?? 0);
    $unit    = trim($_POST['unit']          ?? 'pcs');
    $price   = (float)($_POST['price']      ?? 0);
    $expiry  = $_POST['expiry_date']         ?? '';

    if ($name === '') $errors[] = 'Medicine name is required.';
    if ($qty  <  0)  $errors[] = 'Quantity cannot be negative.';

    if (empty($errors)) {
        $name_e  = mysqli_real_escape_string($conn, $name);
        $cat_e   = mysqli_real_escape_string($conn, $cat);
        $unit_e  = mysqli_real_escape_string($conn, $unit);
        $expiry_e = $expiry ? "'".mysqli_real_escape_string($conn,$expiry)."'" : 'NULL';

        if ($edit) {
            mysqli_query($conn,
                "UPDATE inventory SET medicine_name='$name_e', category='$cat_e',
                 quantity=$qty, unit='$unit_e', price=$price, expiry_date=$expiry_e
                 WHERE id=$id");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Medicine updated.'];
        } else {
            mysqli_query($conn,
                "INSERT INTO inventory (medicine_name, category, quantity, unit, price, expiry_date)
                 VALUES ('$name_e','$cat_e',$qty,'$unit_e',$price,$expiry_e)");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Medicine added to inventory.'];
        }
        header("Location: inventory.php");
        exit();
    }
    $defaults = array_merge($defaults, $_POST);
}

include '../includes/header.php';
?>

<?php if(!empty($errors)): ?>
<div class="alert alert-danger">
    <i class="fa-solid fa-circle-exclamation"></i>
    <?php echo implode(' ', array_map('htmlspecialchars', $errors)); ?>
</div>
<?php endif; ?>

<div class="card" style="max-width:640px;">
    <div class="card-header">
        <h3><i class="fa-solid fa-<?php echo $edit?'pen':'capsules'; ?>"></i> <?php echo $page_title; ?></h3>
        <a href="inventory.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>Medicine Name *</label>
                    <input type="text" name="medicine_name" class="form-control"
                           placeholder="e.g. Paracetamol 500mg"
                           value="<?php echo htmlspecialchars($defaults['medicine_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <input type="text" name="category" class="form-control"
                           placeholder="e.g. Analgesic, Antibiotic"
                           value="<?php echo htmlspecialchars($defaults['category']); ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Quantity</label>
                    <input type="number" name="quantity" class="form-control" min="0"
                           value="<?php echo htmlspecialchars($defaults['quantity']); ?>">
                </div>
                <div class="form-group">
                    <label>Unit</label>
                    <select name="unit" class="form-control">
                        <?php foreach(['pcs','tablets','capsules','bottles','sachets','boxes','vials'] as $u): ?>
                        <option value="<?php echo $u; ?>" <?php echo $defaults['unit']==$u?'selected':''; ?>>
                            <?php echo ucfirst($u); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Price per Unit (₱)</label>
                    <input type="number" name="price" class="form-control" step="0.01" min="0"
                           placeholder="0.00"
                           value="<?php echo htmlspecialchars($defaults['price']); ?>">
                </div>
                <div class="form-group">
                    <label>Expiry Date</label>
                    <input type="date" name="expiry_date" class="form-control"
                           value="<?php echo htmlspecialchars($defaults['expiry_date']); ?>">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <?php echo $edit ? 'Update Medicine' : 'Save Medicine'; ?>
                </button>
                <a href="inventory.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
