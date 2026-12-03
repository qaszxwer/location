-- ============================================================
--  Plateforme de Location de Matériel & Véhicules
--  Base de données MySQL (Phase 1 - PHP Natif)
--
--  Import :  mysql -u root < database.sql
--  ou via phpMyAdmin : onglet "Importer" -> choisir ce fichier
-- ============================================================

CREATE DATABASE IF NOT EXISTS location CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE location;

-- ----------------------------------------------------------
-- 1. USERS : clients et agents/administrateurs
--    role : 'client' ou 'admin'
--    password_hash : mot de passe HACHÉ (jamais en clair)
-- ----------------------------------------------------------
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nom           VARCHAR(100)  NOT NULL,
    email         VARCHAR(150)  NOT NULL UNIQUE,
    password_hash VARCHAR(255)  NOT NULL,
    telephone     VARCHAR(30)   NULL,
    role          ENUM('client','admin') NOT NULL DEFAULT 'client',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- 2. CATEGORIES : type de bien louable
-- ----------------------------------------------------------
DROP TABLE IF EXISTS categories;
CREATE TABLE categories (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    nom  VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- 3. ARTICLES : matériel / véhicule à louer
--    statut : 'disponible' | 'en_location' | 'maintenance'
-- ----------------------------------------------------------
DROP TABLE IF EXISTS articles;
CREATE TABLE articles (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    category_id   INT NOT NULL,
    nom           VARCHAR(150) NOT NULL,
    description   TEXT NULL,
    prix_journalier DECIMAL(10,2) NOT NULL,   -- tarif par jour
    image         VARCHAR(255) NULL,          -- nom du fichier dans /uploads
    statut        ENUM('disponible','en_location','maintenance') NOT NULL DEFAULT 'disponible',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_article_category
        FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- 4. LOCATIONS : demandes / réservations de location
--    statut : 'en_attente' | 'en_cours' | 'terminee' | 'annulee'
--    date_fin_reservation : date d'expiration AUTO (départ + 7 jours)
--    NB : la date_fin est la date de RETOUR du bien (exclue).
--         La location couvre les nuits [date_debut, date_fin).
-- ----------------------------------------------------------
DROP TABLE IF EXISTS locations;
CREATE TABLE locations (
    id                   INT AUTO_INCREMENT PRIMARY KEY,
    user_id              INT NOT NULL,
    article_id           INT NOT NULL,
    date_debut           DATE NOT NULL,
    date_fin             DATE NOT NULL,          -- date de retour
    nombre_jours         INT  NOT NULL,
    montant_total        DECIMAL(10,2) NOT NULL,
    date_fin_reservation DATE NOT NULL,          -- expiration auto
    statut               ENUM('en_attente','en_cours','terminee','annulee') NOT NULL DEFAULT 'en_attente',
    created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_loc_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    CONSTRAINT fk_loc_article FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
--  DONNÉES DE DÉMONSTRATION
-- ============================================================

-- Comptes :
--   admin@demo.com   / admin123   (agent)
--   client@demo.com  / client123  (client)
INSERT INTO users (nom, email, password_hash, telephone, role) VALUES
('Administrateur', 'admin@demo.com',  '$2y$10$HCmOhSniUoPMEf8.hSqIrOtKj0ZznSbBu91mxUkWh7Bzx9h8n1WuS', '0600000000', 'admin'),
('Jean Dupont',    'client@demo.com', '$2y$10$3RSzTSguB1/LffaJGUpESOlwdl2ePhWAaODlfCOPBX1kh0.gJ63mm', '0611223344', 'client');

INSERT INTO categories (nom) VALUES
('Informatique'), ('Outillage'), ('Événementiel'), ('Véhicules');

INSERT INTO articles (category_id, nom, description, prix_journalier, image, statut) VALUES
(1, 'PC Portable Dell XPS 15', 'Ultra-portable 15" i7, 16 Go RAM, SSD 512 Go. Idéal pour les déplacements pro.', 45.00, NULL, 'disponible'),
(1, 'Projeteur Epson 4K', 'Projeteur 4K UHD, 3000 lumens. Parfait pour les présentations et ciné-club.', 60.00, NULL, 'disponible'),
(1, 'Imprimante 3D Bambu', 'Imprimante 3D haute vitesse, kit de filaments inclus.', 35.00, NULL, 'disponible'),
(2, 'Perceuse Visseuse Bosch', 'Perceuse-visseuse 18V, 2 batteries + coffret.', 20.00, NULL, 'disponible'),
(2, 'Scie Circulaire Makita', 'Scie circulaire 1900W, lame 190mm, guide de coupe.', 25.00, NULL, 'disponible'),
(3, 'Tente Festive 6 places', 'Tente 6 personnes, étanche, avec tapis sol. Montage facile.', 30.00, NULL, 'disponible'),
(3, 'Sonorisation JBL PartyBox', 'Enceinte bluetooth 240W + éclairage. Pour vos événements.', 55.00, NULL, 'disponible'),
(4, 'Voiture Peugeot 208', 'Citadine essence, boîte automatique, clim, 4 places.', 50.00, NULL, 'disponible'),
(4, 'Vélo Électrique Cube', 'Vélo électrique, autonomie 80 km, 8 vitesses.', 28.00, NULL, 'disponible'),
(4, 'Trottinette Xiaomi Pro', 'Trottinette électrique, vitesse max 25 km/h, 45 min charge.', 15.00, NULL, 'disponible');

-- Une réservation d'exemple (client, PC portable) pour alimenter le tableau de bord.
INSERT INTO locations
    (user_id, article_id, date_debut, date_fin, nombre_jours, montant_total, date_fin_reservation, statut)
VALUES
    (2, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 3 DAY), 3, 135.00, DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'en_attente');
