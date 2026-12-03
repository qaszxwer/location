<?php
/**
 * Déconnexion : détruit la session puis redirige vers l'accueil.
 */
require_once __DIR__ . '/includes/functions.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

// Nouvelle session pour afficher le message de confirmation.
session_start();
flash('Vous êtes déconnecté.');
header('Location: index.php');
exit;
