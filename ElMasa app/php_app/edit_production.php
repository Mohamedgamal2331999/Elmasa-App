<?php
include 'header.php';

require_role(['admin', 'production']);

$user = get_current_user();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM production WHERE id = ?");
$stmt->execute([$id]);
$production = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$production || ($user['role'] != 'admin' && $production['user_id'] != $user['id'])) {
    header('Location: production.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $details = $_POST['details'] ?? '';
    $date = $_POST['date'] ?? '';
    $product_name = $_POST['product_name'] ?? '';
    $size = $_POST['size'] ?? '';
    $packing = $_POST['packing'] ?? '';
    $quantity = (int)($_POST['quantity'] ?? 0);
    $broken_quantity = (int)($_POST['broken_quantity'] ?? 0);

    $old_product_name = $production['product_name'];

    // Convert size
    if ($size) {
        $size_parts = array_map('trim', explode('-', $size));
        if (count($size_parts) == 3 && is_numeric($size_parts[0]) && is_numeric($size_parts[1]) && is_numeric($size_parts[2])) {
            $size = $size_parts[0] . 'cm x ' . $size_parts[1] . 'cm x ' . $size_parts[2] . 'cm';
        }
    }

    // Handle file upload
    if (isset($_FILES['product_photo']) && $_FILES['product_photo']['error'] == 0) {
        $filename = basename($_FILES['product_photo']['name']);
        $target = 'static/uploads/' . $filename;
        if (move_uploaded_file($_FILES['product_photo']['tmp_name'], $target)) {
            $production['product_photo'] = $filename;
        }
    }

    // Update production
    $stmt = $pdo->prepare("UPDATE production SET details = ?, date = ?, product_name = ?, size = ?, packing = ?, product_photo = ?, quantity = ?, broken_quantity = ? WHERE id = ?");
    $stmt->execute([$details, $date, $product_name, $size, $packing, $production['product_photo'], $quantity, $broken_quantity, $id]);

    // Recalculate available_balance for old and new product
    foreach ([$old_product_name, $product_name] as $prod) {
        $stmt = $pdo->prepare("SELECT * FROM production WHERE product_name = ? ORDER BY id");
        $stmt->execute([$prod]);
        $prods = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $current_total = 0;
        foreach ($prods as $p) {
            $current_total += $p['quantity'];
            $pdo->prepare("UPDATE production SET available_balance = ? WHERE id = ?")->execute([$current_total - $p['broken_quantity'], $p['id']]);
        }
    }

    header('Location: production.php');
    exit();
}
?>

<h1>Edit Production</h1>
<form method="POST" enctype="multipart/form-data">
    <div class="mb-3">
        <label for="details" class="form-label">Production Details</label>
        <textarea class="form-control" id="details" name="details" rows="3" required><?php echo htmlspecialchars($production['details']); ?></textarea>
    </div>
    <div class="mb-3">
        <label for="date" class="form-label">Date</label>
        <input type="date" class="form-control" id="date" name="date" value="<?php echo date('Y-m-d', strtotime($production['date'])); ?>" required>
    </div>
    <div class="mb-3">
        <label for="product_name" class="form-label">Product Name</label>
        <input type="text" class="form-control" id="product_name" name="product_name" value="<?php echo htmlspecialchars($production['product_name']); ?>" required>
    </div>
    <div class="mb-3">
        <label for="size" class="form-label">Size</label>
        <input type="text" class="form-control" id="size" name="size" value="<?php echo htmlspecialchars($production['size']); ?>" required>
    </div>
    <div class="mb-3">
        <label for="packing" class="form-label">Packing</label>
        <input type="text" class="form-control" id="packing" name="packing" value="<?php echo htmlspecialchars($production['packing']); ?>">
    </div>
    <div class="mb-3">
        <label for="quantity" class="form-label">Quantity</label>
        <input type="number" class="form-control" id="quantity" name="quantity" value="<?php echo htmlspecialchars($production['quantity']); ?>" required>
    </div>
    <div class="mb-3">
        <label for="broken_quantity" class="form-label">Broken Quantity</label>
        <input type="number" class="form-control" id="broken_quantity" name="broken_quantity" value="<?php echo htmlspecialchars($production['broken_quantity']); ?>" required>
    </div>
    <div class="mb-3">
        <label for="product_photo" class="form-label">Product Photo</label>
        <input type="file" class="form-control" id="product_photo" name="product_photo">
        <?php if ($production['product_photo']): ?>
        <img src="static/uploads/<?php echo htmlspecialchars($production['product_photo']); ?>" alt="Current Photo" style="max-width: 200px;">
        <?php endif; ?>
    </div>
    <button type="submit" class="btn btn-primary">Update Production</button>
</form>

<?php include 'footer.php'; ?>
