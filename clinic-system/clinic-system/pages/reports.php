<?php
// ============================================================
// pages/reports.php - Reports & Analytics
// ============================================================
session_start();
define('BASE_URL', '../');
require_once '../config/connection.php';
require_once '../includes/auth.php';
requireLogin();
requireRole('admin');

$page_title  = 'Reports';
$active_page = 'reports';

// Date range filter
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to   = $_GET['date_to']   ?? date('Y-m-d');
$df_e = mysqli_real_escape_string($conn, $date_from);
$dt_e = mysqli_real_escape_string($conn, $date_to);

// ---- Summary Stats ----
$total_patients      = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM patients"))[0];
$new_patients        = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM patients WHERE DATE(created_at) BETWEEN '$df_e' AND '$dt_e'"))[0];
$total_appointments  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM appointments WHERE appointment_date BETWEEN '$df_e' AND '$dt_e'"))[0];
$completed_appts     = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM appointments WHERE status='Completed' AND appointment_date BETWEEN '$df_e' AND '$dt_e'"))[0];
$cancelled_appts     = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM appointments WHERE status='Cancelled' AND appointment_date BETWEEN '$df_e' AND '$dt_e'"))[0];
$total_revenue       = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) FROM billing WHERE status='Paid' AND bill_date BETWEEN '$df_e' AND '$dt_e'"))[0];
$total_unpaid        = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) FROM billing WHERE status='Unpaid' AND bill_date BETWEEN '$df_e' AND '$dt_e'"))[0];
$total_bills         = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM billing WHERE bill_date BETWEEN '$df_e' AND '$dt_e'"))[0];
$low_stock           = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM inventory WHERE quantity <= 5"))[0];

// Appointments by doctor
$by_doctor = mysqli_query($conn,
    "SELECT u.full_name, COUNT(a.id) AS total,
            SUM(a.status='Completed') AS completed,
            SUM(a.status='Cancelled') AS cancelled
     FROM appointments a
     JOIN users u ON a.doctor_id = u.id
     WHERE a.appointment_date BETWEEN '$df_e' AND '$dt_e'
     GROUP BY u.id, u.full_name
     ORDER BY total DESC");

// Top 5 patients by visits
$top_patients = mysqli_query($conn,
    "SELECT p.name, COUNT(a.id) AS visits
     FROM appointments a
     JOIN patients p ON a.patient_id = p.id
     WHERE a.appointment_date BETWEEN '$df_e' AND '$dt_e'
     GROUP BY p.id, p.name
     ORDER BY visits DESC LIMIT 5");

// Monthly revenue (last 6 months)
$monthly = mysqli_query($conn,
    "SELECT DATE_FORMAT(bill_date,'%b %Y') AS month,
            SUM(CASE WHEN status='Paid' THEN amount ELSE 0 END) AS revenue,
            COUNT(*) AS bills
     FROM billing
     WHERE bill_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY DATE_FORMAT(bill_date,'%Y-%m')
     ORDER BY DATE_FORMAT(bill_date,'%Y-%m')");

include '../includes/header.php';
?>

<!-- Date Filter -->
<div class="card mb-6">
    <div class="card-body">
        <form method="GET" class="d-flex align-center gap-2" style="flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:8px;">
                <label style="font-size:13px;font-weight:600;">From:</label>
                <input type="date" name="date_from" class="form-control" style="max-width:160px;"
                       value="<?php echo $date_from; ?>">
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
                <label style="font-size:13px;font-weight:600;">To:</label>
                <input type="date" name="date_to" class="form-control" style="max-width:160px;"
                       value="<?php echo $date_to; ?>">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Apply Filter</button>
            <a href="reports.php" class="btn btn-outline btn-sm">Reset</a>
        </form>
    </div>
</div>

<!-- Summary Stats -->
<div class="stats-grid mb-6">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-users"></i></div>
        <div><div class="stat-value"><?php echo $total_patients; ?></div><div class="stat-label">Total Patients (All-time)</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon teal"><i class="fa-solid fa-user-plus"></i></div>
        <div><div class="stat-value"><?php echo $new_patients; ?></div><div class="stat-label">New Patients (Period)</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fa-solid fa-calendar-check"></i></div>
        <div><div class="stat-value"><?php echo $total_appointments; ?></div><div class="stat-label">Appointments (Period)</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-check-circle"></i></div>
        <div><div class="stat-value"><?php echo $completed_appts; ?></div><div class="stat-label">Completed</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="fa-solid fa-xmark-circle"></i></div>
        <div><div class="stat-value"><?php echo $cancelled_appts; ?></div><div class="stat-label">Cancelled</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-peso-sign"></i></div>
        <div><div class="stat-value">₱<?php echo number_format($total_revenue,0); ?></div><div class="stat-label">Revenue (Period)</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="fa-solid fa-clock"></i></div>
        <div><div class="stat-value">₱<?php echo number_format($total_unpaid,0); ?></div><div class="stat-label">Outstanding</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fa-solid fa-pills"></i></div>
        <div><div class="stat-value"><?php echo $low_stock; ?></div><div class="stat-label">Low Stock Items</div></div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
    <!-- By Doctor -->
    <div class="card">
        <div class="card-header"><h3><i class="fa-solid fa-user-doctor"></i> Appointments by Doctor</h3></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Doctor</th><th>Total</th><th>Done</th><th>Cancelled</th></tr></thead>
                <tbody>
                <?php if(mysqli_num_rows($by_doctor) > 0):
                    while($row = mysqli_fetch_assoc($by_doctor)): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td><strong><?php echo $row['total']; ?></strong></td>
                    <td><span class="badge badge-completed"><?php echo $row['completed']; ?></span></td>
                    <td><span class="badge badge-cancelled"><?php echo $row['cancelled']; ?></span></td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="4"><div class="empty-state" style="padding:20px;"><i class="fa-solid fa-inbox"></i><p>No data.</p></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Top Patients -->
    <div class="card">
        <div class="card-header"><h3><i class="fa-solid fa-star"></i> Top 5 Patients by Visits</h3></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Rank</th><th>Patient</th><th>Visits</th></tr></thead>
                <tbody>
                <?php if(mysqli_num_rows($top_patients) > 0):
                    $rank = 1;
                    while($row = mysqli_fetch_assoc($top_patients)): ?>
                <tr>
                    <td><?php echo $rank++; ?></td>
                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                    <td><span class="badge badge-primary"><?php echo $row['visits']; ?></span></td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="3"><div class="empty-state" style="padding:20px;"><i class="fa-solid fa-inbox"></i><p>No data.</p></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Monthly Revenue -->
<div class="card mt-4">
    <div class="card-header"><h3><i class="fa-solid fa-chart-line"></i> Monthly Revenue (Last 6 Months)</h3></div>
    <div class="table-responsive">
        <table>
            <thead><tr><th>Month</th><th>Bills</th><th>Revenue Collected (₱)</th></tr></thead>
            <tbody>
            <?php if(mysqli_num_rows($monthly) > 0):
                while($row = mysqli_fetch_assoc($monthly)): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['month']); ?></td>
                <td><?php echo $row['bills']; ?></td>
                <td><strong>₱<?php echo number_format($row['revenue'], 2); ?></strong></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="3"><div class="empty-state" style="padding:20px;"><i class="fa-solid fa-inbox"></i><p>No billing data.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
