<?php
include '../config.php';

$product_name = $_GET['product_name'] ?? '';
$size = $_GET['size'] ?? '';
$item_type = $_GET['item_type'] ?? '';
$inventory_id = $_GET['inventory_id'] ?? '';

if (!$product_name || !$size || !$item_type) {
    echo json_encode(['available_balance' => 0]);
    exit();
}

$query = "SELECT SUM(CASE WHEN action = 'in' THEN quantity ELSE -quantity END) as total, SUM(broken_quantity) as broken FROM inventory WHERE product_name = ? AND size = ? AND item_type = ?";
$params = [$product_name, $size, $item_type];

if ($inventory_id) {
    $query .= " AND id != ?";
    $params[] = $inventory_id;
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

$available_balance = ($row['total'] ?: 0) - ($row['broken'] ?: 0);

echo json_encode(['available_balance' => $available_balance]);
?>
