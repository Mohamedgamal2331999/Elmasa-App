<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('get_current_user')) {
    function get_current_user() {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('require_login')) {
    function require_login() {
        if (!get_current_user()) {
            header('Location: login.php');
            exit();
        }
    }
}

if (!function_exists('require_role')) {
    function require_role($roles) {
        $user = get_current_user();
        if (!$user || !in_array($user['role'], $roles)) {
            header('Location: index.php');
            exit();
        }
    }
}

if (!function_exists('hash_password')) {
    function hash_password($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}

if (!function_exists('verify_password')) {
    function verify_password($password, $hash) {
        return password_verify($password, $hash);
    }
}

if (!function_exists('redirect')) {
    function redirect($url) {
        header("Location: $url");
        exit();
    }
}

if (!function_exists('flash_message')) {
    function flash_message($message, $type = 'info') {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    }
}

if (!function_exists('get_flash_message')) {
    function get_flash_message() {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }
}
?>
