<?php
include 'header.php';

require_role(['admin', 'inventory']);

$user = get_current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_inventory'])) {
    $item_type = $_POST['item_type'] ?? '';
    $quantity = (int)($_POST['quantity'] ?? 0);
    $broken_quantity = (int)($_POST['broken_quantity'] ?? 0);
    $action = $_POST['action'] ?? '';
    $date = $_POST['date'] ?? date('Y-m-d');
    $product_name = $_POST['product_name'] ?? '';
    $size = $_POST['size'] ?? '';
    $packing = $_POST['packing'] ?? '';

    // Convert size
    if ($size) {
        $size_parts = array_map('trim', explode('-', $size));
        if (count($size_parts) == 3 && is_numeric($size_parts[0]) && is_numeric($size_parts[1]) && is_numeric($size_parts[2])) {
            $size = $size_parts[0] . 'cm x ' . $size_parts[1] . 'cm x ' . $size_parts[2] . 'cm';
        }
    }

    // Handle file upload
    $image_filename = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $filename = basename($_FILES['image']['name']);
        $target = 'static/uploads/' . $filename;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $image_filename = $filename;
        }
    }

    // Calculate available_balance
    $stmt = $pdo->prepare("SELECT SUM(CASE WHEN action = 'in' THEN quantity ELSE -quantity END) FROM inventory WHERE product_name = ? AND size = ? AND item_type = ?");
    $stmt->execute([$product_name, $size, $item_type]);
    $current_total = $stmt->fetchColumn() ?: 0;

    if ($action == 'out' && $quantity > $current_total) {
        flash_message('Insufficient balance. Available: ' . $current_total, 'danger');
        header('Location: inventory.php');
        exit();
    }

    $available_balance = $action == 'in' ? $current_total + $quantity : $current_total - $quantity;
    $available_balance -= $broken_quantity;

    $stmt = $pdo->prepare("INSERT INTO inventory (item_type, quantity, packing, action, date, product_name, size, broken_quantity, available_balance, image_filename, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$item_type, $quantity, $packing, $action, $date, $product_name, $size, $broken_quantity, $available_balance, $image_filename, $user['id']]);

    header('Location: inventory.php');
    exit();
}

// Fetch inventories
$query = "SELECT * FROM inventory";
if ($user['role'] != 'admin') {
    $query .= " WHERE user_id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$user['id']]);
} else {
    $stmt = $pdo->query($query);
}
$inventories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h1>Inventory</h1>
<div class="mb-3">
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="add_inventory" value="1">
        <div class="mb-3">
            <label for="item_type" class="form-label">Item Type</label>
            <select class="form-control" id="item_type" name="item_type" required>
                <option value="box">Box</option>
                <option value="carton">Carton</option>
                <option value="glass">Glass</option>
            </select>
        </div>
        <div class="mb-3">
            <label for="quantity" class="form-label">Quantity</label>
            <input type="number" class="form-control" id="quantity" name="quantity" required>
        </div>
        <div class="mb-3">
            <label for="broken_quantity" class="form-label">Broken Quantity</label>
            <input type="number" class="form-control" id="broken_quantity" name="broken_quantity" value="0" required>
        </div>
        <div class="mb-3">
            <label for="action" class="form-label">Action</label>
            <select class="form-control" id="action" name="action" required>
                <option value="in">In</option>
                <option value="out">Out</option>
            </select>
        </div>
        <div class="mb-3">
            <label for="date" class="form-label">Date</label>
            <input type="date" class="form-control" id="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
        </div>
        <div class="mb-3">
            <label for="product_name" class="form-label">Product Name</label>
            <input type="text" class="form-control" id="product_name" name="product_name" required>
        </div>
        <div class="mb-3">
            <label for="size" class="form-label">Size</label>
            <input type="text" class="form-control" id="size" name="size" required>
        </div>
        <div class="mb-3">
            <label for="packing" class="form-label">Packing</label>
            <input type="text" class="form-control" id="packing" name="packing">
        </div>
        <div class="mb-3">
            <label for="image" class="form-label">Image</label>
            <input type="file" class="form-control" id="image" name="image">
        </div>
        <button type="submit" class="btn btn-success">Add Inventory</button>
    </form>
</div>

<h2>Existing Inventories</h2>
<ul class="list-group">
    <?php foreach ($inventories as $inventory): ?>
    <li class="list-group-item">
        <div><strong>Item Type:</strong> <?php echo htmlspecialchars($inventory['item_type']); ?></div>
        <div><strong>Quantity:</strong> <?php echo htmlspecialchars($inventory['quantity']); ?></div>
        <div><strong>Action:</strong> <?php echo htmlspecialchars($inventory['action']); ?></div>
        <div><strong>Date:</strong> <?php echo htmlspecialchars($inventory['date']); ?></div>
        <div><strong>Product Name:</strong> <?php echo htmlspecialchars($inventory['product_name']); ?></div>
        <div><strong>Size:</strong> <?php echo htmlspecialchars($inventory['size']); ?></div>
        <div><strong>Available Balance:</strong> <?php echo htmlspecialchars($inventory['available_balance']); ?></div>
    </li>
    <?php endforeach; ?>
</ul>

<?php include 'footer.php'; ?>
