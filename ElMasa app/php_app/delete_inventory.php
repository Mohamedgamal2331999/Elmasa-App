<?php
include 'header.php';

require_role(['admin', 'inventory']);

$user = get_current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM inventory WHERE id = ?");
    $stmt->execute([$id]);
    $inventory = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($inventory && ($user['role'] == 'admin' || $inventory['user_id'] == $user['id'])) {
        $pdo->prepare("DELETE FROM inventory WHERE id = ?")->execute([$id]);
    }
}

header('Location: inventory.php');
exit();
?>
