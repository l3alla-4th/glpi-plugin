<?php
echo "Test de connexion à la base de données...\n";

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
    
    echo "✅ Connexion à la base de données réussie\n";
    
    // Vérifier si la table existe
    $result = $mysqli->query("SHOW TABLES LIKE 'glpi_plugin_itstats_sla_delays'");
    if ($result && $result->num_rows > 0) {
        echo "✅ Table glpi_plugin_itstats_sla_delays existe\n";
        
        // Vérifier les données actuelles
        $result = $mysqli->query("SELECT * FROM glpi_plugin_itstats_sla_delays");
        if ($result && $result->num_rows > 0) {
            $data = $result->fetch_assoc();
            echo "📊 Données actuelles:\n";
            echo "  - incident_delay: {$data['incident_delay']}\n";
            echo "  - assistance_delay: {$data['assistance_delay']}\n";
            echo "  - evolution_delay: {$data['evolution_delay']}\n";
        } else {
            echo "⚠️  Aucune donnée dans la table\n";
        }
    } else {
        echo "❌ Table glpi_plugin_itstats_sla_delays n'existe pas\n";
    }
    
    $mysqli->close();
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
?> 