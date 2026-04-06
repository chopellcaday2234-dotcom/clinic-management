<?php
// ============================================================
// pages/appointments.php - Appointment List
// ============================================================
session_start();
define('BASE_URL', '../');
require_once '../config/connection.php';
require_once '../includes/auth.php';
requireLogin();

$page_title  = 'Appointments';
$active_page = 'appointments';

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM appointments WHERE id = $id");
    $_SESSION['flash'] = ['type'=>'success','msg'=>'Appointment deleted.'];
    header("Location: appointments.php");
    exit();
}

// Handle quick status update
if (isset($_GET['status']) && isset($_GET['id'])) {
    $id     = (int)$_GET['id'];
    $status = mysqli_real_escape_string($conn, $_GET['status']);
    if (in_array($status, ['Pending','Completed','Cancelled'])) {
        mysqli_query($conn, "UPDATE appointments SET status='$status' WHERE id=$id");
        $_SESSION['flash'] = ['type'=>'success','msg'=>"Appointment marked as $status."];
    }
    header("Location: appointments.php");
    exit();
}

// Filter
$filter_status = $_GET['filter'] ?? '';
$where = "WHERE 1";
if ($filter_status !== '') {
    $fs = mysqli_real_escape_string($conn, $filter_status);
    $where .= " AND a.status = '$fs'";
}
// Doctors only see their own appointments
if (currentRole() === 'doctor') {
    $uid = (int)$_SESSION['user_id'];
    $where .= " AND a.doctor_id = $uid";
}

$appointments = mysqli_query($conn,
    "SELECT a.*, p.name AS patient_name, u.full_name AS doctor_name
     FROM appointments a
     JOIN patients p ON a.patient_id = p.id
     JOIN users u    ON a.doctor_id  = u.id
     $where
     ORDER BY a.appointment_date DESC, a.appointment_time DESC");

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

include '../includes/header.php';
?>

<?php if($flash): ?>
<div class="alert alert-<?php echo $flash['type']; ?>">
    <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($flash['msg']); ?>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3><i class="fa-solid fa-calendar-check"></i> Appointments</h3>
        <?php if(in_array(currentRole(),['admin','staff'])): ?>
        <a href="appointments_form.php" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> New Appointment
        </a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar">
            <label style="font-size:13px;font-weight:600;margin-right:4px;">Filter:</label>
            <select name="filter" class="form-control" style="max-width:180px;" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <?php foreach(['Pending','Completed','Cancelled'] as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo $filter_status==$s?'selected':''; ?>>
                    <?php echo $s; ?>
                </option>
                <?php endforeach; ?>
            </select>
            <?php if($filter_status): ?>
            <a href="appointments.php" class="btn btn-outline btn-sm">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if(mysqli_num_rows($appointments) > 0):
                $i = 1;
                while($row = mysqli_fetch_assoc($appointments)): ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><strong><?php echo htmlspecialchars($row['patient_name']); ?></strong></td>
                <td><?php echo htmlspecialchars($row['doctor_name']); ?></td>
                <td><?php echo date('M d, Y', strtotime($row['appointment_date'])); ?></td>
                <td><?php echo date('h:i A', strtotime($row['appointment_time'])); ?></td>
                <td><?php echo htmlspecialchars($row['reason'] ?: '—'); ?></td>
                <td><span class="badge badge-<?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span></td>
                <td>
                    <div class="actions-group">
                        <?php if(in_array(currentRole(),['admin','staff'])): ?>
                        <a href="appointments_form.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm" title="Edit">
                            <i class="fa-solid fa-pen"></i>
                        </a>
                        <?php endif; ?>
                        <?php if($row['status']==='Pending'): ?>
                        <a href="appointments.php?id=<?php echo $row['id']; ?>&status=Completed"
                           class="btn btn-success btn-sm" title="Mark Completed"
                           onclick="return confirm('Mark as Completed?')">
                            <i class="fa-solid fa-check"></i>
                        </a>
                        <a href="appointments.php?id=<?php echo $row['id']; ?>&status=Cancelled"
                           class="btn btn-danger btn-sm" title="Cancel"
                           onclick="return confirm('Cancel this appointment?')">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                        <?php endif; ?>
                        <?php if(currentRole()==='admin'): ?>
                        <a href="appointments.php?delete=<?php echo $row['id']; ?>"
                           class="btn btn-danger btn-sm" title="Delete"
                           onclick="return confirm('Delete this appointment?')">
                            <i class="fa-solid fa-trash"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="8">
                <div class="empty-state">
                    <i class="fa-solid fa-calendar-xmark"></i>
                    <p>No appointments found.</p>
                </div>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
