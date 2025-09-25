<?php
include 'header.php';

$user = get_current_user();
if ($user) {
    echo "<h1>Welcome, " . htmlspecialchars($user['username']) . "!</h1>";
    echo "<p>Your role: " . htmlspecialchars($user['role']) . "</p>";
    echo "<p>Use the navigation to access your sections.</p>";
} else {
    header('Location: login.php');
    exit();
}

include 'footer.php';
?>
