<?php
include 'header.php';

require_role(['admin', 'production']);

$user = get_current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM production WHERE id = ?");
    $stmt->execute([$id]);
    $production = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($production && ($user['role'] == 'admin' || $production['user_id'] == $user['id'])) {
        $pdo->prepare("DELETE FROM production WHERE id = ?")->execute([$id]);
    }
}

header('Location: production.php');
exit();
?>
