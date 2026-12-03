<?php
/**
 * Administration : gestion du catalogue (CRUD des articles).
 *  - ajout / modification (avec upload d'image)
 *  - changement de statut
 *  - suppression
 * ?action=edit&id=... ouvre le formulaire de modification.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$pdo = db();
$cats = $pdo->query('SELECT * FROM categories ORDER BY nom')->fetchAll();

// ============================================================
//  TRAITEMENT DES FORMULAIRES (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // --- Ajout ou modification d'un article ---
    if ($action === 'ajouter' || $action === 'modifier') {
        $id          = (int) ($_POST['id'] ?? 0);
        $nom         = nettoyer($_POST['nom'] ?? '');
        $catId       = (int) ($_POST['category_id'] ?? 0);
        $description = nettoyer($_POST['description'] ?? '');
        $prix        = (float) str_replace(',', '.', $_POST['prix_journalier'] ?? '0');
        $statut      = $_POST['statut'] ?? 'disponible';
        $statutsValides = ['disponible', 'en_location', 'maintenance'];
        if (!in_array($statut, $statutsValides, true)) {
            $statut = 'disponible';
        }

        // --- Validation ---
        $erreurs = [];
        if (mb_strlen($nom) < 2) $erreurs[] = 'Le nom est trop court.';
        if ($catId <= 0)         $erreurs[] = 'Choisissez une catégorie.';
        if ($prix <= 0)          $erreurs[] = 'Le prix journalier doit être supérieur à 0.';

        // --- Image ---
        $image = uploader_image('image'); // null si aucune nouvelle image
        $imageExistante = $_POST['image_existante'] ?? '';

        if (!$erreurs) {
            if ($action === 'ajouter') {
                $stmt = $pdo->prepare(
                    'INSERT INTO articles (category_id, nom, description, prix_journalier, image, statut)
                     VALUES (:cat, :nom, :desc, :prix, :img, :statut)'
                );
                $stmt->execute([
                    ':cat'    => $catId,
                    ':nom'    => $nom,
                    ':desc'   => $description,
                    ':prix'   => $prix,
                    ':img'    => $image ?: null,
                    ':statut' => $statut,
                ]);
                flash('Article ajouté au catalogue.');
            } else {
                // Conserver l'ancienne image si aucune nouvelle n'est fournie.
                $imgFinale = $image ?: ($imageExistante ?: null);
                $stmt = $pdo->prepare(
                    'UPDATE articles
                        SET category_id = :cat, nom = :nom, description = :desc,
                            prix_journalier = :prix, image = :img, statut = :statut
                      WHERE id = :id'
                );
                $stmt->execute([
                    ':cat'    => $catId,
                    ':nom'    => $nom,
                    ':desc'   => $description,
                    ':prix'   => $prix,
                    ':img'    => $imgFinale,
                    ':statut' => $statut,
                    ':id'     => $id,
                ]);
                flash('Article mis à jour.');
            }
            header('Location: items.php');
            exit;
        }

        // En cas d'erreur : on réaffiche le formulaire avec les valeurs saisies.
        flash(implode(' ', $erreurs), 'error');
        $edit = [
            'id' => $id, 'nom' => $nom, 'category_id' => $catId,
            'description' => $description, 'prix_journalier' => $prix,
            'statut' => $statut, 'image' => $image ?: $imageExistante,
        ];
    }

    // --- Suppression d'un article ---
    if ($action === 'supprimer') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT image FROM articles WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $art = $stmt->fetch();

        $pdo->prepare('DELETE FROM articles WHERE id = :id')->execute([':id' => $id]);

        // Supprime aussi le fichier image s'il existe.
        if ($art && $art['image'] && is_file(UPLOAD_DIR . '/' . $art['image'])) {
            unlink(UPLOAD_DIR . '/' . $art['image']);
        }
        flash('Article supprimé.');
        header('Location: items.php');
        exit;
    }
}

// ============================================================
//  CHARGEMENT (affichage)
// ============================================================
$edit = null;
if (($_GET['action'] ?? '') === 'edit') {
    $stmt = $pdo->prepare('SELECT * FROM articles WHERE id = :id');
    $stmt->execute([':id' => (int) ($_GET['id'] ?? 0)]);
    $edit = $stmt->fetch();
    if (!$edit) {
        flash('Article introuvable.', 'error');
        header('Location: items.php');
        exit;
    }
}

$articles = $pdo->query(
    'SELECT a.*, c.nom AS categorie
       FROM articles a JOIN categories c ON c.id = a.category_id
      ORDER BY a.nom'
)->fetchAll();

$iconeCat = ['Informatique' => '💻', 'Outillage' => '🔧', 'Événementiel' => '🎪', 'Véhicules' => '🚗'];
$pageTitle = $edit ? 'Modifier l\'article' : 'Catalogue (admin)';
require __DIR__ . '/../includes/header.php';
?>
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <div>
        <h1 class="page-title"><?= $edit ? 'Modifier l\'article' : 'Gestion du catalogue' ?></h1>
        <p class="page-sub" style="margin-bottom:0;">Ajout, modification, suppression et statuts des articles.</p>
    </div>
    <?php if (!$edit): ?>
        <button class="btn btn-primary" onclick="document.getElementById('formAjout').scrollIntoView();">+ Nouvel article</button>
    <?php endif; ?>
</div>

<?php if ($edit): ?>
    <!-- ============ FORMULAIRE DE MODIFICATION ============ -->
    <div class="card mt" style="max-width:640px;">
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
            <input type="hidden" name="image_existante" value="<?= htmlspecialchars($edit['image'] ?? '') ?>">

            <div class="field">
                <label>Nom de l'article</label>
                <input type="text" name="nom" value="<?= htmlspecialchars($edit['nom']) ?>" required>
            </div>
            <div class="row">
                <div class="field">
                    <label>Catégorie</label>
                    <select name="category_id" required>
                        <?php foreach ($cats as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= (int)$edit['category_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Prix / jour (€)</label>
                    <input type="number" name="prix_journalier" step="0.01" min="0"
                           value="<?= htmlspecialchars($edit['prix_journalier']) ?>" required>
                </div>
            </div>
            <div class="field">
                <label>Statut</label>
                <select name="statut">
                    <?php foreach (['disponible' => 'Disponible', 'en_location' => 'En location', 'maintenance' => 'En maintenance'] as $v => $lib): ?>
                        <option value="<?= $v ?>" <?= $edit['statut'] === $v ? 'selected' : '' ?>><?= $lib ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Description</label>
                <textarea name="description"><?= htmlspecialchars($edit['description'] ?? '') ?></textarea>
            </div>
            <div class="field">
                <label>Image (laisser vide pour conserver l'actuelle)</label>
                <input type="file" name="image" accept="image/*">
                <?php if (!empty($edit['image'])): ?>
                    <p class="muted" style="margin-top:6px;">Image actuelle : <?= htmlspecialchars($edit['image']) ?></p>
                <?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="items.php" class="btn btn-outline">Annuler</a>
        </form>
    </div>
<?php else: ?>
    <!-- ============ FORMULAIRE D'AJOUT ============ -->
    <div class="card mt" style="max-width:640px;" id="formAjout">
        <h3>Nouvel article</h3>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="ajouter">
            <div class="field">
                <label>Nom de l'article</label>
                <input type="text" name="nom" required>
            </div>
            <div class="row">
                <div class="field">
                    <label>Catégorie</label>
                    <select name="category_id" required>
                        <option value="">— Choisir —</option>
                        <?php foreach ($cats as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Prix / jour (€)</label>
                    <input type="number" name="prix_journalier" step="0.01" min="0" required>
                </div>
            </div>
            <div class="field">
                <label>Statut</label>
                <select name="statut">
                    <option value="disponible">Disponible</option>
                    <option value="en_location">En location</option>
                    <option value="maintenance">En maintenance</option>
                </select>
            </div>
            <div class="field">
                <label>Description</label>
                <textarea name="description"></textarea>
            </div>
            <div class="field">
                <label>Image</label>
                <input type="file" name="image" accept="image/*">
            </div>
            <button type="submit" class="btn btn-primary">Ajouter l'article</button>
        </form>
    </div>

    <!-- ============ LISTE DES ARTICLES ============ -->
    <h3 class="mt">Articles du catalogue (<?= count($articles) ?>)</h3>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th></th>
                <th>Article</th>
                <th>Catégorie</th>
                <th>Prix/jour</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($articles as $a): ?>
                <tr>
                    <td>
                        <?php if ($a['image']): ?>
                            <img src="<?= UPLOAD_URL ?>/<?= htmlspecialchars($a['image']) ?>" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:6px;">
                        <?php else: ?>
                            <span style="font-size:1.6rem;"><?= $iconeCat[$a['categorie']] ?? '📦' ?></span>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= htmlspecialchars($a['nom']) ?></strong></td>
                    <td><?= htmlspecialchars($a['categorie']) ?></td>
                    <td><?= euros((float)$a['prix_journalier']) ?></td>
                    <td><span class="badge <?= htmlspecialchars($a['statut']) ?>"><?= statut_article_libelle($a['statut']) ?></span></td>
                    <td>
                        <a href="items.php?action=edit&id=<?= (int)$a['id'] ?>" class="btn btn-outline btn-sm">Modifier</a>
                        <form method="post" class="inline-form" onsubmit="return confirm('Supprimer cet article ?');">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
