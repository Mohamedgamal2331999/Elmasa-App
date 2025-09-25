<?php
include 'header.php';

require_role(['admin', 'orders']);

$user = get_current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_order'])) {
    // Handle add order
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
        $order_type = 'in';
        $date = date('Y-m-d H:i:s');
    }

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
    $stmt = $pdo->prepare("SELECT SUM(CASE WHEN order_type = 'in' THEN quantity ELSE -quantity END) as total FROM `order` WHERE product_name = ?");
    $stmt->execute([$product_name]);
    $current_total = $stmt->fetchColumn() ?: 0;
    $available_balance = $order_type == 'in' ? $current_total + $quantity : $current_total - $quantity;

    $stmt = $pdo->prepare("INSERT INTO `order` (details, order_type, date, product_name, size, product_photo, quantity, available_balance, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$details, $order_type, $date, $product_name, $size, $product_photo, $quantity, $available_balance, $user['id']]);

    header('Location: orders.php');
    exit();
}

// Fetch orders
$query = "SELECT * FROM `order`";
if ($user['role'] != 'admin') {
    $query .= " WHERE user_id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$user['id']]);
} else {
    $stmt = $pdo->query($query);
}
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch production balances
$production_balances = [];
$stmt = $pdo->query("SELECT product_name, MAX(available_balance) as balance FROM production GROUP BY product_name");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $production_balances[$row['product_name']] = $row['balance'];
}
?>

<h1>Orders</h1>
<div class="mb-3">
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="add_order" value="1">
        <div class="mb-3">
            <label for="details" class="form-label">Order Details</label>
            <textarea class="form-control" id="details" name="details" rows="3" required></textarea>
        </div>
        <div class="mb-3">
            <label for="receive_date" class="form-label">Receive Date</label>
            <input type="date" class="form-control" id="receive_date" name="receive_date">
        </div>
        <div class="mb-3">
            <label for="deliver_date" class="form-label">Deliver Date</label>
            <input type="date" class="form-control" id="deliver_date" name="deliver_date">
        </div>
        <div class="mb-3">
            <label for="product_name" class="form-label">Product Name</label>
            <input type="text" class="form-control" id="product_name" name="product_name" required>
        </div>
        <div class="mb-3">
            <label for="size" class="form-label">Size</label>
            <input type="text" class="form-control" id="size" name="size">
        </div>
        <div class="mb-3">
            <label for="quantity" class="form-label">Quantity</label>
            <input type="number" class="form-control" id="quantity" name="quantity" required>
        </div>
        <div class="mb-3">
            <label for="product_photo" class="form-label">Product Photo</label>
            <input type="file" class="form-control" id="product_photo" name="product_photo">
        </div>
        <button type="submit" class="btn btn-success">Add Order</button>
    </form>
</div>
<h2>Existing Orders</h2>
<ul class="list-group">
    <?php foreach ($orders as $order): ?>
    <li class="list-group-item d-flex">
        <div>
            <div><strong>Details:</strong> <?php echo htmlspecialchars($order['details']); ?></div>
            <div><strong><?php echo $order['order_type'] == 'in' ? 'Receive' : 'Deliver'; ?> Date:</strong> <?php echo htmlspecialchars($order['date']); ?></div>
            <div><strong>Product Name:</strong> <?php echo htmlspecialchars($order['product_name']); ?></div>
            <div><strong>Size:</strong> <?php echo htmlspecialchars($order['size']); ?></div>
            <div><strong>Quantity:</strong> <?php echo htmlspecialchars($order['quantity']); ?></div>
            <div><strong>Order Available Balance:</strong> <?php echo htmlspecialchars($order['available_balance']); ?></div>
            <div><strong>Production Available Balance:</strong> <?php echo htmlspecialchars($production_balances[$order['product_name']] ?? 'N/A'); ?></div>
            <span>
                <a href="edit_order.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                <form method="POST" action="delete_order.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this order?');">
                    <input type="hidden" name="id" value="<?php echo $order['id']; ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                </form>
            </span>
        </div>
        <?php if ($order['product_photo']): ?>
        <div class="ms-auto text-center">
            <img src="static/uploads/<?php echo htmlspecialchars($order['product_photo']); ?>" alt="Product Photo" style="max-width: 300px;">
        </div>
        <?php endif; ?>
    </li>
    <?php endforeach; ?>
</ul>

<?php include 'footer.php'; ?>
