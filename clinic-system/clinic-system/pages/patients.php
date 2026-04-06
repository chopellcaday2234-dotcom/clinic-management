<?php
// ============================================================
// pages/patients.php - Patient List
// ============================================================
session_start();
define('BASE_URL', '../');
require_once '../config/connection.php';
require_once '../includes/auth.php';
requireLogin();

$page_title  = 'Patients';
$active_page = 'patients';

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM patients WHERE id = $id");
    $_SESSION['flash'] = ['type'=>'success','msg'=>'Patient deleted successfully.'];
    header("Location: patients.php");
    exit();
}

// Search
$search = trim($_GET['search'] ?? '');
$where  = '';
if ($search !== '') {
    $s = mysqli_real_escape_string($conn, $search);
    $where = "WHERE name LIKE '%$s%' OR contact LIKE '%$s%'";
}

$patients = mysqli_query($conn, "SELECT * FROM patients $where ORDER BY created_at DESC");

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
        <h3><i class="fa-solid fa-users"></i> Patient List</h3>
        <a href="patients_form.php" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Add Patient
        </a>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar">
            <input type="text" name="search" class="form-control"
                   placeholder="Search by name or contact..."
                   value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
            <?php if($search): ?>
            <a href="patients.php" class="btn btn-outline btn-sm">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Age</th>
                    <th>Gender</th>
                    <th>Contact</th>
                    <th>Address</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if(mysqli_num_rows($patients) > 0):
                $i = 1;
                while($row = mysqli_fetch_assoc($patients)): ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                <td><?php echo $row['age']; ?></td>
                <td><?php echo $row['gender']; ?></td>
                <td><?php echo htmlspecialchars($row['contact']); ?></td>
                <td><?php echo htmlspecialchars($row['address']); ?></td>
                <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                <td>
                    <div class="actions-group">
                        <a href="patients_form.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">
                            <i class="fa-solid fa-pen"></i>
                        </a>
                        <?php if(in_array(currentRole(),['admin','staff'])): ?>
                        <a href="patients.php?delete=<?php echo $row['id']; ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Delete this patient? All related records will be removed.')">
                            <i class="fa-solid fa-trash"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="8">
                <div class="empty-state">
                    <i class="fa-solid fa-user-slash"></i>
                    <p>No patients found. <?php if($search) echo "Try a different search term."; ?></p>
                </div>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
