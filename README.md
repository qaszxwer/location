# 🔧 LocationPro — Plateforme de Location de Matériel & Véhicules

Prototype **PHP Natif** (Phase 1) pour la 3ème année IIR.
Gestion d'un catalogue de biens à louer, réservation avec calcul automatique
du prix selon la durée, et **gestion stricte de la disponibilité** (pas de double-réservation).

## ✨ Fonctionnalités

**Espace Client**
- Inscription & connexion (mots de passe **hachés** avec `password_hash()`, jamais en clair)
- Catalogue avec filtres (catégorie, prix max, disponibilité)
- Fiche détaillée + réservation (départ / retour)
- Calcul automatique : `durée = nombre de jours` et `total = prix/jour × jours`
- **Anti double-réservation** : impossible de réserver un article déjà réservé sur des dates qui se chevauchent
- « Mes locations » : suivi des statuts (En attente / En cours / Terminée / Annulée) + annulation

**Espace Admin**
- Tableau de bord : indicateurs + départs & retours prévus du jour
- Gestion des demandes : **valider / refuser** (avec re-vérification de conflit)
- Gestion du catalogue : **CRUD** des articles + **upload d'images** + statuts
- Liste des utilisateurs

## 🗄️ Base de données

Tables : `users`, `categories`, `articles`, `locations`.
Voir `database.sql` pour le schéma complet + données de démonstration.

## 🚀 Installation

1. **Prérequis** : PHP 8 + un serveur web (XAMPP / WAMP) + MySQL.
2. Copier le dossier `location-platform` dans `htdocs` (XAMPP) ou `www` (WAMP).
3. **Importer la base** : ouvrir `database.sql` dans phpMyAdmin (onglet *Importer*),
   ou en ligne de commande :
   ```bash
   mysql -u root -p < database.sql
   ```
4. **Configurer la connexion** : éditer `config.php` si tes identifiants MySQL diffèrent
   (par défaut : `root` / vide, base `location`).
5. Ouvrir `http://localhost/location-platform/`.

## 👤 Comptes de démonstration

| Rôle   | E-mail            | Mot de passe |
|--------|-------------------|--------------|
| Admin  | `admin@demo.com`  | `admin123`   |
| Client | `client@demo.com` | `client123`  |

## 📁 Structure

```
location-platform/
├── config.php              # Connexion PDO + constantes
├── database.sql            # Schéma + données de démo
├── index.php               # Catalogue (client)
├── item.php                # Fiche article + formulaire de réservation
├── reservation.php         # Traitement POST (calculs + anti double-réservation)
├── mes-locations.php       # Suivi des réservations du client
├── register.php            # Inscription (mot de passe haché)
├── login.php               # Connexion
├── logout.php              # Déconnexion
├── includes/
│   ├── functions.php       # Auth, calculs, disponibilité, helpers
│   ├── header.php          # En-tête commun + navbar
│   └── footer.php          # Pied de page commun
├── admin/
│   ├── index.php           # Tableau de bord
│   ├── users.php           # Liste des utilisateurs
│   ├── reservations.php    # Valider / refuser les demandes
│   └── items.php           # CRUD articles + upload images
├── assets/style.css        # Feuille de style
└── uploads/                # Images des articles (protégé par .htaccess)
```

## 🔐 Points de sécurité

- Mots de passe hachés (`password_hash` / `password_verify`).
- Requêtes **préparées** (PDO) partout → protection contre l'injection SQL.
- Échappement HTML de la sortie (`htmlspecialchars`) → protection XSS.
- Upload : extension vérifiée + nom de fichier aléatoire + `.htaccess` qui bloque l'exécution PHP dans `/uploads`.
- Garde d'accès : `require_login()` / `require_admin()` sur les pages sensibles.
- Insertion de réservation dans une **transaction** avec re-vérification → évite la course (2 réservations simultanées).

## ⚠️ Note sur la « date d'expiration »

Chaque réservation porte une `date_fin_reservation` = date de départ + 7 jours :
c'est la date limite pour que l'agent valide ou refuse la demande (logique métier d'expiration automatique).
