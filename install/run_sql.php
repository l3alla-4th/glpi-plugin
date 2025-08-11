<?php
/**
 * Simple script to run SQL queries and create the ticket subtypes table only
 * Access via: /glpi/plugins/itstats/install/run_sql.php
 */

include_once('../../inc/includes.php');

// Vérifier les permissions
Session::checkLoginUser();

echo "<h2>Création de la table des sous-types de tickets</h2>";

try {
    global $DB;
    
    // Créer la table des sous-types de tickets
    echo "<h3>1. Création de la table glpi_plugin_itstats_ticket_subtypes</h3>";
    $sql = "CREATE TABLE IF NOT EXISTS `glpi_plugin_itstats_ticket_subtypes` (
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
    
    $result = $DB->query($sql);
    if ($result) {
        echo "✅ Table glpi_plugin_itstats_ticket_subtypes créée avec succès<br>";
    } else {
        echo "❌ Erreur lors de la création de la table<br>";
    }
    
    // Créer l'index pour les statistiques
    echo "<h3>2. Création de l'index pour les statistiques</h3>";
    $sql_index = "CREATE INDEX IF NOT EXISTS `idx_stats_query` ON `glpi_plugin_itstats_ticket_subtypes` 
                  (`category_type`, `ticket_type`, `status`, `opening_date`, `resolution_date`)";
    
    $result_index = $DB->query($sql_index);
    if ($result_index) {
        echo "✅ Index de statistiques créé avec succès<br>";
    } else {
        echo "❌ Erreur lors de la création de l'index<br>";
    }
    
    // Vérification finale
    echo "<h3>3. Vérification de la table créée</h3>";
    $check_result = $DB->query("SHOW TABLES LIKE 'glpi_plugin_itstats_ticket_subtypes'");
    if ($DB->numrows($check_result) > 0) {
        echo "✅ Table <strong>glpi_plugin_itstats_ticket_subtypes</strong> existe dans la base de données<br>";
    } else {
        echo "❌ Table <strong>glpi_plugin_itstats_ticket_subtypes</strong> n'existe pas<br>";
    }
    
    echo "<br><h3>🎉 Table créée avec succès !</h3>";
    echo "<p>La table des sous-types de tickets a été créée. Vous pouvez maintenant :</p>";
    echo "<ul>";
    echo "<li><a href='../ajax/test_ticket_subtypes.php'>Tester les fonctionnalités</a></li>";
    echo "<li><a href='../front/stats.php'>Accéder aux statistiques</a></li>";
    echo "<li><a href='http://localhost/phpmyadmin/index.php?route=/database/structure&db=glpi'>Vérifier dans phpMyAdmin</a></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "❌ Erreur : " . $e->getMessage();
    echo "<br><br>Détails de l'erreur :<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<br><br><a href='../../'>Retour à GLPI</a>";
?> 