-- ============================================================
-- P.PALMAIRE - Base de données Gestion de Pointage Palmaire
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+01:00";

CREATE DATABASE IF NOT EXISTS `p_palmaire` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `p_palmaire`;

-- -------------------------------------------------------
-- Table: utilisateurs
-- -------------------------------------------------------
CREATE TABLE `utilisateurs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL UNIQUE,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` enum('admin','rh') NOT NULL DEFAULT 'rh',
  `statut` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Table: departements
-- -------------------------------------------------------
CREATE TABLE `departements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Table: employes
-- -------------------------------------------------------
CREATE TABLE `employes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `matricule` varchar(50) NOT NULL UNIQUE,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `departement` varchar(100) NOT NULL,
  `poste` varchar(100) NOT NULL,
  `date_embauche` date NOT NULL,
  `biometric_id` varchar(100) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `statut` enum('actif','inactif') NOT NULL DEFAULT 'actif',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Table: horaires
-- -------------------------------------------------------
CREATE TABLE `horaires` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `heure_debut` time NOT NULL,
  `heure_fin` time NOT NULL,
  `tolerance_retard` int(11) NOT NULL DEFAULT 15 COMMENT 'Minutes de tolérance',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Table: pointages
-- -------------------------------------------------------
CREATE TABLE `pointages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employe_id` int(11) NOT NULL,
  `date_pointage` date NOT NULL,
  `heure_pointage` time NOT NULL,
  `type` enum('entree','sortie','pause_debut','pause_fin') NOT NULL,
  `source` enum('biometrique','manuel') NOT NULL DEFAULT 'biometrique',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_pointage_employe` (`employe_id`),
  CONSTRAINT `fk_pointage_employe` FOREIGN KEY (`employe_id`) REFERENCES `employes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Table: absences
-- -------------------------------------------------------
CREATE TABLE `absences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employe_id` int(11) NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `motif` text NOT NULL,
  `justification` text DEFAULT NULL,
  `statut` enum('en_attente','justifiee','non_justifiee') NOT NULL DEFAULT 'en_attente',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_absence_employe` (`employe_id`),
  CONSTRAINT `fk_absence_employe` FOREIGN KEY (`employe_id`) REFERENCES `employes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Table: journal_actions
-- -------------------------------------------------------
CREATE TABLE `journal_actions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `utilisateur_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- DONNÉES DE DÉMONSTRATION
-- ============================================================

-- Utilisateurs (mots de passe : admin123 / rh123)
INSERT INTO `utilisateurs` (`nom`, `email`, `mot_de_passe`, `role`) VALUES
('Administrateur', 'admin@palmaire.com', '$2y$10$d8GeA6/yEI4VMX7htcsHOeH.oxt.0mc1W7rCoqi3RbHeq6WLvQ71C', 'admin'),
('Responsable RH', 'rh@palmaire.com', '$2y$10$WDO6Db.XGT10x9nxa76rPeWzFyxwjvG5Z8w/V0Qgwy2i4kFqK7AtO', 'rh');

-- Horaires
INSERT INTO `horaires` (`nom`, `heure_debut`, `heure_fin`, `tolerance_retard`) VALUES
('Horaire Standard', '08:30:00', '17:30:00', 15),
('Horaire Matinal', '07:00:00', '15:00:00', 10),
('Horaire Posté', '14:00:00', '22:00:00', 20);

-- Employés
INSERT INTO `employes` (`matricule`, `nom`, `prenom`, `departement`, `poste`, `date_embauche`, `biometric_id`, `telephone`, `email`, `statut`) VALUES
('EMP001', 'Benali', 'Ahmed', 'Informatique', 'Développeur Senior', '2020-03-15', 'BIO001', '0612345678', 'ahmed.benali@entreprise.ma', 'actif'),
('EMP002', 'Elhaddad', 'Fatima', 'Ressources Humaines', 'Chargée RH', '2019-06-01', 'BIO002', '0623456789', 'fatima.elhaddad@entreprise.ma', 'actif'),
('EMP003', 'Chakir', 'Youssef', 'Comptabilité', 'Comptable', '2021-01-10', 'BIO003', '0634567890', 'youssef.chakir@entreprise.ma', 'actif'),
('EMP004', 'Moussaoui', 'Sanae', 'Marketing', 'Chargée Marketing', '2022-04-05', 'BIO004', '0645678901', 'sanae.moussaoui@entreprise.ma', 'actif'),
('EMP005', 'Tazi', 'Karim', 'Informatique', 'Administrateur Système', '2018-09-20', 'BIO005', '0656789012', 'karim.tazi@entreprise.ma', 'actif'),
('EMP006', 'Sabri', 'Nadia', 'Direction', 'Assistante de Direction', '2017-11-30', 'BIO006', '0667890123', 'nadia.sabri@entreprise.ma', 'actif'),
('EMP007', 'Ouali', 'Hassan', 'Logistique', 'Responsable Logistique', '2020-07-15', 'BIO007', '0678901234', 'hassan.ouali@entreprise.ma', 'actif'),
('EMP008', 'Benmoussa', 'Laila', 'Informatique', 'UI/UX Designer', '2023-02-01', NULL, '0689012345', 'laila.benmoussa@entreprise.ma', 'inactif');

-- Pointages (données de la semaine courante)
INSERT INTO `pointages` (`employe_id`, `date_pointage`, `heure_pointage`, `type`, `source`) VALUES
(1, CURDATE(), '08:35:00', 'entree', 'biometrique'),
(1, CURDATE(), '17:45:00', 'sortie', 'biometrique'),
(2, CURDATE(), '08:28:00', 'entree', 'biometrique'),
(2, CURDATE(), '17:30:00', 'sortie', 'biometrique'),
(3, CURDATE(), '09:15:00', 'entree', 'biometrique'),
(3, CURDATE(), '17:30:00', 'sortie', 'biometrique'),
(4, CURDATE(), '08:45:00', 'entree', 'biometrique'),
(5, CURDATE(), '08:20:00', 'entree', 'biometrique'),
(5, CURDATE(), '17:30:00', 'sortie', 'biometrique'),
(6, CURDATE(), '08:30:00', 'entree', 'biometrique'),
(7, CURDATE(), '10:00:00', 'entree', 'biometrique'),
-- Veille
(1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:32:00', 'entree', 'biometrique'),
(1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '17:30:00', 'sortie', 'biometrique'),
(2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:45:00', 'entree', 'biometrique'),
(2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '17:30:00', 'sortie', 'biometrique'),
(3, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:30:00', 'entree', 'biometrique'),
(4, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:30:00', 'entree', 'biometrique'),
(5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:30:00', 'entree', 'biometrique'),
(6, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:30:00', 'entree', 'biometrique');

-- Absences
INSERT INTO `absences` (`employe_id`, `date_debut`, `date_fin`, `motif`, `justification`, `statut`) VALUES
(7, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Maladie', 'Certificat médical fourni', 'justifiee'),
(8, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'Congé annuel', NULL, 'en_attente'),
(4, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'Absence injustifiée', NULL, 'non_justifiee');
