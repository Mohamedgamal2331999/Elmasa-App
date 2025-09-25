<?php include_once 'config.php'; include_once 'functions.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ElMasa App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="static/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php"><img src="static/images/logo-masa.png" alt="ElMasa Logo" style="height: 40px; margin-right: 10px;">ElMasa App</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <?php $user = get_current_user(); if (is_array($user)): ?>
                <form class="d-flex ms-3" role="search" method="GET" action="search.php">
                    <input class="form-control me-2" type="search" placeholder="Search" aria-label="Search" name="q" required>
                    <button class="btn btn-outline-light" type="submit">Search</button>
                </form>
                <?php endif; ?>
                <ul class="navbar-nav me-auto">
                    <?php if ($user && in_array($user['role'], ['admin', 'orders'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="orders.php">Orders</a>
                    </li>
                    <?php endif; ?>
                    <?php if ($user && in_array($user['role'], ['admin', 'production'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="production.php">Production</a>
                    </li>
                    <?php endif; ?>
                    <?php if ($user && in_array($user['role'], ['admin', 'inventory'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="inventory.php">Inventory</a>
                    </li>
                    <?php endif; ?>
                    <?php if ($user && $user['role'] == 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="admin.php">Admin</a>
                    </li>
                    <?php endif; ?>
                </ul>
                <?php if ($user): ?>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <div class="container mt-4">
            <div class="collapse navbar-collapse" id="navbarNav">
