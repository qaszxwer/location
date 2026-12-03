<?php
require_once __DIR__ . '/functions.php';
$u = current_user();
$pageTitle = $pageTitle ?? 'Location & Véhicules';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — Location</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="navbar">
    <a class="brand" href="index.php">🔧 Location<span>Pro</span></a>
    <nav>
        <a href="index.php">Catalogue</a>
        <?php if ($u): ?>
            <a href="mes-locations.php">Mes locations</a>
            <?php if ($u['role'] === 'admin'): ?>
                <a href="admin/index.php">Administration</a>
            <?php endif; ?>
            <span class="user-tag"><?= htmlspecialchars($u['nom']) ?></span>
            <a href="logout.php">Déconnexion</a>
        <?php else: ?>
            <a href="login.php">Connexion</a>
            <a href="register.php">Inscription</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
    <?php if ($f = get_flash()): ?>
        <div class="flash <?= htmlspecialchars($f['type']) ?>"><?= htmlspecialchars($f['message']) ?></div>
    <?php endif; ?>
