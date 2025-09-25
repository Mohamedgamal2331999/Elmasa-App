<?php
include 'header.php';

require_role(['admin']);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
$stmt->execute([$id]);
$edit_user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$edit_user) {
    header('Location: admin.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    $stmt = $pdo->prepare("UPDATE user SET username = ?, role = ? WHERE id = ?");
    $stmt->execute([$username, $role, $id]);

    if ($password) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE user SET password = ? WHERE id = ?")->execute([$hashed, $id]);
    }

    header('Location: admin.php');
    exit();
}
?>

<h1>Edit User</h1>
<form method="POST">
    <div class="mb-3">
        <label for="username" class="form-label">Username</label>
        <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($edit_user['username']); ?>" required>
    </div>
    <div class="mb-3">
        <label for="password" class="form-label">Password (leave blank to keep current)</label>
        <input type="password" class="form-control" id="password" name="password">
    </div>
    <div class="mb-3">
        <label for="role" class="form-label">Role</label>
        <select class="form-control" id="role" name="role" required>
            <option value="admin" <?php if ($edit_user['role'] == 'admin') echo 'selected'; ?>>Admin</option>
            <option value="orders" <?php if ($edit_user['role'] == 'orders') echo 'selected'; ?>>Orders</option>
            <option value="production" <?php if ($edit_user['role'] == 'production') echo 'selected'; ?>>Production</option>
            <option value="inventory" <?php if ($edit_user['role'] == 'inventory') echo 'selected'; ?>>Inventory</option>
        </select>
    </div>
    <button type="submit" class="btn btn-primary">Update User</button>
</form>

<?php include 'footer.php'; ?>
