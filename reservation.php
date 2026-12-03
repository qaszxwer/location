<?php
/**
 * Traitement d'une demande de réservation (POST).
 *
 * Toute la logique métier est validée CÔTÉ SERVEUR :
 *  1. les dates sont cohérentes (départ < retour, départ >= aujourd'hui)
 *  2. la durée et le montant sont recalculés (on ne fait pas confiance au client)
 *  3. l'article est disponible (anti double-réservation)
 *  4. l'insertion se fait dans une TRANSACTION pour éviter toute course
 */
require_once __DIR__ . '/includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$articleId = (int) ($_POST['article_id'] ?? 0);
$debut     = $_POST['date_debut'] ?? '';
$fin       = $_POST['date_fin'] ?? '';

// --- 1. Validation des dates ---
$erreurs = [];
$today = (new DateTimeImmutable('today'))->format('Y-m-d');

foreach ([$debut, $fin] as $d) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
        $erreurs[] = 'Dates invalides.';
        break;
    }
}
if (!$erreurs && $debut < $today) {
    $erreurs[] = 'La date de départ ne peut pas être dans le passé.';
}
if (!$erreurs && $fin <= $debut) {
    $erreurs[] = 'La date de retour doit être après la date de départ.';
}

// --- 2. Récupération de l'article + calculs ---
if (!$erreurs) {
    $stmt = db()->prepare('SELECT * FROM articles WHERE id = :id');
    $stmt->execute([':id' => $articleId]);
    $article = $stmt->fetch();

    if (!$article) {
        $erreurs[] = 'Article introuvable.';
    } elseif ($article['statut'] !== 'disponible') {
        $erreurs[] = 'Cet article n\'est pas disponible à la location.';
    } else {
        $jours  = nombre_jours($debut, $fin);
        $total  = montant_total((float) $article['prix_journalier'], $jours);
        $expire = date_fin_reservation($debut);
    }
}

// --- 3. Vérification de disponibilité (anti double-réservation) ---
if (!$erreurs) {
    [$dispo, $motif] = article_disponible(db(), $articleId, $debut, $fin);
    if (!$dispo) {
        $erreurs[] = $motif;
    }
}

// --- 4. Insertion en transaction ---
if (!$erreurs) {
    try {
        $pdo = db();
        $pdo->beginTransaction();

        // Re-vérification dans la transaction (évite la course entre 2 requêtes).
        $chk = $pdo->prepare(
            "SELECT COUNT(*) FROM locations
              WHERE article_id = :aid
                AND statut IN ('en_attente','en_cours')
                AND date_debut < :fin AND date_fin > :debut"
        );
        $chk->execute([':aid' => $articleId, ':debut' => $debut, ':fin' => $fin]);
        if ((int) $chk->fetchColumn() > 0) {
            throw new RuntimeException('Cet article vient d\'être réservé sur ces dates. Réessayez.');
        }

        $ins = $pdo->prepare(
            'INSERT INTO locations
                (user_id, article_id, date_debut, date_fin, nombre_jours,
                 montant_total, date_fin_reservation, statut)
             VALUES
                (:uid, :aid, :debut, :fin, :jours, :total, :expire, "en_attente")'
        );
        $ins->execute([
            ':uid'    => current_user()['id'],
            ':aid'    => $articleId,
            ':debut'  => $debut,
            ':fin'    => $fin,
            ':jours'  => $jours,
            ':total'  => $total,
            ':expire' => $expire,
        ]);

        $pdo->commit();
        flash('Réservation enregistrée ! En attente de confirmation par l\'agent.');
        header('Location: mes-locations.php');
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $erreurs[] = $e->getMessage();
    }
}

// --- En cas d'erreur : retour à la fiche avec le message ---
flash(implode(' ', $erreurs), 'error');
header('Location: item.php?id=' . $articleId);
exit;
