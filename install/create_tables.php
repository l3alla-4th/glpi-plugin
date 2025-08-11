<?php
/**
 * Manual script to create the ITStats tables
 * Access via: /glpi/plugins/itstats/install/create_tables.php
 */

include_once('../../inc/includes.php');

// Vérifier les permissions
Session::checkLoginUser();

echo "<h2>Création des tables ITStats</h2>";

try {
    global $DB;
    
    // 1. Créer la table des délais SLA
    echo "<h3>1. Création de la table des délais SLA</h3>";
    $query_sla = "CREATE TABLE IF NOT EXISTS `glpi_plugin_itstats_sla_delays` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `incident_delay` int(11) NOT NULL DEFAULT 1,
        `assistance_delay` int(11) NOT NULL DEFAULT 5,
        `evolution_delay` int(11) NOT NULL DEFAULT 15,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $DB->query($query_sla);
    echo "✅ Table glpi_plugin_itstats_sla_delays créée avec succès<br>";
    
    // 2. Insérer les valeurs par défaut SLA
    $DB->query("INSERT INTO `glpi_plugin_itstats_sla_delays` (`incident_delay`, `assistance_delay`, `evolution_delay`) 
                VALUES (1, 5, 15) 
                ON DUPLICATE KEY UPDATE 
                    `incident_delay` = VALUES(`incident_delay`),
                    `assistance_delay` = VALUES(`assistance_delay`),
                    `evolution_delay` = VALUES(`evolution_delay`)");
    echo "✅ Valeurs par défaut SLA insérées<br><br>";
    
    // 3. Créer la table des sous-types de tickets
    echo "<h3>2. Création de la table des sous-types de tickets</h3>";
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
    
    $DB->query($query_subtypes);
    echo "✅ Table glpi_plugin_itstats_ticket_subtypes créée avec succès<br>";
    
    // 4. Créer l'index pour les requêtes de statistiques
    $query_index = "CREATE INDEX IF NOT EXISTS `idx_stats_query` ON `glpi_plugin_itstats_ticket_subtypes` 
    (`category_type`, `ticket_type`, `status`, `opening_date`, `resolution_date`)";
    
    $DB->query($query_index);
    echo "✅ Index de statistiques créé avec succès<br><br>";
    
    // 5. Vérifier que les tables existent
    echo "<h3>3. Vérification des tables</h3>";
    $tables = ['glpi_plugin_itstats_sla_delays', 'glpi_plugin_itstats_ticket_subtypes'];
    
    foreach ($tables as $table) {
        $result = $DB->query("SHOW TABLES LIKE '$table'");
        if ($DB->numrows($result) > 0) {
            echo "✅ Table $table existe<br>";
        } else {
            echo "❌ Table $table n'existe pas<br>";
        }
    }
    
    // 6. Afficher la structure des tables
    echo "<h3>4. Structure des tables</h3>";
    foreach ($tables as $table) {
        echo "<h4>Structure de $table :</h4>";
        $result = $DB->query("DESCRIBE $table");
        echo "<table border='1' style='border-collapse: collapse; margin-bottom: 20px;'>";
        echo "<tr><th>Champ</th><th>Type</th><th>Null</th><th>Clé</th><th>Défaut</th><th>Extra</th></tr>";
        
        while ($row = $DB->fetchAssoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['Field'] . "</td>";
            echo "<td>" . $row['Type'] . "</td>";
            echo "<td>" . $row['Null'] . "</td>";
            echo "<td>" . $row['Key'] . "</td>";
            echo "<td>" . $row['Default'] . "</td>";
            echo "<td>" . $row['Extra'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<br><h3>✅ Installation terminée avec succès !</h3>";
    echo "<p>Vous pouvez maintenant :</p>";
    echo "<ul>";
    echo "<li><a href='../ajax/test_ticket_subtypes.php'>Tester les fonctionnalités</a></li>";
    echo "<li><a href='../front/stats.php'>Accéder aux statistiques</a></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "❌ Erreur lors de la création des tables : " . $e->getMessage();
    echo "<br><br>Détails de l'erreur :<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<br><br><a href='../../'>Retour à GLPI</a>";
?> 