<?php
// Configuration de la base de données
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'glpi';

try {
    // Connexion à la base de données
    $mysqli = new mysqli($host, $username, $password, $database);
    
    if ($mysqli->connect_error) {
        throw new Exception("Erreur de connexion: " . $mysqli->connect_error);
    }
    
    echo "✅ Connexion à la base de données réussie\n";
    
    // Vérifier si la table existe
    $result = $mysqli->query("SHOW TABLES LIKE 'glpi_plugin_itstats_sla_delays'");
    if ($result->num_rows > 0) {
        echo "✅ Table glpi_plugin_itstats_sla_delays existe\n";
        
        // Vérifier la structure
        $result = $mysqli->query("DESCRIBE glpi_plugin_itstats_sla_delays");
        echo "📋 Structure de la table:\n";
        while ($row = $result->fetch_assoc()) {
            echo "  - {$row['Field']}: {$row['Type']}\n";
        }
        
        // Vérifier les données actuelles
        $result = $mysqli->query("SELECT * FROM glpi_plugin_itstats_sla_delays");
        if ($result->num_rows > 0) {
            $data = $result->fetch_assoc();
            echo "📊 Données actuelles:\n";
            echo "  - incident_delay: {$data['incident_delay']}\n";
            echo "  - assistance_delay: {$data['assistance_delay']}\n";
            echo "  - evolution_delay: {$data['evolution_delay']}\n";
        } else {
            echo "⚠️  Aucune donnée dans la table\n";
        }
        
        // Test de mise à jour
        echo "\n🧪 Test de mise à jour...\n";
        $stmt = $mysqli->prepare("UPDATE glpi_plugin_itstats_sla_delays SET incident_delay = ?, assistance_delay = ?, evolution_delay = ?, updated_at = NOW()");
        $stmt->bind_param("iii", $incident, $assistance, $evolution);
        $incident = 5;
        $assistance = 10;
        $evolution = 20;
        $result = $stmt->execute();
        
        if ($result) {
            echo "✅ Mise à jour réussie\n";
            
            // Vérifier les nouvelles données
            $result = $mysqli->query("SELECT * FROM glpi_plugin_itstats_sla_delays");
            $data = $result->fetch_assoc();
            echo "📊 Nouvelles données:\n";
            echo "  - incident_delay: {$data['incident_delay']}\n";
            echo "  - assistance_delay: {$data['assistance_delay']}\n";
            echo "  - evolution_delay: {$data['evolution_delay']}\n";
        } else {
            echo "❌ Échec de la mise à jour\n";
        }
        
    } else {
        echo "❌ Table glpi_plugin_itstats_sla_delays n'existe pas\n";
        
        // Créer la table
        echo "🔨 Création de la table...\n";
        $sql = "CREATE TABLE IF NOT EXISTS `glpi_plugin_itstats_sla_delays` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `incident_delay` int(11) NOT NULL DEFAULT 1,
            `assistance_delay` int(11) NOT NULL DEFAULT 5,
            `evolution_delay` int(11) NOT NULL DEFAULT 15,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $result = $mysqli->query($sql);
        if ($result) {
            echo "✅ Table créée\n";
            
            // Insérer des données par défaut
            $stmt = $mysqli->prepare("INSERT INTO glpi_plugin_itstats_sla_delays (incident_delay, assistance_delay, evolution_delay) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $incident, $assistance, $evolution);
            $incident = 1;
            $assistance = 5;
            $evolution = 15;
            $result = $stmt->execute();
            
            if ($result) {
                echo "✅ Données par défaut insérées\n";
            } else {
                echo "❌ Échec de l'insertion des données par défaut\n";
            }
        } else {
            echo "❌ Échec de la création de la table\n";
        }
    }
    
    $mysqli->close();
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
?> 