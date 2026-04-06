<?php
// ============================================================
// pages/users.php - User Management (Admin Only)
// ============================================================
session_start();
define('BASE_URL', '../');
require_once '../config/connection.php';
require_once '../includes/auth.php';
requireLogin();
requireRole('admin');

$page_title  = 'User Management';
$active_page = 'users';

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id === (int)$_SESSION['user_id']) {
        $_SESSION['flash'] = ['type'=>'danger','msg'=>'You cannot delete your own account.'];
    } else {
        mysqli_query($conn, "DELETE FROM users WHERE id=$id");
        $_SESSION['flash'] = ['type'=>'success','msg'=>'User deleted.'];
    }
    header("Location: users.php");
    exit();
}

// Add / Edit user
$edit_user = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$edit_id"));
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u_id      = (int)($_POST['user_id'] ?? 0);
    $username  = trim($_POST['username']  ?? '');
    $password  = trim($_POST['password']  ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $role      = $_POST['role'] ?? 'staff';
    $is_edit   = ($u_id > 0);

    if ($username  === '') $errors[] = 'Username is required.';
    if ($full_name === '') $errors[] = 'Full name is required.';
    if (!$is_edit && $password === '') $errors[] = 'Password is required for new users.';

    if (empty($errors)) {
        $u_e  = mysqli_real_escape_string($conn, $username);
        $fn_e = mysqli_real_escape_string($conn, $full_name);
        $r_e  = mysqli_real_escape_string($conn, $role);

        if ($is_edit) {
            $pw_clause = $password !== '' ? ", password='".mysqli_real_escape_string($conn,$password)."'" : '';
            $q = mysqli_query($conn, "UPDATE users SET username='$u_e', full_name='$fn_e', role='$r_e'$pw_clause WHERE id=$u_id");
            if ($q) {
                $_SESSION['flash'] = ['type'=>'success','msg'=>'User updated.'];
            } else {
                $errors[] = 'Username already exists or database error.';
            }
        } else {
            $pw_e = mysqli_real_escape_string($conn, $password);
            $q = mysqli_query($conn, "INSERT INTO users (username, password, full_name, role) VALUES ('$u_e','$pw_e','$fn_e','$r_e')");
            if ($q) {
                $_SESSION['flash'] = ['type'=>'success','msg'=>'User created.'];
            } else {
                $errors[] = 'Username already exists.';
            }
        }
        if (empty($errors)) {
            header("Location: users.php");
            exit();
        }
    }
}

$users = mysqli_query($conn, "SELECT * FROM users ORDER BY role, full_name");

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

include '../includes/header.php';
?>

<?php if($flash): ?>
<div class="alert alert-<?php echo $flash['type']; ?>">
    <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($flash['msg']); ?>
</div>
<?php endif; ?>

<?php if(!empty($errors)): ?>
<div class="alert alert-danger">
    <i class="fa-solid fa-circle-exclamation"></i>
    <?php echo implode(' ', array_map('htmlspecialchars', $errors)); ?>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start;">

    <!-- User List -->
    <div class="card">
        <div class="card-header"><h3><i class="fa-solid fa-users-gear"></i> System Users</h3></div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>#</th><th>Name</th><th>Username</th><th>Role</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php $i=1; while($u = mysqli_fetch_assoc($users)): ?>
                <tr <?php echo $u['id']==$_SESSION['user_id']?'style="background:#eff6ff;"':''; ?>>
                    <td><?php echo $i++; ?></td>
                    <td><strong><?php echo htmlspecialchars($u['full_name']); ?></strong>
                        <?php if($u['id']==$_SESSION['user_id']): ?> <span class="badge badge-primary">You</span><?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                    <td>
                        <?php
                        $badge = ['admin'=>'badge-cancelled','doctor'=>'badge-info','staff'=>'badge-pending'];
                        echo '<span class="badge '.($badge[$u['role']]??'').'">'.$u['role'].'</span>';
                        ?>
                    </td>
                    <td>
                        <div class="actions-group">
                            <a href="users.php?edit=<?php echo $u['id']; ?>" class="btn btn-warning btn-sm">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                            <?php if($u['id'] !== (int)$_SESSION['user_id']): ?>
                            <a href="users.php?delete=<?php echo $u['id']; ?>"
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('Delete this user?')">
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

    <!-- Add / Edit Form -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fa-solid fa-user-<?php echo $edit_user?'pen':'plus'; ?>"></i>
                <?php echo $edit_user ? 'Edit User' : 'Add User'; ?>
            </h3>
            <?php if($edit_user): ?>
            <a href="users.php" class="btn btn-outline btn-sm">Cancel</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="user_id" value="<?php echo $edit_user['id'] ?? 0; ?>">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" class="form-control"
                           value="<?php echo htmlspecialchars($edit_user['full_name'] ?? ($_POST['full_name']??'')); ?>" required>
                </div>
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" class="form-control"
                           value="<?php echo htmlspecialchars($edit_user['username'] ?? ($_POST['username']??'')); ?>" required>
                </div>
                <div class="form-group">
                    <label>Password <?php if($edit_user): ?><small style="color:#94a3b8;">(leave blank to keep)</small><?php endif; ?></label>
                    <input type="text" name="password" class="form-control"
                           placeholder="<?php echo $edit_user?'Leave blank to keep current':'Enter password'; ?>"
                           <?php echo !$edit_user?'required':''; ?>>
                </div>
                <div class="form-group">
                    <label>Role *</label>
                    <select name="role" class="form-control">
                        <?php foreach(['admin','doctor','staff'] as $r): ?>
                        <option value="<?php echo $r; ?>"
                            <?php echo ($edit_user['role']??($_POST['role']??''))===$r?'selected':''; ?>>
                            <?php echo ucfirst($r); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <?php echo $edit_user ? 'Update User' : 'Add User'; ?>
                </button>
            </form>
        </div>
    </div>

</div>

<?php include '../includes/footer.php'; ?>
