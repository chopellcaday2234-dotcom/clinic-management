<?php
// ============================================================
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
define('BASE_URL', '../');

// Common requires (assume standard)
require_once '../config/connection.php';
require_once '../includes/auth.php';

// ============================================================
// Delete user
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id === (int)$_SESSION['user_id']) {
        $_SESSION['flash'] = ['type'=>'danger','msg'=>'You cannot delete your own account.'];
    } else {
        mysqli_query($conn, "DELETE FROM users WHERE id = $id");
        $_SESSION['flash'] = ['type'=>'success','msg'=>'User deleted.'];
    }
    header("Location: users.php");
    exit();
}

// Add / Edit user
$edit_user_id = (int)($_POST['user_id'] ?? $_GET['edit'] ?? 0);
$edit_user = null;
if ($edit_user_id > 0) {
    $edit_user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$edit_user_id"));
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u_id      = (int)$_POST['user_id'];
    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username']  ?? '');
    $password  = trim($_POST['password'] ?? '');
    $role      = $_POST['role'] ?? 'staff';
    
    $is_edit   = ($u_id > 0);
    
    if ($full_name === '') $errors[] = 'Full name is required.';
    if ($username === '') $errors[] = 'Username is required.';
    if (!$is_edit && $password === '') $errors[] = 'Password is required for new users.';
    
    // Username unique check for new
    if (!$is_edit && mysqli_num_rows(mysqli_query($conn, "SELECT id FROM users WHERE username='$username'")) > 0) {
        $errors[] = 'Username already taken.';
    }
    
    if (empty($errors)) {
        $hashed_pw = $is_edit ? ($password !== '' ? password_hash($password, PASSWORD_DEFAULT) : $edit_user['password']) : password_hash($password, PASSWORD_DEFAULT);
        if ($is_edit) {
            $pw_clause = $password !== '' ? ", password='$hashed_pw'" : '';
            mysqli_query($conn, "UPDATE users SET full_name='$full_name', username='$username', role='$role'$pw_clause WHERE id = $u_id");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'User updated.'];
        } else {
            mysqli_query($conn, "INSERT INTO users (full_name, username, password, role) VALUES ('$full_name', '$username', '$hashed_pw', '$role')");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'User added.'];
        }
        header("Location: users.php");
        exit();
    }
}

// Fetch users for table
$users = mysqli_query($conn, "SELECT * FROM users ORDER BY id");
$current_role = $_SESSION['role'] ?? 'staff'; // assume

$page_title = 'Users';
$active_page = 'users';
?>
<!DOCTYPE html>
<html>
<head>
<title><?php echo $page_title; ?></title>
<link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="container">
<?php include '../includes/header.php'; ?>

<div class="card">
    <div class="card-header">
        <h3><i class="fa-solid fa-user-<?php echo $edit_user ? 'pen' : 'plus'; ?>"></i> <?php echo $edit_user ? 'Edit User' : 'Add User'; ?></h3>
        <?php if ($edit_user): ?>
        <a href="users.php" class="btn btn-outline btn-sm">Cancel</a>
        <?php endif; ?>
    </div>
    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach($errors as $err): ?><div><?php echo $err; ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <form method="POST">
        <input type="hidden" name="user_id" value="<?php echo $edit_user_id; ?>">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($edit_user['full_name'] ?? ($_POST['full_name']??'')); ?>" required>
        </div>
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($edit_user['username'] ?? ($_POST['username']??'')); ?>" required>
        </div>
        <div class="form-group">
            <label>Password <?php if($edit_user): ?><small>(leave blank to keep)</small><?php endif; ?></label>
            <input type="password" name="password" class="form-control" placeholder="<?php echo $edit_user ? 'Leave blank to keep current' : 'Enter password'; ?>" <?php echo !$edit_user ? 'required' : ''; ?>>
        </div>
        <div class="form-group">
            <label>Role</label>
            <select name="role" class="form-control">
                <?php $roles = ['admin', 'staff', 'doctor'];
                foreach($roles as $r): ?>
                <option value="<?php echo $r; ?>" <?php echo ($edit_user['role'] ?? ($_POST['role'] ?? '')) === $r ? 'selected' : ''; ?>>
                    <?php echo ucfirst($r); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-floppy-disk"></i> <?php echo $edit_user ? 'Update User' : 'Add User'; ?>
        </button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fa-solid fa-users"></i> All Users</h3>
    </div>
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Role</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php $i=1; while($u = mysqli_fetch_assoc($users)): ?>
            <tr <?php echo $u['id']==$_SESSION['user_id'] ? 'style="background:#eff6ff;"' : ''; ?>>
                <td><?php echo $i++; ?></td>
                <td><strong><?php echo htmlspecialchars($u['full_name']); ?></strong> <span class="badge badge-<?php echo $u['role']=='admin' ? 'danger' : ($u['role']=='doctor' ? 'warning' : 'info'); ?>"><?php echo ucfirst($u['role']); ?></span>
                    <?php if($u['id']==$_SESSION['user_id']): ?> <span class="badge badge-primary">You</span><?php endif; ?>
                </td>
                <td><?php echo ucfirst($u['role']); ?></td>
                <td>
                    <div class="actions-group">
                        <a href="?edit=<?php echo $u['id']; ?>" class="btn btn-warning btn-sm">
                            <i class="fa-solid fa-pen"></i>
                        </a>
                        <?php if($u['id'] !== (int)$_SESSION['user_id'] && $current_role === 'admin'): ?>
                        <a href="?delete=<?php echo $u['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete?')">
                            <i class="fa-solid fa-trash"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>
