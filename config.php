<?php
/**
 * Configuration & connexion à la base de données.
 *
 * Modifie les constantes ci-dessous selon ton environnement (XAMPP/WAMP).
 * Par défaut : localhost, utilisateur "root" sans mot de passe, base "location".
 */

declare(strict_types=1);

// --- Paramètres de la base de données MySQL ---
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'location');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// --- Dossier où sont stockées les images des articles ---
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('UPLOAD_URL', 'uploads');

// --- Démarre la session si ce n'est pas déjà fait ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Retourne une instance PDO partagée (lazy) vers la base MySQL.
 * Lève une exception claire si la connexion échoue.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // erreurs => exceptions
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,          // lignes => tableaux associatifs
                PDO::ATTR_EMULATE_PREPARES   => false,                     // vraies requêtes préparées
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die('Erreur de connexion à la base de données : ' . htmlspecialchars($e->getMessage()));
        }
    }

    return $pdo;
}
