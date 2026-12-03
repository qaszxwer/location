<?php
/**
 * Administration : gestion des demandes de location.
 *  - valider  => statut "en_cours" (re-vérifie l'absence de conflit)
 *  - refuser  => statut "annulee"
 * Filtre par statut.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$pdo = db();

// --- Action valider / refuser ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== '') {
    $locId = (int) ($_POST['location_id'] ?? 0);
    $action = $_POST['action'];

    $stmt = $pdo->prepare('SELECT * FROM locations WHERE id = :id AND statut = "en_attente"');
    $stmt->execute([':id' => $locId]);
    $loc = $stmt->fetch();

    if (!$loc) {
        flash('Cette demande n\'existe plus ou n\'est plus en attente.', 'error');
    } elseif ($action === 'valider') {
        // Re-vérification : une autre location active ne doit pas chevaucher.
        $chk = $pdo->prepare(
            "SELECT COUNT(*) FROM locations
              WHERE article_id = :aid AND id != :id
                AND statut IN ('en_attente','en_cours')
                AND date_debut < :fin AND date_fin > :debut"
        );
        $chk->execute([
            ':aid'   => $loc['article_id'],
            ':id'    => $locId,
            ':debut' => $loc['date_debut'],
            ':fin'   => $loc['date_fin'],
        ]);

        if ((int) $chk->fetchColumn() > 0) {
            flash('Conflit de dates détecté : cette demande ne peut pas être validée.', 'error');
        } else {
            $upd = $pdo->prepare("UPDATE locations SET statut = 'en_cours' WHERE id = :id");
            $upd->execute([':id' => $locId]);
            flash('Demande validée, la location est en cours.');
        }
    } elseif ($action === 'refuser') {
        $upd = $pdo->prepare("UPDATE locations SET statut = 'annulee' WHERE id = :id");
        $upd->execute([':id' => $locId]);
        flash('Demande refusée.');
    }

    header('Location: reservations.php' . (isset($_POST['filtre']) ? '?statut=' . urlencode($_POST['filtre']) : ''));
    exit;
}

// --- Filtre par statut ---
$statutFiltre = $_GET['statut'] ?? '';
$statuts = ['en_attente', 'en_cours', 'terminee', 'annulee'];
if (!in_array($statutFiltre, $statuts, true)) {
    $statutFiltre = '';
}

$sql = 'SELECT l.*, a.nom AS article, c.nom AS categorie, u.nom AS client, u.email AS client_email
          FROM locations l
          JOIN articles a   ON a.id = l.article_id
          JOIN categories c ON c.id = a.category_id
          JOIN users u      ON u.id = l.user_id';
$params = [];
if ($statutFiltre !== '') {
    $sql .= ' WHERE l.statut = :statut';
    $params[':statut'] = $statutFiltre;
}
$sql .= ' ORDER BY l.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$locations = $stmt->fetchAll();

$pageTitle = 'Gestion des locations';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Gestion des locations</h1>
<p class="page-sub">Validez ou refusez les demandes de réservation des clients.</p>

<div class="filters">
    <a href="reservations.php" class="btn <?= $statutFiltre === '' ? 'btn-primary' : 'btn-outline' ?>" style="flex:0 0 auto;">Toutes</a>
    <?php foreach ($statuts as $s): ?>
        <a href="reservations.php?statut=<?= $s ?>"
           class="btn <?= $statutFiltre === $s ? 'btn-primary' : 'btn-outline' ?>" style="flex:0 0 auto;">
            <?= statut_location_libelle($s) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="table-wrap">
    <table>
        <thead>
        <tr>
            <th>#</th>
            <th>Client</th>
            <th>Article</th>
            <th>Période</th>
            <th>Total</th>
            <th>Statut</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$locations): ?>
            <tr><td colspan="7" class="muted center">Aucune location trouvée.</td></tr>
        <?php endif; ?>
        <?php foreach ($locations as $l): ?>
            <tr>
                <td><?= (int)$l['id'] ?></td>
                <td><?= htmlspecialchars($l['client']) ?><br><span class="muted"><?= htmlspecialchars($l['client_email']) ?></span></td>
                <td><?= htmlspecialchars($l['article']) ?><br><span class="muted"><?= htmlspecialchars($l['categorie']) ?></span></td>
                <td><?= date_fr($l['date_debut']) ?> → <?= date_fr($l['date_fin']) ?><br><span class="muted"><?= (int)$l['nombre_jours'] ?> jour(s)</span></td>
                <td><?= euros((float)$l['montant_total']) ?></td>
                <td><span class="badge <?= htmlspecialchars($l['statut']) ?>"><?= statut_location_libelle($l['statut']) ?></span></td>
                <td>
                    <?php if ($l['statut'] === 'en_attente'): ?>
                        <form method="post" class="inline-form">
                            <input type="hidden" name="location_id" value="<?= (int)$l['id'] ?>">
                            <input type="hidden" name="filtre" value="<?= htmlspecialchars($statutFiltre) ?>">
                            <button name="action" value="valider" class="btn btn-success btn-sm">Valider</button>
                            <button name="action" value="refuser" class="btn btn-danger btn-sm">Refuser</button>
                        </form>
                    <?php else: ?>
                        <span class="muted">—</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
