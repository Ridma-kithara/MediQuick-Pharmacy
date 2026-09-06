<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../includes/db.php";
require_once "../includes/functions.php";

if (!is_logged_in() || !has_role('admin')) {
    redirect("../login.php");
}

$notice = "";
$error = "";

// Create new staff/admin
if (isset($_POST['create_user'])) {
    $name = clean_input($_POST['full_name'] ?? "");
    $email = clean_input($_POST['email'] ?? "");
    $pass = $_POST['password'] ?? "";
    $role = clean_input($_POST['role'] ?? "staff");

    if ($name === "" || $email === "" || strlen($pass) < 6) {
        $error = "Please fill all fields (password min 6 chars).";
    } elseif (!in_array($role, ['staff', 'admin'])) {
        $error = "Invalid role.";
    } else {
        $safe_email = mysqli_real_escape_string($conn, $email);
        $check = mysqli_query($conn, "SELECT user_id FROM users WHERE email = '$safe_email'");
        if (mysqli_num_rows($check) > 0) {
            $error = "Email already exists.";
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $safe_name = mysqli_real_escape_string($conn, $name);
            mysqli_query($conn, "INSERT INTO users (full_name, email, password, role, is_verified)
                                 VALUES ('$safe_name', '$safe_email', '$hash', '$role', 1)");
            $notice = "User created successfully.";
        }
    }
}

// Change role
if (isset($_POST['change_role'])) {
    $uid = intval($_POST['user_id']);
    $role = clean_input($_POST['role']);
    if (in_array($role, ['customer', 'staff', 'admin']) && $uid != $_SESSION['user_id']) {
        mysqli_query($conn, "UPDATE users SET role = '$role' WHERE user_id = $uid");
        $notice = "Role updated.";
    }
}

// Delete user
if (isset($_POST['delete_user'])) {
    $uid = intval($_POST['user_id']);
    if ($uid != $_SESSION['user_id']) {
        mysqli_query($conn, "DELETE FROM users WHERE user_id = $uid");
        $notice = "User deleted.";
    } else {
        $error = "You cannot delete your own account.";
    }
}

// Stats
$stat_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users"))['c'];
$stat_products = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM products"))['c'];
$stat_orders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM orders"))['c'];
$stat_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM orders WHERE status='pending'"))['c'];

$page_title = "Admin Panel";
$base = "../";
require_once "../includes/header.php";
?>

<div class="container-fluid px-4">
    <h2 class="mb-4">Admin Dashboard</h2>

    <?php if ($notice) { ?><div class="alert alert-success"><?php echo htmlspecialchars($notice); ?></div><?php } ?>
    <?php if ($error) { ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php } ?>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card stat-card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">Users</h6>
                    <h3><?php echo $stat_users; ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">Products</h6>
                    <h3><?php echo $stat_products; ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">Orders</h6>
                    <h3><?php echo $stat_orders; ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">Pending Orders</h6>
                    <h3><?php echo $stat_pending; ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-5">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5>Create Staff / Admin</h5>
                    <form method="POST">
                        <div class="mb-2">
                            <input type="text" name="full_name" class="form-control" placeholder="Full Name" required>
                        </div>
                        <div class="mb-2">
                            <input type="email" name="email" class="form-control" placeholder="Email" required>
                        </div>
                        <div class="mb-2">
                            <input type="password" name="password" class="form-control" placeholder="Password" required minlength="6">
                        </div>
                        <div class="mb-2">
                            <select name="role" class="form-select">
                                <option value="staff">Staff</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <button type="submit" name="create_user" class="btn btn-primary">Create Account</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5>Manage Users</h5>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            $users = mysqli_query($conn, "SELECT * FROM users ORDER BY role, full_name");
                            while ($u = mysqli_fetch_assoc($users)) {
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td>
                                        <form method="POST" class="d-inline-flex gap-1">
                                            <input type="hidden" name="user_id" value="<?php echo $u['user_id']; ?>">
                                            <select name="role" class="form-select form-select-sm" style="width:110px;">
                                                <option value="customer" <?php echo $u['role']=='customer'?'selected':''; ?>>Customer</option>
                                                <option value="staff" <?php echo $u['role']=='staff'?'selected':''; ?>>Staff</option>
                                                <option value="admin" <?php echo $u['role']=='admin'?'selected':''; ?>>Admin</option>
                                            </select>
                                            <button type="submit" name="change_role" class="btn btn-sm btn-outline-primary">Set</button>
                                        </form>
                                    </td>
                                    <td>
                                        <?php if ($u['user_id'] != $_SESSION['user_id']) { ?>
                                        <form method="POST" onsubmit="return confirm('Delete this user?');">
                                            <input type="hidden" name="user_id" value="<?php echo $u['user_id']; ?>">
                                            <button type="submit" name="delete_user" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                        <?php } else { echo '-'; } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <p class="mt-4">
        <a href="../staff/dashboard.php" class="btn btn-outline-secondary">Go to Staff Panel (Inventory & Orders)</a>
    </p>
</div>

<?php require_once "../includes/footer.php"; ?>
