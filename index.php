<?php
/**
 * Catalogue : liste des articles avec filtres (catégorie, prix, disponibilité).
 */
require_once __DIR__ . '/includes/functions.php';

// --- Lecture des filtres (GET) ---
$catFiltre   = (int) ($_GET['categorie'] ?? 0);
$prixMax     = (float) ($_GET['prix_max'] ?? 0);
$dispoSeule  = !empty($_GET['disponible']);

// --- Requête avec filtres dynamiques ---
$sql = "SELECT a.*, c.nom AS categorie
          FROM articles a
          JOIN categories c ON c.id = a.category_id
         WHERE 1 = 1";
$params = [];

if ($catFiltre > 0) {
    $sql .= ' AND a.category_id = :cat';
    $params[':cat'] = $catFiltre;
}
if ($prixMax > 0) {
    $sql .= ' AND a.prix_journalier <= :prix';
    $params[':prix'] = $prixMax;
}
if ($dispoSeule) {
    $sql .= " AND a.statut = 'disponible'";
}
$sql .= ' ORDER BY a.nom';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$articles = $stmt->fetchAll();

$cats = db()->query('SELECT * FROM categories ORDER BY nom')->fetchAll();

// Icône par catégorie (placeholder visuel simple).
$iconeCat = ['Informatique' => '💻', 'Outillage' => '🔧', 'Événementiel' => '🎪', 'Véhicules' => '🚗'];

$pageTitle = 'Catalogue';
require __DIR__ . '/includes/header.php';
?>
<h1 class="page-title">Catalogue</h1>
<p class="page-sub">Trouvez le matériel ou le véhicule dont vous avez besoin.</p>

<form method="get" action="index.php" class="filters">
    <div class="field">
        <label for="categorie">Catégorie</label>
        <select name="categorie" id="categorie">
            <option value="0">Toutes</option>
            <?php foreach ($cats as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $catFiltre === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="prix_max">Prix max / jour (€)</label>
        <input type="number" name="prix_max" id="prix_max" min="0" step="1"
               value="<?= $prixMax > 0 ? $prixMax : '' ?>" placeholder="Tous">
    </div>
    <div class="field" style="flex:0 0 auto;">
        <label class="muted" style="font-weight:400;">&nbsp;</label>
        <label style="display:flex;align-items:center;gap:6px;font-weight:400;cursor:pointer;">
            <input type="checkbox" name="disponible" value="1" style="width:auto;"
                   <?= $dispoSeule ? 'checked' : '' ?>> Disponibles
        </label>
    </div>
    <button type="submit" class="btn btn-primary" style="flex:0 0 auto;">Filtrer</button>
    <a href="index.php" class="btn btn-outline" style="flex:0 0 auto;">Réinitialiser</a>
</form>

<?php if (!$articles): ?>
    <div class="card center muted">Aucun article ne correspond à ces filtres.</div>
<?php else: ?>
    <div class="grid">
        <?php foreach ($articles as $a): ?>
            <div class="card item-card">
                <div class="thumb">
                    <?php if ($a['image']): ?>
                        <img src="<?= UPLOAD_URL ?>/<?= htmlspecialchars($a['image']) ?>" alt="<?= htmlspecialchars($a['nom']) ?>">
                    <?php else: ?>
                        <?= $iconeCat[$a['categorie']] ?? '📦' ?>
                    <?php endif; ?>
                </div>
                <div class="body">
                    <span class="badge <?= htmlspecialchars($a['statut']) ?>" style="align-self:flex-start;">
                        <?= statut_article_libelle($a['statut']) ?>
                    </span>
                    <h3><?= htmlspecialchars($a['nom']) ?></h3>
                    <span class="cat"><?= htmlspecialchars($a['categorie']) ?></span>
                    <div class="price"><?= euros((float)$a['prix_journalier']) ?> <small>/ jour</small></div>
                    <a href="item.php?id=<?= (int)$a['id'] ?>" class="btn btn-outline btn-sm" style="margin-top:8px;align-self:flex-start;">
                        Voir &amp; réserver
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
