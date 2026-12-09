CREATE DATABASE IF NOT EXISTS expensecloud
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE expensecloud;

CREATE TABLE IF NOT EXISTS utilisateurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,
  role ENUM('employe','responsable','directeur','admin') NOT NULL DEFAULT 'employe',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS depenses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NOT NULL,
  categorie_id INT NOT NULL,
  montant DECIMAL(10,2) NOT NULL,
  date_depense DATE NOT NULL,
  description VARCHAR(255),
  justificatif VARCHAR(255) NULL,
  statut ENUM('en_attente','validee','refusee') NOT NULL DEFAULT 'en_attente',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),
  FOREIGN KEY (categorie_id) REFERENCES categories(id)
);

CREATE TABLE IF NOT EXISTS budgets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  categorie_id INT NOT NULL,
  montant_max DECIMAL(10,2) NOT NULL,
  mois TINYINT NOT NULL,
  annee SMALLINT NOT NULL,
  FOREIGN KEY (categorie_id) REFERENCES categories(id)
);

INSERT IGNORE INTO categories (nom) VALUES
  ('Transport'), ('Restauration'), ('Fournitures'), ('Hébergement'), ('Autre');
