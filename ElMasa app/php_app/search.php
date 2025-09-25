<?php
include 'header.php';

$user = get_current_user();
if (!$user) {
    header('Location: login.php');
    exit();
}

$query = $_GET['q'] ?? '';
$orders = [];
$productions = [];
$inventories = [];

if ($query) {
    // Orders
    $stmt = $pdo->prepare("SELECT product_name, MAX(available_balance) as available_balance FROM `order` WHERE product_name ILIKE ? OR details ILIKE ? GROUP BY product_name");
    $stmt->execute(["%$query%", "%$query%"]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Productions
    $stmt = $pdo->prepare("SELECT product_name, MAX(available_balance) as available_balance FROM production WHERE product_name ILIKE ? OR details ILIKE ? GROUP BY product_name");
    $stmt->execute(["%$query%", "%$query%"]);
    $productions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Inventories
    $stmt = $pdo->prepare("SELECT product_name, (SUM(CASE WHEN action = 'in' THEN quantity ELSE -quantity END) - SUM(broken_quantity)) as available_balance FROM inventory WHERE product_name ILIKE ? GROUP BY product_name");
    $stmt->execute(["%$query%"]);
    $inventories = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<h1>Search Results</h1>
<p>Query: <?php echo htmlspecialchars($query); ?></p>

<h2>Orders</h2>
<ul class="list-group">
    <?php foreach ($orders as $order): ?>
    <li class="list-group-item">
        <strong><?php echo htmlspecialchars($order['product_name']); ?>:</strong> <?php echo htmlspecialchars($order['available_balance']); ?>
    </li>
    <?php endforeach; ?>
</ul>

<h2>Productions</h2>
<ul class="list-group">
    <?php foreach ($productions as $production): ?>
    <li class="list-group-item">
        <strong><?php echo htmlspecialchars($production['product_name']); ?>:</strong> <?php echo htmlspecialchars($production['available_balance']); ?>
    </li>
    <?php endforeach; ?>
</ul>

<h2>Inventories</h2>
<ul class="list-group">
    <?php foreach ($inventories as $inventory): ?>
    <li class="list-group-item">
        <strong><?php echo htmlspecialchars($inventory['product_name']); ?>:</strong> <?php echo htmlspecialchars($inventory['available_balance']); ?>
    </li>
    <?php endforeach; ?>
</ul>

<?php include 'footer.php'; ?>
