<?php
echo "Création de la table SLA...\n";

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
        echo "✅ Table glpi_plugin_itstats_sla_delays existe déjà\n";
    } else {
        echo "🔨 Création de la table...\n";
        
        // Créer la table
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
            echo "✅ Table créée avec succès\n";
        } else {
            echo "❌ Erreur lors de la création: " . $mysqli->error . "\n";
            exit;
        }
    }
    
    // Vérifier s'il y a des données
    $result = $mysqli->query("SELECT COUNT(*) as count FROM glpi_plugin_itstats_sla_delays");
    $count = $result->fetch_assoc()['count'];
    
    if ($count == 0) {
        echo "📝 Insertion des données par défaut...\n";
        
        $stmt = $mysqli->prepare("INSERT INTO glpi_plugin_itstats_sla_delays (incident_delay, assistance_delay, evolution_delay) VALUES (?, ?, ?)");
        $incident = 1;
        $assistance = 5;
        $evolution = 15;
        $stmt->bind_param("iii", $incident, $assistance, $evolution);
        
        if ($stmt->execute()) {
            echo "✅ Données par défaut insérées\n";
        } else {
            echo "❌ Erreur lors de l'insertion: " . $mysqli->error . "\n";
        }
    } else {
        echo "✅ Données déjà présentes dans la table\n";
    }
    
    // Afficher les données actuelles
    $result = $mysqli->query("SELECT * FROM glpi_plugin_itstats_sla_delays");
    $data = $result->fetch_assoc();
    echo "📊 Données actuelles:\n";
    echo "  - incident_delay: {$data['incident_delay']}\n";
    echo "  - assistance_delay: {$data['assistance_delay']}\n";
    echo "  - evolution_delay: {$data['evolution_delay']}\n";
    
    $mysqli->close();
    echo "✅ Opération terminée avec succès\n";
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
?> 