<?php
// ============================================================
// pages/billing_form.php - Create / Edit Bill
// ============================================================
session_start();
define('BASE_URL', '../');
require_once '../config/connection.php';
require_once '../includes/auth.php';
requireLogin();
requireRole(['admin','staff']);

$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit = ($id > 0);

$page_title  = $edit ? 'Edit Bill' : 'Create Bill';
$active_page = 'billing';

$defaults = [
    'patient_id'=>'','appointment_id'=>'','description'=>'',
    'amount'=>'','status'=>'Unpaid','bill_date'=>date('Y-m-d')
];

if ($edit) {
    $r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM billing WHERE id=$id"));
    if (!$r) { header("Location: billing.php"); exit(); }
    $defaults = $r;
}

$patients     = mysqli_query($conn, "SELECT id, name FROM patients ORDER BY name");
$appointments = mysqli_query($conn, "SELECT a.id, p.name AS patient_name, a.appointment_date
                                     FROM appointments a
                                     JOIN patients p ON a.patient_id = p.id
                                     ORDER BY a.appointment_date DESC");

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id     = (int)$_POST['patient_id'];
    $appt_id        = !empty($_POST['appointment_id']) ? (int)$_POST['appointment_id'] : null;
    $description    = trim($_POST['description'] ?? '');
    $amount         = (float)$_POST['amount'];
    $status         = $_POST['status'] ?? 'Unpaid';
    $bill_date      = $_POST['bill_date'] ?? date('Y-m-d');

    if ($patient_id <= 0)  $errors[] = 'Please select a patient.';
    if ($amount    <= 0)   $errors[] = 'Amount must be greater than 0.';
    if ($bill_date === '') $errors[] = 'Bill date is required.';

    if (empty($errors)) {
        $desc_e  = mysqli_real_escape_string($conn, $description);
        $stat_e  = mysqli_real_escape_string($conn, $status);
        $date_e  = mysqli_real_escape_string($conn, $bill_date);
        $appt_s  = $appt_id ? $appt_id : 'NULL';

        if ($edit) {
            mysqli_query($conn,
                "UPDATE billing SET patient_id=$patient_id, appointment_id=$appt_s,
                 description='$desc_e', amount=$amount, status='$stat_e', bill_date='$date_e'
                 WHERE id=$id");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Bill updated.'];
        } else {
            mysqli_query($conn,
                "INSERT INTO billing (patient_id, appointment_id, description, amount, status, bill_date)
                 VALUES ($patient_id, $appt_s, '$desc_e', $amount, '$stat_e', '$date_e')");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Bill created.'];
        }
        header("Location: billing.php");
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
        <h3><i class="fa-solid fa-file-invoice"></i> <?php echo $page_title; ?></h3>
        <a href="billing.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>Patient *</label>
                    <select name="patient_id" class="form-control" required>
                        <option value="">-- Select Patient --</option>
                        <?php mysqli_data_seek($patients, 0);
                              while($p = mysqli_fetch_assoc($patients)): ?>
                        <option value="<?php echo $p['id']; ?>"
                            <?php echo $defaults['patient_id']==$p['id']?'selected':''; ?>>
                            <?php echo htmlspecialchars($p['name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Linked Appointment <small style="color:#94a3b8;">(optional)</small></label>
                    <select name="appointment_id" class="form-control">
                        <option value="">-- None --</option>
                        <?php mysqli_data_seek($appointments, 0);
                              while($a = mysqli_fetch_assoc($appointments)): ?>
                        <option value="<?php echo $a['id']; ?>"
                            <?php echo $defaults['appointment_id']==$a['id']?'selected':''; ?>>
                            <?php echo htmlspecialchars($a['patient_name']); ?> —
                            <?php echo date('M d, Y', strtotime($a['appointment_date'])); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Description / Services</label>
                <textarea name="description" class="form-control"
                          placeholder="e.g. Consultation + Lab Tests"><?php echo htmlspecialchars($defaults['description']); ?></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Amount (₱) *</label>
                    <input type="number" name="amount" class="form-control" step="0.01" min="0.01"
                           placeholder="0.00"
                           value="<?php echo htmlspecialchars($defaults['amount']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Bill Date *</label>
                    <input type="date" name="bill_date" class="form-control"
                           value="<?php echo htmlspecialchars($defaults['bill_date']); ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label>Payment Status</label>
                <select name="status" class="form-control">
                    <option value="Unpaid" <?php echo $defaults['status']==='Unpaid'?'selected':''; ?>>Unpaid</option>
                    <option value="Paid"   <?php echo $defaults['status']==='Paid'?'selected':''; ?>>Paid</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <?php echo $edit ? 'Update Bill' : 'Create Bill'; ?>
                </button>
                <a href="billing.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
