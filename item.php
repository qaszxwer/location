<?php
/**
 * Fiche détaillée d'un article + formulaire de réservation.
 * Le calcul du prix est affiché en direct (JS) mais il est RECALCULÉ
 * et VALIDÉ côté serveur dans reservation.php (source de vérité).
 */
require_once __DIR__ . '/includes/functions.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT a.*, c.nom AS categorie
       FROM articles a JOIN categories c ON c.id = a.category_id
      WHERE a.id = :id'
);
$stmt->execute([':id' => $id]);
$article = $stmt->fetch();

if (!$article) {
    flash('Article introuvable.', 'error');
    header('Location: index.php');
    exit;
}

// Pré-remplissage des dates (départ = aujourd'hui, retour = +1 jour).
$auj = new DateTimeImmutable('today');
$defautDebut = $auj->format('Y-m-d');
$defautFin   = $auj->modify('+1 day')->format('Y-m-d');

$pageTitle = $article['nom'];
require __DIR__ . '/includes/header.php';
?>
<a href="index.php" class="muted">← Retour au catalogue</a>

<div class="row" style="margin-top:18px; align-items:flex-start;">
    <div class="card" style="flex:1.2;">
        <div class="detail-img">
            <?php if ($article['image']): ?>
                <img src="<?= UPLOAD_URL ?>/<?= htmlspecialchars($article['image']) ?>" alt="<?= htmlspecialchars($article['nom']) ?>">
            <?php else: ?>
                📦
            <?php endif; ?>
        </div>
        <div class="mt">
            <span class="badge <?= htmlspecialchars($article['statut']) ?>">
                <?= statut_article_libelle($article['statut']) ?>
            </span>
            <h1 class="page-title" style="margin-top:10px;"><?= htmlspecialchars($article['nom']) ?></h1>
            <p class="muted"><?= htmlspecialchars($article['categorie']) ?></p>
            <p><?= nl2br(htmlspecialchars($article['description'] ?? '')) ?></p>
            <p class="price" style="font-size:1.3rem;font-weight:700;color:var(--primary);">
                <?= euros((float)$article['prix_journalier']) ?> <small style="color:var(--muted);font-weight:400;">/ jour</small>
            </p>
        </div>
    </div>

    <div class="card" style="flex:1;">
        <?php if ($article['statut'] !== 'disponible'): ?>
            <h2>Réservation indisponible</h2>
            <p class="muted">Cet article est actuellement « <?= statut_article_libelle($article['statut']) ?> »
               et ne peut pas être réservé.</p>
        <?php else: ?>
            <h2>Réserver cet article</h2>
            <form method="post" action="reservation.php" id="resForm">
                <input type="hidden" name="article_id" value="<?= (int)$article['id'] ?>">

                <div class="field">
                    <label for="date_debut">Date de départ</label>
                    <input type="date" id="date_debut" name="date_debut"
                           value="<?= $defautDebut ?>" min="<?= $defautDebut ?>" required>
                </div>
                <div class="field">
                    <label for="date_fin">Date de retour</label>
                    <input type="date" id="date_fin" name="date_fin"
                           value="<?= $defautFin ?>" min="<?= $defautFin ?>" required>
                </div>

                <div class="price-box">
                    <div class="muted">Durée : <strong id="nbJours">1</strong> jour(s)</div>
                    <div class="muted">Tarif / jour : <?= euros((float)$article['prix_journalier']) ?></div>
                    <div class="total">Total : <span id="total"><?= euros((float)$article['prix_journalier']) ?></span></div>
                </div>

                <button type="submit" class="btn btn-primary mt" style="width:100%;">Valider la réservation</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
// Aperçu du prix en direct (le calcul définitif est fait côté serveur).
(function () {
    const prix = <?= (float)$article['prix_journalier'] ?>;
    const debut = document.getElementById('date_debut');
    const fin   = document.getElementById('date_fin');
    const nbJours = document.getElementById('nbJours');
    const total = document.getElementById('total');
    if (!debut || !fin) return;

    function maj() {
        const d1 = new Date(debut.value);
        const d2 = new Date(fin.value);
        let jours = Math.round((d2 - d1) / 86400000);
        jours = Math.max(0, jours);
        nbJours.textContent = jours;
        const m = (prix * jours).toFixed(2).replace('.', ',');
        total.textContent = m + ' €';
    }
    debut.addEventListener('change', function () {
        if (fin.value <= debut.value) fin.min = debut.value;
        maj();
    });
    fin.addEventListener('change', maj);
    maj();
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
