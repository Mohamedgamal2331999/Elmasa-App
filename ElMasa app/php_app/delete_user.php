<?php
include 'header.php';

require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare("DELETE FROM user WHERE id = ?")->execute([$id]);
}

header('Location: admin.php');
exit();
?>
