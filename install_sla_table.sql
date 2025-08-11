-- Création de la table pour les délais SLA
CREATE TABLE IF NOT EXISTS `glpi_plugin_itstats_sla_delays` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `incident_delay` int(11) NOT NULL DEFAULT 1,
    `assistance_delay` int(11) NOT NULL DEFAULT 5,
    `evolution_delay` int(11) NOT NULL DEFAULT 15,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertion des données par défaut si la table est vide
INSERT INTO `glpi_plugin_itstats_sla_delays` (`incident_delay`, `assistance_delay`, `evolution_delay`)
SELECT 1, 5, 15
WHERE NOT EXISTS (SELECT 1 FROM `glpi_plugin_itstats_sla_delays`); 