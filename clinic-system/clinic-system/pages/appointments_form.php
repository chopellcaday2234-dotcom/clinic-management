<?php
// ============================================================
// pages/appointments_form.php - Add / Edit Appointment
// ============================================================
session_start();
define('BASE_URL', '../');
require_once '../config/connection.php';
require_once '../includes/auth.php';
requireLogin();
requireRole(['admin','staff']);

$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit = ($id > 0);

$page_title  = $edit ? 'Edit Appointment' : 'New Appointment';
$active_page = 'appointments';

$defaults = [
    'patient_id'=>'','doctor_id'=>'','appointment_date'=>date('Y-m-d'),
    'appointment_time'=>'09:00','reason'=>'','status'=>'Pending','notes'=>''
];

if ($edit) {
    $r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM appointments WHERE id = $id"));
    if (!$r) { header("Location: appointments.php"); exit(); }
    $defaults = $r;
}

// Fetch patients and doctors for dropdowns
$patients = mysqli_query($conn, "SELECT id, name FROM patients ORDER BY name");
$doctors  = mysqli_query($conn, "SELECT id, full_name FROM users WHERE role='doctor' ORDER BY full_name");

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id       = (int)$_POST['patient_id'];
    $doctor_id        = (int)$_POST['doctor_id'];
    $appointment_date = $_POST['appointment_date'] ?? '';
    $appointment_time = $_POST['appointment_time'] ?? '';
    $reason           = trim($_POST['reason'] ?? '');
    $status           = $_POST['status'] ?? 'Pending';
    $notes            = trim($_POST['notes'] ?? '');

    if ($patient_id <= 0)       $errors[] = 'Please select a patient.';
    if ($doctor_id  <= 0)       $errors[] = 'Please select a doctor.';
    if ($appointment_date === '') $errors[] = 'Date is required.';
    if ($appointment_time === '') $errors[] = 'Time is required.';

    if (empty($errors)) {
        $reason_e = mysqli_real_escape_string($conn, $reason);
        $notes_e  = mysqli_real_escape_string($conn, $notes);
        $status_e = mysqli_real_escape_string($conn, $status);
        $date_e   = mysqli_real_escape_string($conn, $appointment_date);
        $time_e   = mysqli_real_escape_string($conn, $appointment_time);

        if ($edit) {
            mysqli_query($conn,
                "UPDATE appointments SET patient_id=$patient_id, doctor_id=$doctor_id,
                 appointment_date='$date_e', appointment_time='$time_e',
                 reason='$reason_e', status='$status_e', notes='$notes_e'
                 WHERE id=$id");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Appointment updated.'];
        } else {
            mysqli_query($conn,
                "INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, status, notes)
                 VALUES ($patient_id, $doctor_id, '$date_e', '$time_e', '$reason_e', '$status_e', '$notes_e')");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Appointment created.'];
        }
        header("Location: appointments.php");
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

<div class="card" style="max-width:680px;">
    <div class="card-header">
        <h3><i class="fa-solid fa-calendar-plus"></i> <?php echo $page_title; ?></h3>
        <a href="appointments.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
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
                    <label>Doctor *</label>
                    <select name="doctor_id" class="form-control" required>
                        <option value="">-- Select Doctor --</option>
                        <?php mysqli_data_seek($doctors, 0);
                              while($d = mysqli_fetch_assoc($doctors)): ?>
                        <option value="<?php echo $d['id']; ?>"
                            <?php echo $defaults['doctor_id']==$d['id']?'selected':''; ?>>
                            <?php echo htmlspecialchars($d['full_name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Date *</label>
                    <input type="date" name="appointment_date" class="form-control"
                           value="<?php echo htmlspecialchars($defaults['appointment_date']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Time *</label>
                    <input type="time" name="appointment_time" class="form-control"
                           value="<?php echo htmlspecialchars($defaults['appointment_time']); ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Reason / Chief Complaint</label>
                    <input type="text" name="reason" class="form-control"
                           placeholder="e.g. Fever, Check-up"
                           value="<?php echo htmlspecialchars($defaults['reason']); ?>">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <?php foreach(['Pending','Completed','Cancelled'] as $s): ?>
                        <option value="<?php echo $s; ?>" <?php echo $defaults['status']==$s?'selected':''; ?>>
                            <?php echo $s; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" class="form-control"
                          placeholder="Optional doctor/staff notes..."><?php echo htmlspecialchars($defaults['notes']); ?></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <?php echo $edit ? 'Update Appointment' : 'Save Appointment'; ?>
                </button>
                <a href="appointments.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
