<?php
include 'header.php';

require_role(['admin', 'orders']);

$user = get_current_user();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM `order` WHERE id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order || ($user['role'] != 'admin' && $order['user_id'] != $user['id'])) {
    header('Location: orders.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $details = $_POST['details'] ?? '';
    $receive_date = $_POST['receive_date'] ?? '';
    $deliver_date = $_POST['deliver_date'] ?? '';
    $product_name = $_POST['product_name'] ?? '';
    $size = $_POST['size'] ?? '';
    $quantity = (int)($_POST['quantity'] ?? 0);

    if ($receive_date && !$deliver_date) {
        $order_type = 'in';
        $date = $receive_date;
    } elseif ($deliver_date && !$receive_date) {
        $order_type = 'out';
        $date = $deliver_date;
    } else {
        flash_message('Please provide either receive date or deliver date, but not both.', 'danger');
        header('Location: edit_order.php?id=' . $id);
        exit();
    }

    $old_product_name = $order['product_name'];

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
            $order['product_photo'] = $filename;
        }
    }

    // Update order
    $stmt = $pdo->prepare("UPDATE `order` SET details = ?, order_type = ?, date = ?, product_name = ?, size = ?, product_photo = ?, quantity = ? WHERE id = ?");
    $stmt->execute([$details, $order_type, $date, $product_name, $size, $order['product_photo'], $quantity, $id]);

    // Recalculate available_balance for old and new product
    foreach ([$old_product_name, $product_name] as $prod) {
        $stmt = $pdo->prepare("SELECT * FROM `order` WHERE product_name = ? ORDER BY id");
        $stmt->execute([$prod]);
        $ords = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $current_total = 0;
        foreach ($ords as $o) {
            if ($o['order_type'] == 'in') {
                $current_total += $o['quantity'];
            } else {
                $current_total -= $o['quantity'];
            }
            $pdo->prepare("UPDATE `order` SET available_balance = ? WHERE id = ?")->execute([$current_total, $o['id']]);
        }
    }

    header('Location: orders.php');
    exit();
}
?>

<h1>Edit Order</h1>
<form method="POST" enctype="multipart/form-data">
    <div class="mb-3">
        <label for="details" class="form-label">Order Details</label>
        <textarea class="form-control" id="details" name="details" rows="3" required><?php echo htmlspecialchars($order['details']); ?></textarea>
    </div>
    <div class="mb-3">
        <label for="receive_date" class="form-label">Receive Date</label>
        <input type="date" class="form-control" id="receive_date" name="receive_date" value="<?php echo $order['order_type'] == 'in' ? date('Y-m-d', strtotime($order['date'])) : ''; ?>">
    </div>
    <div class="mb-3">
        <label for="deliver_date" class="form-label">Deliver Date</label>
        <input type="date" class="form-control" id="deliver_date" name="deliver_date" value="<?php echo $order['order_type'] == 'out' ? date('Y-m-d', strtotime($order['date'])) : ''; ?>">
    </div>
    <div class="mb-3">
        <label for="product_name" class="form-label">Product Name</label>
        <input type="text" class="form-control" id="product_name" name="product_name" value="<?php echo htmlspecialchars($order['product_name']); ?>" required>
    </div>
    <div class="mb-3">
        <label for="size" class="form-label">Size</label>
        <input type="text" class="form-control" id="size" name="size" value="<?php echo htmlspecialchars($order['size']); ?>" required>
    </div>
    <div class="mb-3">
        <label for="quantity" class="form-label">Quantity</label>
        <input type="number" class="form-control" id="quantity" name="quantity" value="<?php echo htmlspecialchars($order['quantity']); ?>" required>
    </div>
    <div class="mb-3">
        <label for="product_photo" class="form-label">Product Photo</label>
        <input type="file" class="form-control" id="product_photo" name="product_photo">
        <?php if ($order['product_photo']): ?>
        <img src="static/uploads/<?php echo htmlspecialchars($order['product_photo']); ?>" alt="Current Photo" style="max-width: 200px;">
        <?php endif; ?>
    </div>
    <button type="submit" class="btn btn-primary">Update Order</button>
</form>

<?php include 'footer.php'; ?>
