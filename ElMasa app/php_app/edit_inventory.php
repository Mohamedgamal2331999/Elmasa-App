<?php
include 'header.php';

require_role(['admin', 'inventory']);

$user = get_current_user();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM inventory WHERE id = ?");
$stmt->execute([$id]);
$inventory = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$inventory || ($user['role'] != 'admin' && $inventory['user_id'] != $user['id'])) {
    header('Location: inventory.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_type = $_POST['item_type'] ?? '';
    $quantity = (int)($_POST['quantity'] ?? 0);
    $broken_quantity = (int)($_POST['broken_quantity'] ?? 0);
    $action = $_POST['action'] ?? '';
    $date = $_POST['date'] ?? '';
    $product_name = $_POST['product_name'] ?? '';
    $size = $_POST['size'] ?? '';
    $packing = $_POST['packing'] ?? '';

    $old_product_name = $inventory['product_name'];
    $old_size = $inventory['size'];
    $old_item_type = $inventory['item_type'];

    // Convert size
    if ($size) {
        $size_parts = array_map('trim', explode('-', $size));
        if (count($size_parts) == 3 && is_numeric($size_parts[0]) && is_numeric($size_parts[1]) && is_numeric($size_parts[2])) {
            $size = $size_parts[0] . 'cm x ' . $size_parts[1] . 'cm x ' . $size_parts[2] . 'cm';
        }
    }

    // Handle file upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $filename = basename($_FILES['image']['name']);
        $target = 'static/uploads/' . $filename;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $inventory['image_filename'] = $filename;
        }
    }

    // Update inventory
    $stmt = $pdo->prepare("UPDATE inventory SET item_type = ?, quantity = ?, packing = ?, action = ?, date = ?, product_name = ?, size = ?, broken_quantity = ?, image_filename = ? WHERE id = ?");
    $stmt->execute([$item_type, $quantity, $packing, $action, $date, $product_name, $size, $broken_quantity, $inventory['image_filename'], $id]);

    // Recalculate available_balance for old and new combinations
    $combinations = [
        [$old_product_name, $old_size, $old_item_type],
        [$product_name, $size, $item_type]
    ];
    foreach ($combinations as $comb) {
        list($prod, $sz, $type) = $comb;
        if ($prod && $sz && $type) {
            $stmt = $pdo->prepare("SELECT * FROM inventory WHERE product_name = ? AND size = ? AND item_type = ? ORDER BY id");
            $stmt->execute([$prod, $sz, $type]);
            $invs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $current_total = 0;
            foreach ($invs as $inv) {
                if ($inv['action'] == 'in') {
                    $current_total += $inv['quantity'];
                } else {
                    $current_total -= $inv['quantity'];
                }
                $pdo->prepare("UPDATE inventory SET available_balance = ? WHERE id = ?")->execute([$current_total - $inv['broken_quantity'], $inv['id']]);
            }
        }
    }

    header('Location: inventory.php');
    exit();
}
?>

<h1>Edit Inventory</h1>
<form method="POST" enctype="multipart/form-data">
    <div class="mb-3">
        <label for="item_type" class="form-label">Item Type</label>
        <select class="form-control" id="item_type" name="item_type" required>
            <option value="box" <?php if ($inventory['item_type'] == 'box') echo 'selected'; ?>>Box</option>
            <option value="carton" <?php if ($inventory['item_type'] == 'carton') echo 'selected'; ?>>Carton</option>
            <option value="glass" <?php if ($inventory['item_type'] == 'glass') echo 'selected'; ?>>Glass</option>
        </select>
    </div>
    <div class="mb-3">
        <label for="quantity" class="form-label">Quantity</label>
        <input type="number" class="form-control" id="quantity" name="quantity" value="<?php echo htmlspecialchars($inventory['quantity']); ?>" required>
    </div>
    <div class="mb-3">
        <label for="broken_quantity" class="form-label">Broken Quantity</label>
        <input type="number" class="form-control" id="broken_quantity" name="broken_quantity" value="<?php echo htmlspecialchars($inventory['broken_quantity']); ?>" required>
    </div>
    <div class="mb-3">
        <label for="action" class="form-label">Action</label>
        <select class="form-control" id="action" name="action" required>
            <option value="in" <?php if ($inventory['action'] == 'in') echo 'selected'; ?>>In</option>
            <option value="out" <?php if ($inventory['action'] == 'out') echo 'selected'; ?>>Out</option>
        </select>
    </div>
    <div class="mb-3">
        <label for="date" class="form-label">Date</label>
        <input type="date" class="form-control" id="date" name="date" value="<?php echo date('Y-m-d', strtotime($inventory['date'])); ?>" required>
    </div>
    <div class="mb-3">
        <label for="product_name" class="form-label">Product Name</label>
        <input type="text" class="form-control" id="product_name" name="product_name" value="<?php echo htmlspecialchars($inventory['product_name']); ?>" required>
    </div>
    <div class="mb-3">
        <label for="size" class="form-label">Size</label>
        <input type="text" class="form-control" id="size" name="size" value="<?php echo htmlspecialchars($inventory['size']); ?>" required>
    </div>
    <div class="mb-3">
        <label for="packing" class="form-label">Packing</label>
        <input type="text" class="form-control" id="packing" name="packing" value="<?php echo htmlspecialchars($inventory['packing']); ?>">
    </div>
    <div class="mb-3">
        <label for="image" class="form-label">Image</label>
        <input type="file" class="form-control" id="image" name="image">
        <?php if ($inventory['image_filename']): ?>
        <img src="static/uploads/<?php echo htmlspecialchars($inventory['image_filename']); ?>" alt="Current Image" style="max-width: 200px;">
        <?php endif; ?>
    </div>
    <button type="submit" class="btn btn-primary">Update Inventory</button>
</form>

<?php include 'footer.php'; ?>
