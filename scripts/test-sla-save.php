<?php
/**
 * Test SLA Save - Vérifier le problème de sauvegarde
 */

// Include GLPI
include ('../../../inc/includes.php');

echo "<h2>🔍 Test Sauvegarde Délais SLA</h2>";

// Check if user is logged in
if (!Session::getLoginUserID()) {
    echo "❌ Aucun utilisateur connecté<br>";
    exit;
}

echo "✅ Utilisateur connecté: " . Session::getLoginUserID() . "<br>";
echo "👤 Nom: " . $_SESSION['glpiname'] . "<br>";

// Test 1: Vérifier si la classe PluginItstatsStats existe
echo "<h3>🧪 Test 1: Vérification de la classe</h3>";
if (class_exists('PluginItstatsStats')) {
    echo "✅ Classe PluginItstatsStats existe<br>";
} else {
    echo "❌ Classe PluginItstatsStats N'existe PAS<br>";
    echo "🔍 Vérifions les fichiers disponibles:<br>";
    
    $inc_dir = PLUGIN_ITSTATS_DIR . "/inc/";
    if (is_dir($inc_dir)) {
        $files = scandir($inc_dir);
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'php') {
                echo "- " . $file . "<br>";
            }
        }
    } else {
        echo "❌ Dossier inc/ n'existe pas<br>";
    }
}

// Test 2: Vérifier la méthode saveSLADelays
echo "<h3>🧪 Test 2: Vérification de la méthode saveSLADelays</h3>";
if (class_exists('PluginItstatsStats') && method_exists('PluginItstatsStats', 'saveSLADelays')) {
    echo "✅ Méthode saveSLADelays existe<br>";
} else {
    echo "❌ Méthode saveSLADelays N'existe PAS<br>";
}

// Test 3: Vérifier la méthode getSLADelays
echo "<h3>🧪 Test 3: Vérification de la méthode getSLADelays</h3>";
if (class_exists('PluginItstatsStats') && method_exists('PluginItstatsStats', 'getSLADelays')) {
    echo "✅ Méthode getSLADelays existe<br>";
} else {
    echo "❌ Méthode getSLADelays N'existe PAS<br>";
}

// Test 4: Vérifier la table de base de données
echo "<h3>🧪 Test 4: Vérification de la table</h3>";
global $DB;

$table_name = 'glpi_plugin_itstats_sla_delays';
$query = "SHOW TABLES LIKE '$table_name'";
$result = $DB->query($query);

if ($result && $DB->numrows($result) > 0) {
    echo "✅ Table $table_name existe<br>";
    
    // Vérifier la structure
    $structure_query = "DESCRIBE $table_name";
    $structure_result = $DB->query($structure_query);
    
    if ($structure_result) {
        echo "📋 Structure de la table:<br>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Champ</th><th>Type</th><th>Null</th><th>Clé</th><th>Défaut</th></tr>";
        while ($row = $DB->fetchAssoc($structure_result)) {
            echo "<tr>";
            echo "<td>" . $row['Field'] . "</td>";
            echo "<td>" . $row['Type'] . "</td>";
            echo "<td>" . $row['Null'] . "</td>";
            echo "<td>" . $row['Key'] . "</td>";
            echo "<td>" . $row['Default'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} else {
    echo "❌ Table $table_name N'existe PAS<br>";
}

// Test 5: Vérifier les données actuelles
echo "<h3>🧪 Test 5: Données actuelles</h3>";
$data_query = "SELECT * FROM $table_name";
$data_result = $DB->query($data_query);

if ($data_result && $DB->numrows($data_result) > 0) {
    echo "📊 Données actuelles dans la table:<br>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Incident</th><th>Assistance</th><th>Evolution</th><th>Date</th></tr>";
    while ($row = $DB->fetchAssoc($data_result)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['incident'] . "</td>";
        echo "<td>" . $row['assistance'] . "</td>";
        echo "<td>" . $row['evolution'] . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "📭 Aucune donnée dans la table<br>";
}

// Test 6: Test de sauvegarde directe
echo "<h3>🧪 Test 6: Test de sauvegarde directe</h3>";
if (class_exists('PluginItstatsStats') && method_exists('PluginItstatsStats', 'saveSLADelays')) {
    try {
        $test_result = PluginItstatsStats::saveSLADelays(10, 20, 30);
        echo "✅ Test de sauvegarde réussi:<br>";
        echo "<pre>" . print_r($test_result, true) . "</pre>";
    } catch (Exception $e) {
        echo "❌ Erreur lors du test de sauvegarde: " . $e->getMessage() . "<br>";
    }
} else {
    echo "❌ Impossible de tester la sauvegarde - classe ou méthode manquante<br>";
}

// Test 7: Test de récupération directe
echo "<h3>🧪 Test 7: Test de récupération directe</h3>";
if (class_exists('PluginItstatsStats') && method_exists('PluginItstatsStats', 'getSLADelays')) {
    try {
        $test_data = PluginItstatsStats::getSLADelays();
        echo "✅ Test de récupération réussi:<br>";
        echo "<pre>" . print_r($test_data, true) . "</pre>";
    } catch (Exception $e) {
        echo "❌ Erreur lors du test de récupération: " . $e->getMessage() . "<br>";
    }
} else {
    echo "❌ Impossible de tester la récupération - classe ou méthode manquante<br>";
}

echo "<hr>";
echo "<h3>🔧 Recommandations:</h3>";
echo "1. Vérifiez que la classe PluginItstatsStats existe et a les bonnes méthodes<br>";
echo "2. Vérifiez que la table glpi_plugin_itstats_sla_delays existe<br>";
echo "3. Vérifiez que les méthodes saveSLADelays et getSLADelays fonctionnent<br>";
echo "4. Vérifiez les logs d'erreur PHP et GLPI<br>";

echo "<br><a href='../front/stats.php'>← Retour au dashboard</a>";
?> 