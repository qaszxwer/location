<?php
/**
 * Fonctions utilitaires partagées :
 *  - garde d'authentification (sessions)
 *  - calculs métier (durée, prix total)
 *  - vérification de disponibilité (anti double-réservation)
 *  - helpers d'affichage
 */

declare(strict_types=1);

require_once __DIR__ . '/../config.php';

// ============================================================
//  AUTHENTIFICATION
// ============================================================

/** L'utilisateur courant (tableau) ou null s'il n'est pas connecté. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Est-il connecté ? */
function is_logged(): bool
{
    return current_user() !== null;
}

/** Est-il administrateur ? */
function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

/** Redirige vers la page de connexion si l'utilisateur n'est pas connecté. */
function require_login(): void
{
    if (!is_logged()) {
        header('Location: login.php');
        exit;
    }
}

/** Redirige vers l'accueil si l'utilisateur n'est pas administrateur. */
function require_admin(): void
{
    if (!is_admin()) {
        header('Location: index.php');
        exit;
    }
}

/** Met à jour la session après connexion / inscription. */
function set_logged(array $user): void
{
    $_SESSION['user'] = [
        'id'    => (int) $user['id'],
        'nom'   => $user['nom'],
        'email' => $user['email'],
        'role'  => $user['role'],
    ];
}

// ============================================================
//  CALCULS MÉTIER : durée & prix
// ============================================================

/**
 * Nombre de jours de location entre deux dates (date de retour exclue).
 * Exemple : départ 01/03, retour 04/03 => 3 jours.
 *
 * @param string $debut Date "Y-m-d"
 * @param string $fin   Date "Y-m-d"
 */
function nombre_jours(string $debut, string $fin): int
{
    $d1 = new DateTimeImmutable($debut);
    $d2 = new DateTimeImmutable($fin);
    // Si la date de retour n'est pas strictement après le départ, la durée est 0.
    // (diff() renvoie une valeur absolue, d'où le test explicite.)
    if ($d2 <= $d1) {
        return 0;
    }
    return $d2->diff($d1)->days;
}

/**
 * Montant total d'une location.
 * @param float $prixJournalier Tarif par jour
 * @param int   $jours         Nombre de jours
 */
function montant_total(float $prixJournalier, int $jours): float
{
    return round($prixJournalier * $jours, 2);
}

/**
 * Date d'expiration automatique d'une réservation
 * (la demande doit être validée/refusée sous 7 jours).
 */
function date_fin_reservation(string $debut): string
{
    return (new DateTimeImmutable($debut))->modify('+7 days')->format('Y-m-d');
}

// ============================================================
//  DISPONIBILITÉ : anti double-réservation
// ============================================================

/**
 * Deux intervalles [a_debut, a_fin) et [b_debut, b_fin) se chevauchent-ils ?
 * La date de retour est EXCLUE : une location du 01 au 03 et une du 03 au 05
 * sont compatibles (le bien est rendu le 03).
 */
function intervals_se_chevauchent(string $a_debut, string $a_fin, string $b_debut, string $b_fin): bool
{
    return $a_debut < $b_fin && $b_debut < $a_fin;
}

/**
 * Vérifie qu'un article est disponible sur une plage de dates.
 *
 * Une réservation "active" (en_attente ou en_cours) bloque l'article.
 * Les réservations annulées ou terminées ne bloquent pas.
 *
 * @return array  [bool $disponible, string|null $motif]
 */
function article_disponible(PDO $pdo, int $articleId, string $debut, string $fin): array
{
    $stmt = $pdo->prepare(
        "SELECT id, date_debut, date_fin, statut
           FROM locations
          WHERE article_id = :aid
            AND statut IN ('en_attente', 'en_cours')
            AND date_debut < :fin
            AND date_fin   > :debut"
    );
    $stmt->execute([':aid' => $articleId, ':debut' => $debut, ':fin' => $fin]);
    $conflit = $stmt->fetch();

    if ($conflit) {
        return [false, sprintf(
            "Cet article est déjà réservé du %s au %s. Choisissez d'autres dates.",
            date_fr($conflit['date_debut']),
            date_fr($conflit['date_fin'])
        )];
    }

    return [true, null];
}

// ============================================================
//  HELPERS D'AFFICHAGE
// ============================================================

/** Formate une date "Y-m-d" en français (ex : 01/03/2026). */
function date_fr(?string $date): string
{
    if (!$date) {
        return '—';
    }
    return date('d/m/Y', strtotime($date));
}

/** Formate un montant en euros. */
function euros(float $montant): string
{
    return number_format($montant, 2, ',', ' ') . ' €';
}

/** Étiquette lisible d'un statut de location. */
function statut_location_libelle(string $statut): string
{
    return [
        'en_attente' => 'En attente de confirmation',
        'en_cours'   => 'En cours',
        'terminee'   => 'Terminée',
        'annulee'    => 'Annulée',
    ][$statut] ?? $statut;
}

/** Étiquette lisible d'un statut d'article. */
function statut_article_libelle(string $statut): string
{
    return [
        'disponible'  => 'Disponible',
        'en_location' => 'En location',
        'maintenance' => 'En maintenance',
    ][$statut] ?? $statut;
}

/** Nettoie une chaîne (retire les balises HTML, espace en début/fin). */
function nettoyer(string $v): string
{
    return trim(htmlspecialchars(strip_tags($v), ENT_QUOTES, 'UTF-8'));
}

/**
 * Gère l'upload d'une image. Retourne le nom du fichier stocké
 * ou null en cas d'erreur (le message est envoyé via $_SESSION['flash']).
 */
function uploader_image(string $champFile): ?string
{
    $file = $_FILES[$champFile] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // pas de nouvelle image
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        flash('Erreur lors de l\'upload de l\'image.', 'error');
        return null;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $autorises = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $autorises, true)) {
        flash('Format d\'image non autorisé (jpg, png, webp, gif).', 'error');
        return null;
    }

    // Nom de fichier unique et sans caractères spéciaux.
    $nom = 'art_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = UPLOAD_DIR . '/' . $nom;

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        flash('Impossible de sauvegarder l\'image.', 'error');
        return null;
    }

    return $nom;
}

// ============================================================
//  FLASH MESSAGES (petits messages temporaires)
// ============================================================

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

/** Retourne et efface le flash message courant. */
function get_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
