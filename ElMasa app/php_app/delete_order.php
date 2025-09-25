<?php
include 'header.php';

require_role(['admin', 'orders']);

$user = get_current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM `order` WHERE id = ?");
    $stmt->execute([$id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($order && ($user['role'] == 'admin' || $order['user_id'] == $user['id'])) {
        $pdo->prepare("DELETE FROM `order` WHERE id = ?")->execute([$id]);
    }
}

header('Location: orders.php');
exit();
?>
