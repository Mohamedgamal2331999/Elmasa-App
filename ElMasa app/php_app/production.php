<?php
include 'header.php';

require_role(['admin', 'production']);

$user = get_current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_production'])) {
    $details = $_POST['details'] ?? '';
    $date = $_POST['date'] ?? date('Y-m-d');
    $product_name = $_POST['product_name'] ?? '';
    $size = $_POST['size'] ?? '';
    $packing = $_POST['packing'] ?? '';
    $quantity = (int)($_POST['quantity'] ?? 0);
    $broken_quantity = (int)($_POST['broken_quantity'] ?? 0);

    // Convert size
    if ($size) {
        $size_parts = array_map('trim', explode('-', $size));
        if (count($size_parts) == 3 && is_numeric($size_parts[0]) && is_numeric($size_parts[1]) && is_numeric($size_parts[2])) {
            $size = $size_parts[0] . 'cm x ' . $size_parts[1] . 'cm x ' . $size_parts[2] . 'cm';
        }
    }

    // Handle file upload
    $product_photo = '';
    if (isset($_FILES['product_photo']) && $_FILES['product_photo']['error'] == 0) {
        $filename = basename($_FILES['product_photo']['name']);
        $target = 'static/uploads/' . $filename;
        if (move_uploaded_file($_FILES['product_photo']['tmp_name'], $target)) {
            $product_photo = $filename;
        }
    }

    // Calculate available_balance
    $stmt = $pdo->prepare("SELECT SUM(quantity) FROM production WHERE product_name = ?");
    $stmt->execute([$product_name]);
    $current_total = $stmt->fetchColumn() ?: 0;
    $available_balance = $current_total + $quantity - $broken_quantity;

    $stmt = $pdo->prepare("INSERT INTO production (details, date, product_name, size, packing, product_photo, quantity, broken_quantity, available_balance, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$details, $date, $product_name, $size, $packing, $product_photo, $quantity, $broken_quantity, $available_balance, $user['id']]);

    header('Location: production.php');
    exit();
}

// Fetch productions
$query = "SELECT * FROM production";
if ($user['role'] != 'admin') {
    $query .= " WHERE user_id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$user['id']]);
} else {
    $stmt = $pdo->query($query);
}
$productions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h1>Production</h1>
<div class="mb-3">
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="add_production" value="1">
        <div class="mb-3">
            <label for="details" class="form-label">Production Details</label>
            <textarea class="form-control" id="details" name="details" rows="3" required></textarea>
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
            <label for="quantity" class="form-label">Quantity</label>
            <input type="number" class="form-control" id="quantity" name="quantity" required>
        </div>
        <div class="mb-3">
            <label for="broken_quantity" class="form-label">Broken Quantity</label>
            <input type="number" class="form-control" id="broken_quantity" name="broken_quantity" value="0" required>
        </div>
        <div class="mb-3">
            <label for="product_photo" class="form-label">Product Photo</label>
            <input type="file" class="form-control" id="product_photo" name="product_photo">
        </div>
        <button type="submit" class="btn btn-success">Add Production</button>
    </form>
</div>

<h2>Existing Productions</h2>
<ul class="list-group">
    <?php foreach ($productions as $production): ?>
    <li class="list-group-item">
        <div><strong>Details:</strong> <?php echo htmlspecialchars($production['details']); ?></div>
        <div><strong>Date:</strong> <?php echo htmlspecialchars($production['date']); ?></div>
        <div><strong>Product Name:</strong> <?php echo htmlspecialchars($production['product_name']); ?></div>
        <div><strong>Size:</strong> <?php echo htmlspecialchars($production['size']); ?></div>
        <div><strong>Packing:</strong> <?php echo htmlspecialchars($production['packing']); ?></div>
        <div><strong>Quantity:</strong> <?php echo htmlspecialchars($production['quantity']); ?></div>
        <div><strong>Broken Quantity:</strong> <?php echo htmlspecialchars($production['broken_quantity']); ?></div>
        <div><strong>Available Balance:</strong> <?php echo htmlspecialchars($production['available_balance']); ?></div>
    </li>
    <?php endforeach; ?>
</ul>

<?php include 'footer.php'; ?>
