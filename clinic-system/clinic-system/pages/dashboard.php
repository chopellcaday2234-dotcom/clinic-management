<?php
// ============================================================
// pages/dashboard.php
// ============================================================
session_start();
define('BASE_URL', '../');
require_once '../config/connection.php';
require_once '../includes/auth.php';
requireLogin();

$page_title  = 'Dashboard';
$active_page = 'dashboard';
$role = currentRole();

// --- Stats ---
$total_patients     = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM patients"))[0];
$total_appointments = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM appointments"))[0];
$total_revenue      = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) FROM billing WHERE status='Paid'"))[0];
$pending_appts      = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM appointments WHERE status='Pending'"))[0];
$low_stock_count    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM inventory WHERE quantity <= 5"))[0];
$unpaid_bills       = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM billing WHERE status='Unpaid'"))[0];

// Recent appointments
$recent_appts = mysqli_query($conn,
    "SELECT a.*, p.name AS patient_name, u.full_name AS doctor_name
     FROM appointments a
     JOIN patients p ON a.patient_id = p.id
     JOIN users u    ON a.doctor_id  = u.id
     ORDER BY a.created_at DESC LIMIT 5");

include '../includes/header.php';
?>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-users"></i></div>
        <div><div class="stat-value"><?php echo $total_patients; ?></div><div class="stat-label">Total Patients</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fa-solid fa-calendar-check"></i></div>
        <div><div class="stat-value"><?php echo $total_appointments; ?></div><div class="stat-label">Total Appointments</div></div>
    </div>
    <?php if(in_array($role,['admin','staff'])): ?>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-peso-sign"></i></div>
        <div><div class="stat-value">₱<?php echo number_format($total_revenue, 2); ?></div><div class="stat-label">Total Revenue</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="fa-solid fa-file-invoice-dollar"></i></div>
        <div><div class="stat-value"><?php echo $unpaid_bills; ?></div><div class="stat-label">Unpaid Bills</div></div>
    </div>
    <?php endif; ?>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fa-solid fa-clock"></i></div>
        <div><div class="stat-value"><?php echo $pending_appts; ?></div><div class="stat-label">Pending Appointments</div></div>
    </div>
    <?php if(in_array($role,['admin','staff'])): ?>
    <div class="stat-card">
        <div class="stat-icon teal"><i class="fa-solid fa-pills"></i></div>
        <div><div class="stat-value"><?php echo $low_stock_count; ?></div><div class="stat-label">Low Stock Items</div></div>
    </div>
    <?php endif; ?>
</div>

<!-- Recent Appointments -->
<div class="card">
    <div class="card-header">
        <h3><i class="fa-solid fa-calendar-check"></i> Recent Appointments</h3>
        <a href="appointments.php" class="btn btn-primary btn-sm">View All</a>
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
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if(mysqli_num_rows($recent_appts) > 0):
                $i = 1;
                while($row = mysqli_fetch_assoc($recent_appts)): ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo htmlspecialchars($row['patient_name']); ?></td>
                <td><?php echo htmlspecialchars($row['doctor_name']); ?></td>
                <td><?php echo date('M d, Y', strtotime($row['appointment_date'])); ?></td>
                <td><?php echo date('h:i A', strtotime($row['appointment_time'])); ?></td>
                <td><span class="badge badge-<?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="6"><div class="empty-state"><i class="fa-solid fa-calendar-xmark"></i><p>No appointments yet.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
