<?php
/**
 * Mes locations : le client suit ses réservations.
 * Il peut annuler une réservation encore "en attente".
 */
require_once __DIR__ . '/includes/functions.php';
require_login();

$uid = current_user()['id'];

// --- Annulation (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'annuler') {
    $locId = (int) ($_POST['location_id'] ?? 0);
    $stmt = db()->prepare(
        "UPDATE locations SET statut = 'annulee'
          WHERE id = :id AND user_id = :uid AND statut = 'en_attente'"
    );
    $stmt->execute([':id' => $locId, ':uid' => $uid]);
    flash($stmt->rowCount() ? 'Réservation annulée.' : 'Annulation impossible (déjà confirmée ?).',
          $stmt->rowCount() ? 'success' : 'error');
    header('Location: mes-locations.php');
    exit;
}

// --- Liste des locations du client ---
$stmt = db()->prepare(
    'SELECT l.*, a.nom AS article, c.nom AS categorie
       FROM locations l
       JOIN articles a   ON a.id = l.article_id
       JOIN categories c ON c.id = a.category_id
      WHERE l.user_id = :uid
      ORDER BY l.created_at DESC'
);
$stmt->execute([':uid' => $uid]);
$locations = $stmt->fetchAll();

$pageTitle = 'Mes locations';
require __DIR__ . '/includes/header.php';
?>
<h1 class="page-title">Mes locations</h1>
<p class="page-sub">Suivi de vos réservations et demandes de location.</p>

<?php if (!$locations): ?>
    <div class="card center muted">
        Aucune réservation pour le moment.<br>
        <a href="index.php" class="btn btn-primary mt" style="display:inline-block;">Parcourir le catalogue</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Article</th>
                <th>Du</th>
                <th>Au</th>
                <th>Jours</th>
                <th>Total</th>
                <th>Expiration</th>
                <th>Statut</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($locations as $l): ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($l['article']) ?></strong><br>
                        <span class="muted"><?= htmlspecialchars($l['categorie']) ?></span>
                    </td>
                    <td><?= date_fr($l['date_debut']) ?></td>
                    <td><?= date_fr($l['date_fin']) ?></td>
                    <td><?= (int)$l['nombre_jours'] ?></td>
                    <td><?= euros((float)$l['montant_total']) ?></td>
                    <td class="muted"><?= date_fr($l['date_fin_reservation']) ?></td>
                    <td><span class="badge <?= htmlspecialchars($l['statut']) ?>"><?= statut_location_libelle($l['statut']) ?></span></td>
                    <td>
                        <?php if ($l['statut'] === 'en_attente'): ?>
                            <form method="post" class="inline-form"
                                  onsubmit="return confirm('Annuler cette réservation ?');">
                                <input type="hidden" name="action" value="annuler">
                                <input type="hidden" name="location_id" value="<?= (int)$l['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Annuler</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
