<?php
/**
 * Installation script for the ITStats plugin
 * This script creates the necessary database tables
 */

function plugin_itstats_install() {
    global $DB;
    
    // Create SLA delays table
    $query_sla = "CREATE TABLE IF NOT EXISTS `glpi_plugin_itstats_sla_delays` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `incident_delay` int(11) NOT NULL DEFAULT 1,
        `assistance_delay` int(11) NOT NULL DEFAULT 5,
        `evolution_delay` int(11) NOT NULL DEFAULT 15,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    // Create ticket subtypes table
    $query_subtypes = "CREATE TABLE IF NOT EXISTS `glpi_plugin_itstats_ticket_subtypes` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    // Create index for statistics queries
    $query_index = "CREATE INDEX IF NOT EXISTS `idx_stats_query` ON `glpi_plugin_itstats_ticket_subtypes` 
    (`category_type`, `ticket_type`, `status`, `opening_date`, `resolution_date`)";
    
    try {
        // Execute SLA table creation
        $DB->query($query_sla);
        
        // Insert default SLA values
        $DB->query("INSERT INTO `glpi_plugin_itstats_sla_delays` (`incident_delay`, `assistance_delay`, `evolution_delay`) 
                    VALUES (1, 5, 15) 
                    ON DUPLICATE KEY UPDATE 
                        `incident_delay` = VALUES(`incident_delay`),
                        `assistance_delay` = VALUES(`assistance_delay`),
                        `evolution_delay` = VALUES(`evolution_delay`)");
        
        // Execute subtypes table creation
        $DB->query($query_subtypes);
        
        // Execute index creation
        $DB->query($query_index);
        
        return true;
    } catch (Exception $e) {
        error_log("ITStats plugin installation error: " . $e->getMessage());
        return false;
    }
}

function plugin_itstats_uninstall() {
    global $DB;
    
    try {
        // Drop tables
        $DB->query("DROP TABLE IF EXISTS `glpi_plugin_itstats_ticket_subtypes`");
        $DB->query("DROP TABLE IF EXISTS `glpi_plugin_itstats_sla_delays`");
        
        return true;
    } catch (Exception $e) {
        error_log("ITStats plugin uninstallation error: " . $e->getMessage());
        return false;
    }
}
?> 