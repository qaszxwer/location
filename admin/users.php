<?php
/**
 * Administration : liste des utilisateurs enregistrés.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

// Recherche simple par nom / e-mail.
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = db()->prepare(
        'SELECT u.*,
                (SELECT COUNT(*) FROM locations l WHERE l.user_id = u.id) AS nb_locations
           FROM users u
          WHERE u.nom LIKE :q OR u.email LIKE :q
          ORDER BY u.created_at DESC'
    );
    $stmt->execute([':q' => '%' . $q . '%']);
} else {
    $stmt = db()->query(
        'SELECT u.*,
                (SELECT COUNT(*) FROM locations l WHERE l.user_id = u.id) AS nb_locations
           FROM users u
          ORDER BY u.created_at DESC'
    );
}
$users = $stmt->fetchAll();

$pageTitle = 'Utilisateurs';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Utilisateurs</h1>
<p class="page-sub">Tous les comptes enregistrés sur la plateforme.</p>

<form method="get" action="users.php" class="filters">
    <div class="field">
        <label for="q">Rechercher (nom ou e-mail)</label>
        <input type="text" id="q" name="q" value="<?= htmlspecialchars($q) ?>">
    </div>
    <button type="submit" class="btn btn-primary" style="flex:0 0 auto;">Rechercher</button>
    <a href="users.php" class="btn btn-outline" style="flex:0 0 auto;">Tout afficher</a>
</form>

<div class="table-wrap">
    <table>
        <thead>
        <tr>
            <th>#</th>
            <th>Nom</th>
            <th>E-mail</th>
            <th>Téléphone</th>
            <th>Rôle</th>
            <th>Réservations</th>
            <th>Inscrit le</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$users): ?>
            <tr><td colspan="7" class="muted center">Aucun utilisateur trouvé.</td></tr>
        <?php endif; ?>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= (int)$u['id'] ?></td>
                <td><?= htmlspecialchars($u['nom']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= htmlspecialchars($u['telephone'] ?? '—') ?></td>
                <td>
                    <span class="badge <?= $u['role'] === 'admin' ? 'en_location' : 'success' ?>">
                        <?= $u['role'] === 'admin' ? 'Administrateur' : 'Client' ?>
                    </span>
                </td>
                <td><?= (int)$u['nb_locations'] ?></td>
                <td class="muted"><?= date('d/m/Y H:i', strtotime($u['created_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
