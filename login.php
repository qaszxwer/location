<?php
/**
 * Connexion : vérifie le mot de passe avec password_verify()
 * (le mot de passe saisi est comparé au hachage stocké en base).
 */
require_once __DIR__ . '/includes/functions.php';

if (is_logged()) {
    header('Location: index.php');
    exit;
}

$error = null;
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oldEmail = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT * FROM users WHERE email = :email');
    $stmt->execute([':email' => $oldEmail]);
    $user = $stmt->fetch();

    // password_verify() renvoie false aussi si $user est vide -> on garde le message générique.
    if ($user && password_verify($password, $user['password_hash'])) {
        set_logged($user);
        flash('Content de vous revoir, ' . $user['nom'] . ' !');
        header('Location: ' . ($user['role'] === 'admin' ? 'admin/index.php' : 'index.php'));
        exit;
    }

    $error = 'E-mail ou mot de passe incorrect.';
}

$pageTitle = 'Connexion';
require __DIR__ . '/includes/header.php';
?>
<h1 class="page-title">Connexion</h1>
<p class="page-sub">Accédez à votre espace personnel.</p>

<?php if ($error): ?>
    <div class="flash error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card" style="max-width:420px;">
    <form method="post" action="login.php">
        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($oldEmail) ?>" required>
        </div>
        <div class="field">
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary">Se connecter</button>
    </form>
    <p class="mt muted">Pas encore de compte ? <a href="register.php">S'inscrire</a></p>
</div>

<div class="card mt" style="max-width:420px;">
    <strong>Comptes de démonstration</strong>
    <p class="muted" style="margin:6px 0 0;">
        Client : <code>client@demo.com</code> / <code>client123</code><br>
        Admin : <code>admin@demo.com</code> / <code>admin123</code>
    </p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
