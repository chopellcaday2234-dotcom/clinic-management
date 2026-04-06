<?php
// ============================================================
// pages/patients_form.php - Add / Edit Patient
// ============================================================
session_start();
define('BASE_URL', '../');
require_once '../config/connection.php';
require_once '../includes/auth.php';
requireLogin();

$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit = ($id > 0);

$page_title  = $edit ? 'Edit Patient' : 'Add Patient';
$active_page = 'patients';

// Load existing data for edit
$data = ['name'=>'','age'=>'','gender'=>'Male','contact'=>'','address'=>''];
if ($edit) {
    $r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM patients WHERE id = $id"));
    if (!$r) { header("Location: patients.php"); exit(); }
    $data = $r;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name']    ?? '');
    $age     = (int)($_POST['age']   ?? 0);
    $gender  = $_POST['gender']       ?? 'Male';
    $contact = trim($_POST['contact'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($name === '') $errors[] = 'Name is required.';
    if ($age  <= 0)  $errors[] = 'Valid age is required.';

    if (empty($errors)) {
        $name_e    = mysqli_real_escape_string($conn, $name);
        $contact_e = mysqli_real_escape_string($conn, $contact);
        $address_e = mysqli_real_escape_string($conn, $address);
        $gender_e  = mysqli_real_escape_string($conn, $gender);

        if ($edit) {
            mysqli_query($conn,
                "UPDATE patients SET name='$name_e', age=$age, gender='$gender_e',
                 contact='$contact_e', address='$address_e' WHERE id=$id");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Patient updated successfully.'];
        } else {
            mysqli_query($conn,
                "INSERT INTO patients (name, age, gender, contact, address)
                 VALUES ('$name_e', $age, '$gender_e', '$contact_e', '$address_e')");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Patient added successfully.'];
        }
        header("Location: patients.php");
        exit();
    }

    // Keep form values
    $data = array_merge($data, $_POST);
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
        <h3><i class="fa-solid fa-<?php echo $edit?'pen':'user-plus'; ?>"></i> <?php echo $page_title; ?></h3>
        <a href="patients.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" class="form-control"
                           placeholder="e.g. Juan dela Cruz"
                           value="<?php echo htmlspecialchars($data['name']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Age *</label>
                    <input type="number" name="age" class="form-control" min="0" max="150"
                           value="<?php echo htmlspecialchars($data['age']); ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Gender *</label>
                    <select name="gender" class="form-control">
                        <?php foreach(['Male','Female','Other'] as $g): ?>
                        <option value="<?php echo $g; ?>" <?php echo $data['gender']==$g?'selected':''; ?>>
                            <?php echo $g; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Contact Number</label>
                    <input type="text" name="contact" class="form-control"
                           placeholder="e.g. 09xxxxxxxxx"
                           value="<?php echo htmlspecialchars($data['contact']); ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Address</label>
                <textarea name="address" class="form-control"
                          placeholder="Street, Barangay, City"><?php echo htmlspecialchars($data['address']); ?></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <?php echo $edit ? 'Update Patient' : 'Save Patient'; ?>
                </button>
                <a href="patients.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
