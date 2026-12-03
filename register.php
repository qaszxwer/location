<?php
/**
 * Inscription d'un nouveau compte client.
 * Le mot de passe est HACHÉ avec password_hash() avant d'être stocké.
 */
require_once __DIR__ . '/includes/functions.php';

if (is_logged()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$old = ['nom' => '', 'email' => '', 'telephone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nom']       = nettoyer($_POST['nom'] ?? '');
    $old['email']     = strtolower(trim($_POST['email'] ?? ''));
    $old['telephone'] = nettoyer($_POST['telephone'] ?? '');
    $password         = $_POST['password'] ?? '';
    $passwordConfirm  = $_POST['password_confirm'] ?? '';

    // --- Validation ---
    if (mb_strlen($old['nom']) < 2) {
        $errors[] = 'Le nom est trop court.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'L\'adresse e-mail est invalide.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Les deux mots de passe ne correspondent pas.';
    }

    // E-mail déjà utilisé ?
    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute([':email' => $old['email']]);
        if ($stmt->fetch()) {
            $errors[] = 'Un compte existe déjà avec cette adresse e-mail.';
        }
    }

    // --- Création du compte (si tout est valide) ---
    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT); // jamais en clair !

        $stmt = db()->prepare(
            'INSERT INTO users (nom, email, password_hash, telephone, role)
             VALUES (:nom, :email, :hash, :tel, "client")'
        );
        $stmt->execute([
            ':nom'   => $old['nom'],
            ':email' => $old['email'],
            ':hash'  => $hash,
            ':tel'   => $old['telephone'] ?: null,
        ]);

        // Connexion automatique + redirection
        set_logged(['id' => db()->lastInsertId(), 'nom' => $old['nom'], 'email' => $old['email'], 'role' => 'client']);
        flash('Bienvenue ' . $old['nom'] . ' ! Votre compte est créé.');
        header('Location: index.php');
        exit;
    }
}

$pageTitle = 'Inscription';
require __DIR__ . '/includes/header.php';
?>
<h1 class="page-title">Créer un compte</h1>
<p class="page-sub">Rejoignez la plateforme pour réserver du matériel et des véhicules.</p>

<?php if ($errors): ?>
    <div class="flash error"><?= nl2br(htmlspecialchars(implode("\n", $errors))) ?></div>
<?php endif; ?>

<div class="card" style="max-width:480px;">
    <form method="post" action="register.php">
        <div class="field">
            <label for="nom">Nom complet</label>
            <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($old['nom']) ?>" required>
        </div>
        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($old['email']) ?>" required>
        </div>
        <div class="field">
            <label for="telephone">Téléphone (optionnel)</label>
            <input type="text" id="telephone" name="telephone" value="<?= htmlspecialchars($old['telephone']) ?>">
        </div>
        <div class="row">
            <div class="field">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required minlength="6">
            </div>
            <div class="field">
                <label for="password_confirm">Confirmer</label>
                <input type="password" id="password_confirm" name="password_confirm" required minlength="6">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">S'inscrire</button>
    </form>
    <p class="mt muted">Déjà inscrit ? <a href="login.php">Se connecter</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
