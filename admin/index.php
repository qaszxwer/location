<?php
/**
 * Tableau de bord administrateur :
 *  - indicateurs clés (clients, articles, demandes en attente, CA)
 *  - locations du jour (départs et retours prévus)
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$pdo = db();
$today = (new DateTimeImmutable('today'))->format('Y-m-d');

$nbClients    = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn();
$nbArticles   = (int) $pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn();
$nbEnAttente  = (int) $pdo->query("SELECT COUNT(*) FROM locations WHERE statut = 'en_attente'")->fetchColumn();
$ca           = (float) $pdo->query(
    "SELECT COALESCE(SUM(montant_total),0) FROM locations WHERE statut IN ('en_cours','terminee')"
)->fetchColumn();

// Départs prévus aujourd'hui (locations en cours qui commencent aujourd'hui).
$departs = $pdo->prepare(
    'SELECT l.*, a.nom AS article, u.nom AS client
       FROM locations l
       JOIN articles a ON a.id = l.article_id
       JOIN users u    ON u.id = l.user_id
      WHERE l.date_debut = :d AND l.statut = "en_cours"
      ORDER BY l.date_debut'
);
$departs->execute([':d' => $today]);
$departs = $departs->fetchAll();

// Retours prévus aujourd'hui (locations en cours qui finissent aujourd'hui).
$retours = $pdo->prepare(
    'SELECT l.*, a.nom AS article, u.nom AS client
       FROM locations l
       JOIN articles a ON a.id = l.article_id
       JOIN users u    ON u.id = l.user_id
      WHERE l.date_fin = :d AND l.statut = "en_cours"
      ORDER BY l.date_fin'
);
$retours->execute([':d' => $today]);
$retours = $retours->fetchAll();

$pageTitle = 'Tableau de bord';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Tableau de bord</h1>
<p class="page-sub">Aperçu de l'activité — <?= date_fr($today) ?></p>

<div class="stat-tiles">
    <div class="stat-tile"><div class="num"><?= $nbClients ?></div><div class="lbl">Clients inscrits</div></div>
    <div class="stat-tile"><div class="num"><?= $nbArticles ?></div><div class="lbl">Articles au catalogue</div></div>
    <div class="stat-tile"><div class="num"><?= $nbEnAttente ?></div><div class="lbl">Demandes en attente</div></div>
    <div class="stat-tile"><div class="num"><?= euros($ca) ?></div><div class="lbl">Chiffre d'affaires</div></div>
</div>

<div class="row" style="align-items:flex-start;">
    <div class="card" style="flex:1;">
        <h3>🚀 Départs prévus aujourd'hui</h3>
        <?php if (!$departs): ?>
            <p class="muted">Aucun départ prévu.</p>
        <?php else: ?>
            <ul style="margin:8px 0 0; padding-left:18px;">
                <?php foreach ($departs as $d): ?>
                    <li><?= htmlspecialchars($d['article']) ?> — <span class="muted"><?= htmlspecialchars($d['client']) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <div class="card" style="flex:1;">
        <h3>🔙 Retours prévus aujourd'hui</h3>
        <?php if (!$retours): ?>
            <p class="muted">Aucun retour prévu.</p>
        <?php else: ?>
            <ul style="margin:8px 0 0; padding-left:18px;">
                <?php foreach ($retours as $r): ?>
                    <li><?= htmlspecialchars($r['article']) ?> — <span class="muted"><?= htmlspecialchars($r['client']) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<div class="mt">
    <a href="reservations.php" class="btn btn-primary">Gérer les demandes (<?= $nbEnAttente ?>)</a>
    <a href="items.php" class="btn btn-outline">Gérer le catalogue</a>
    <a href="users.php" class="btn btn-outline">Voir les utilisateurs</a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
