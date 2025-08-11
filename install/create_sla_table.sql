-- Script pour créer la table des délais SLA
-- À exécuter dans la base de données GLPI

CREATE TABLE IF NOT EXISTS `glpi_plugin_itstats_sla_delays` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `incident_delay` int(11) NOT NULL DEFAULT 1,
    `assistance_delay` int(11) NOT NULL DEFAULT 5,
    `evolution_delay` int(11) NOT NULL DEFAULT 15,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insérer les valeurs par défaut
INSERT INTO `glpi_plugin_itstats_sla_delays` (`incident_delay`, `assistance_delay`, `evolution_delay`) 
VALUES (1, 5, 15) 
ON DUPLICATE KEY UPDATE 
    `incident_delay` = VALUES(`incident_delay`),
    `assistance_delay` = VALUES(`assistance_delay`),
    `evolution_delay` = VALUES(`evolution_delay`);

-- Table pour stocker les tickets avec leurs sous-types pour les statistiques
CREATE TABLE IF NOT EXISTS `glpi_plugin_itstats_ticket_subtypes` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `ticket_id` int(11) NOT NULL,
    `category_type` enum('Infra', 'Applicatif') NOT NULL,
    `subtype` varchar(50) NOT NULL,
    `ticket_type` enum('Incident', 'Demande', 'Information', 'Tâche', 'Projet') NOT NULL,
    `status` int(11) NOT NULL,
    `priority` int(11) NOT NULL,
    `opening_date` datetime NOT NULL,
    `resolution_date` datetime NULL,
    `processing_delay_days` decimal(10,2) NULL,
    `assistance_delay_days` decimal(10,2) NULL,
    `evolution_delay_days` decimal(10,2) NULL,
    `assistance_count` int(11) DEFAULT 0,
    `evolution_count` int(11) DEFAULT 0,
    `technician_id` int(11) NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_ticket` (`ticket_id`),
    KEY `idx_category_type` (`category_type`),
    KEY `idx_subtype` (`subtype`),
    KEY `idx_ticket_type` (`ticket_type`),
    KEY `idx_status` (`status`),
    KEY `idx_opening_date` (`opening_date`),
    KEY `idx_resolution_date` (`resolution_date`),
    KEY `idx_technician` (`technician_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Index pour optimiser les requêtes de statistiques
CREATE INDEX IF NOT EXISTS `idx_stats_query` ON `glpi_plugin_itstats_ticket_subtypes` 
(`category_type`, `ticket_type`, `status`, `opening_date`, `resolution_date`); 