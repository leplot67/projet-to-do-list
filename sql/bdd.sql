-- Création et sélection de la base de données
CREATE DATABASE IF NOT EXISTS to_do_list 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE to_do_list ;

-- Table utilisateur
CREATE TABLE utilisateur (
    id INT AUTO_INCREMENT PRIMARY KEY,
    identifiant VARCHAR(100) NOT NULL UNIQUE,
    mdp_hash VARCHAR(255) NOT NULL,
    date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Table liste
CREATE TABLE liste (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    utilisateur_id INT NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_liste_utilisateur 
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id)
        ON DELETE CASCADE
);

-- Table tache
CREATE TABLE tache (
    id INT AUTO_INCREMENT PRIMARY KEY,
    liste_id INT NOT NULL,
    titre VARCHAR(255) NOT NULL,
    description TEXT NULL,
    priorite ENUM('basse', 'moyenne', 'haute') NOT NULL DEFAULT 'moyenne',
    statut ENUM('a_faire', 'en_cours', 'terminee') NOT NULL DEFAULT 'a_faire',
    echeance DATE NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tache_liste 
        FOREIGN KEY (liste_id) REFERENCES liste(id)
        ON DELETE CASCADE
);
