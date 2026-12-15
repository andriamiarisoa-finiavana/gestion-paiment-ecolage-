-- ============================================================
-- IS-INFO Écolage Nexus — Schéma MySQL
-- Charset utf8mb4 | Tarif = niveau uniquement (conforme maquette)
-- ============================================================

CREATE DATABASE IF NOT EXISTS gestion_ecolage
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE gestion_ecolage;

-- Année universitaire (en cours = date du jour entre debut et fin)
CREATE TABLE IF NOT EXISTS annee_universitaire (
  id_annee   INT AUTO_INCREMENT PRIMARY KEY,
  libelle    VARCHAR(20)  NOT NULL UNIQUE,
  date_debut DATE         NOT NULL,
  date_fin   DATE         NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Niveau (1ère, 2ème, 3ème Année…)
CREATE TABLE IF NOT EXISTS niveau (
  id_niveau INT AUTO_INCREMENT PRIMARY KEY,
  libelle   VARCHAR(50) NOT NULL UNIQUE,
  ordre     INT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Filière (référentiel, sans incidence sur le tarif)
CREATE TABLE IF NOT EXISTS filiere (
  id_filiere   INT AUTO_INCREMENT PRIMARY KEY,
  nom_filiere  VARCHAR(120) NOT NULL,
  code_filiere VARCHAR(20)  NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tarif mensuel = niveau uniquement
CREATE TABLE IF NOT EXISTS tarif (
  id_tarif        INT AUTO_INCREMENT PRIMARY KEY,
  niveau_id       INT            NOT NULL UNIQUE,
  montant_mensuel DECIMAL(12,2)  NOT NULL,
  CONSTRAINT fk_tarif_niveau FOREIGN KEY (niveau_id) REFERENCES niveau(id_niveau)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Étudiant
CREATE TABLE IF NOT EXISTS etudiant (
  id_etudiant    INT AUTO_INCREMENT PRIMARY KEY,
  matricule      VARCHAR(20)  NOT NULL UNIQUE,
  nom            VARCHAR(100) NOT NULL,
  prenom         VARCHAR(100) NOT NULL,
  sexe           VARCHAR(20)  NULL,
  date_naissance DATE         NULL,
  telephone      VARCHAR(30)  NULL,
  email          VARCHAR(120) NULL,
  adresse        VARCHAR(255) NULL,
  created_at     DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inscription (étudiant × année + filière + niveau)
CREATE TABLE IF NOT EXISTS inscription (
  id_inscription         INT AUTO_INCREMENT PRIMARY KEY,
  etudiant_id            INT NOT NULL,
  annee_universitaire_id INT NOT NULL,
  filiere_id             INT NOT NULL,
  niveau_id              INT NOT NULL,
  code_classe             VARCHAR(20) NULL,
  statut                 ENUM('en cours','abandonné') NOT NULL DEFAULT 'en cours',
  created_at             DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_insc_etudiant FOREIGN KEY (etudiant_id) REFERENCES etudiant(id_etudiant)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_insc_annee FOREIGN KEY (annee_universitaire_id) REFERENCES annee_universitaire(id_annee)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_insc_filiere FOREIGN KEY (filiere_id) REFERENCES filiere(id_filiere)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_insc_niveau FOREIGN KEY (niveau_id) REFERENCES niveau(id_niveau)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT uq_inscription_etudiant_annee UNIQUE (etudiant_id, annee_universitaire_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Paiement (espèces uniquement)
CREATE TABLE IF NOT EXISTS paiement (
  id_paiement    INT AUTO_INCREMENT PRIMARY KEY,
  inscription_id INT            NOT NULL,
  date_paiement  DATE           NOT NULL,
  montant_total  DECIMAL(12,2)  NOT NULL,
  droit_inscription DECIMAL(12,2) NOT NULL DEFAULT 0,
  frais_generaux DECIMAL(12,2) NOT NULL DEFAULT 0,
  mode_paiement  VARCHAR(30)    NOT NULL DEFAULT 'espèces',
  numero_recu    VARCHAR(30)    NULL UNIQUE,
  created_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_paiement_inscription FOREIGN KEY (inscription_id) REFERENCES inscription(id_inscription)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mois couverts par un paiement
CREATE TABLE IF NOT EXISTS mois_paye (
  id_mois_paye INT AUTO_INCREMENT PRIMARY KEY,
  paiement_id  INT NOT NULL,
  mois         INT NOT NULL,
  annee        INT NOT NULL,
  CONSTRAINT fk_mois_paiement FOREIGN KEY (paiement_id) REFERENCES paiement(id_paiement)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT uq_mois_paye UNIQUE (paiement_id, mois, annee),
  CONSTRAINT chk_mois CHECK (mois BETWEEN 1 AND 12)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Utilisateur (responsable unique)
CREATE TABLE IF NOT EXISTS utilisateur (
  id_utilisateur  INT AUTO_INCREMENT PRIMARY KEY,
  nom_utilisateur VARCHAR(80)  NOT NULL UNIQUE,
  mot_de_passe    VARCHAR(255) NOT NULL,
  role            VARCHAR(50)  NOT NULL DEFAULT 'responsable'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Journal des activités (traçabilité)
CREATE TABLE IF NOT EXISTS journal (
  id_journal  INT AUTO_INCREMENT PRIMARY KEY,
  date_heure  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  action      VARCHAR(50)  NOT NULL,
  objet       VARCHAR(200) NOT NULL,
  detail      TEXT         NULL,
  utilisateur VARCHAR(80)  NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Paramètres applicatifs (clé/valeur)
CREATE TABLE IF NOT EXISTS parametre (
  cle   VARCHAR(80)  PRIMARY KEY,
  valeur VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Index
CREATE INDEX idx_inscription_statut ON inscription(statut);
CREATE INDEX idx_paiement_date ON paiement(date_paiement);
CREATE INDEX idx_mois_paye_ma ON mois_paye(mois, annee);
CREATE INDEX idx_etudiant_nom ON etudiant(nom, prenom);
CREATE INDEX idx_journal_date ON journal(date_heure);
