<?php
/**
 * Test script for ticket subtypes functionality
 * Access via: /glpi/plugins/itstats/ajax/test_ticket_subtypes.php
 */

include_once('../../../inc/includes.php');

// Vérifier les permissions
Session::checkLoginUser();

echo "<h2>Test des sous-types de tickets</h2>";

try {
    // 1. Tester la synchronisation des tickets
    echo "<h3>1. Synchronisation des tickets</h3>";
    $synced_count = PluginItstatsStats::syncAllTicketsToSubtypes();
    echo "✅ Tickets synchronisés : $synced_count<br><br>";
    
    // 2. Tester les statistiques détaillées
    echo "<h3>2. Statistiques détaillées</h3>";
    $detailed_stats = PluginItstatsStats::getDetailedTicketStats();
    echo "<pre>";
    print_r($detailed_stats);
    echo "</pre><br>";
    
    // 3. Tester l'insertion d'un ticket de test
    echo "<h3>3. Test d'insertion d'un ticket de test</h3>";
    $test_result = PluginItstatsStats::upsertTicketSubtype(
        999999, // ID de test
        'Infra',
        'infra.nador',
        'Incident',
        1, // Status ouvert
        3, // Priorité moyenne
        '2024-01-01 10:00:00',
        '2024-01-03 15:00:00',
        1 // Technicien de test
    );
    
    if ($test_result) {
        echo "✅ Ticket de test inséré avec succès<br>";
    } else {
        echo "❌ Erreur lors de l'insertion du ticket de test<br>";
    }
    
    // 4. Afficher quelques exemples de données
    echo "<h3>4. Exemples de données dans la table</h3>";
    global $DB;
    $query = "SELECT * FROM glpi_plugin_itstats_ticket_subtypes ORDER BY created_at DESC LIMIT 5";
    $result = $DB->request($query);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Ticket ID</th><th>Catégorie</th><th>Sous-type</th><th>Type</th><th>Status</th><th>Délai (jours)</th></tr>";
    
    foreach ($result as $row) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['ticket_id'] . "</td>";
        echo "<td>" . $row['category_type'] . "</td>";
        echo "<td>" . $row['subtype'] . "</td>";
        echo "<td>" . $row['ticket_type'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "<td>" . ($row['processing_delay_days'] ?? 'N/A') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 5. Statistiques par catégorie
    echo "<h3>5. Statistiques par catégorie</h3>";
    $category_stats = $DB->request("
        SELECT 
            category_type,
            COUNT(*) as total,
            SUM(CASE WHEN ticket_type = 'Incident' THEN 1 ELSE 0 END) as incidents,
            AVG(processing_delay_days) as avg_delay
        FROM glpi_plugin_itstats_ticket_subtypes 
        GROUP BY category_type
    ");
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Catégorie</th><th>Total</th><th>Incidents</th><th>Délai moyen (jours)</th></tr>";
    
    foreach ($category_stats as $row) {
        echo "<tr>";
        echo "<td>" . $row['category_type'] . "</td>";
        echo "<td>" . $row['total'] . "</td>";
        echo "<td>" . $row['incidents'] . "</td>";
        echo "<td>" . round($row['avg_delay'], 2) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "❌ Erreur : " . $e->getMessage();
}

echo "<br><br><a href='../front/stats.php'>Retour aux statistiques</a>";
?> 