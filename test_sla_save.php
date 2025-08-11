<?php
// Test de sauvegarde SLA
echo "Test de sauvegarde SLA...\n";

// Configuration de la base de données
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'glpi';

try {
    // Connexion à la base de données
    $mysqli = new mysqli($host, $username, $password, $database);
    
    if ($mysqli->connect_error) {
        echo "❌ Erreur de connexion: " . $mysqli->connect_error . "\n";
        exit;
    }
    
    echo "✅ Connexion réussie\n";
    
    // Vérifier si la table existe
    $result = $mysqli->query("SHOW TABLES LIKE 'glpi_plugin_itstats_sla_delays'");
    if (!$result || $result->num_rows == 0) {
        echo "❌ Table n'existe pas\n";
        exit;
    }
    
    echo "✅ Table existe\n";
    
    // Test de mise à jour
    $incident = 3;
    $assistance = 7;
    $evolution = 12;
    
    $stmt = $mysqli->prepare("UPDATE glpi_plugin_itstats_sla_delays SET incident_delay = ?, assistance_delay = ?, evolution_delay = ?, updated_at = NOW()");
    $stmt->bind_param("iii", $incident, $assistance, $evolution);
    
    if ($stmt->execute()) {
        echo "✅ Mise à jour réussie\n";
        
        // Vérifier les nouvelles données
        $result = $mysqli->query("SELECT * FROM glpi_plugin_itstats_sla_delays");
        $data = $result->fetch_assoc();
        echo "📊 Nouvelles données:\n";
        echo "  - incident_delay: {$data['incident_delay']}\n";
        echo "  - assistance_delay: {$data['assistance_delay']}\n";
        echo "  - evolution_delay: {$data['evolution_delay']}\n";
    } else {
        echo "❌ Échec de la mise à jour: " . $mysqli->error . "\n";
    }
    
    $mysqli->close();
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
?> 