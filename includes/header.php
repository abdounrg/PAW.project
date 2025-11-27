<?php
require_once __DIR__ . '/../includes/auth.php';
$user = getUserInfo();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Système de Gestion des Présences</title>
    <link rel="stylesheet" href="<?php $level = substr_count($_SERVER['PHP_SELF'], '/'); echo str_repeat('../', max(0, $level - 2)); ?>assets/css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <h2>📚 Attendance System</h2>
            </div>
            <?php if (isLoggedIn()): ?>
            <div class="nav-menu">
                <span class="user-info">👤 <?= htmlspecialchars($user['username']) ?> (<?= ucfirst($user['role']) ?>)</span>
                <?php $level = substr_count($_SERVER['PHP_SELF'], '/'); $base = str_repeat('../', max(0, $level - 2)); ?>
                <a href="<?= $base ?>index.php" class="nav-link">Dashboard</a>
                <a href="<?= $base ?>logout.php" class="nav-link btn-logout">Déconnexion</a>
            </div>
            <?php endif; ?>
        </div>
    </nav>
    <main class="main-content">