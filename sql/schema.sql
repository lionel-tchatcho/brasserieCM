-- =====================================================================
-- BRASSERIE — Schéma de base de données
-- Espace employé : projets, tâches, attributions
-- =====================================================================

CREATE DATABASE IF NOT EXISTS brasserie
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE brasserie;

-- ---------------------------------------------------------------------
-- Table : employes
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS employes (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom            VARCHAR(100)  NOT NULL,
    prenom         VARCHAR(100)  NOT NULL,
    email          VARCHAR(150)  NOT NULL,
    mot_de_passe   VARCHAR(255)  NOT NULL,   -- hash via password_hash()
    poste          VARCHAR(100)  DEFAULT NULL,
    date_creation  DATETIME      DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_employes_email (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Table : projets
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS projets (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom            VARCHAR(150)  NOT NULL,
    client         VARCHAR(150)  DEFAULT NULL,
    description    TEXT,
    statut         ENUM('a-demarrer','en-cours','termine') NOT NULL DEFAULT 'a-demarrer',
    avancement     TINYINT UNSIGNED NOT NULL DEFAULT 0,     -- 0 à 100
    date_echeance  DATE          DEFAULT NULL,
    date_creation  DATETIME      DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Table pivot : projet_employe
-- Un projet peut avoir plusieurs employés, un employé plusieurs projets
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS projet_employe (
    projet_id      INT UNSIGNED NOT NULL,
    employe_id     INT UNSIGNED NOT NULL,
    role_projet    VARCHAR(100) DEFAULT NULL,   -- ex: "Chef de production"
    PRIMARY KEY (projet_id, employe_id),
    CONSTRAINT fk_pe_projet  FOREIGN KEY (projet_id)  REFERENCES projets(id)  ON DELETE CASCADE,
    CONSTRAINT fk_pe_employe FOREIGN KEY (employe_id) REFERENCES employes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Table : taches
-- Chaque tâche appartient à un projet et est attribuée à un employé
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS taches (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    projet_id      INT UNSIGNED NOT NULL,
    employe_id     INT UNSIGNED NOT NULL,
    titre          VARCHAR(200) NOT NULL,
    description    TEXT,
    priorite       ENUM('basse','moyenne','haute') NOT NULL DEFAULT 'moyenne',
    fait           TINYINT(1)   NOT NULL DEFAULT 0,
    date_echeance  DATE         DEFAULT NULL,
    date_creation  DATETIME     DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_taches_projet  FOREIGN KEY (projet_id)  REFERENCES projets(id)  ON DELETE CASCADE,
    CONSTRAINT fk_taches_employe FOREIGN KEY (employe_id) REFERENCES employes(id) ON DELETE CASCADE,
    INDEX idx_taches_employe (employe_id),
    INDEX idx_taches_projet (projet_id)
) ENGINE=InnoDB;
