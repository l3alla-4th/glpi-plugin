<?php
/**
 * Force Plugin Reload - Test de la classe PluginItstatsStats
 */

// Include GLPI
include ('../../../inc/includes.php');

echo "<h2>🔄 Force Plugin Reload - Test PluginItstatsStats</h2>";

// Check if user is logged in
if (!Session::getLoginUserID()) {
    echo "❌ Aucun utilisateur connecté<br>";
    exit;
}

echo "✅ Utilisateur connecté: " . Session::getLoginUserID() . "<br>";

// Test 1: Vérifier si la classe existe après rechargement
echo "<h3>🧪 Test 1: Vérification de la classe après rechargement</h3>";

// Force reload of plugin classes
Plugin::load('itstats', true);

if (class_exists('PluginItstatsStats')) {
    echo "✅ Classe PluginItstatsStats existe après rechargement<br>";
} else {
    echo "❌ Classe PluginItstatsStats N'existe PAS après rechargement<br>";
}

// Test 2: Vérifier les méthodes
echo "<h3>🧪 Test 2: Vérification des méthodes</h3>";
if (class_exists('PluginItstatsStats')) {
    if (method_exists('PluginItstatsStats', 'saveSLADelays')) {
        echo "✅ Méthode saveSLADelays existe<br>";
    } else {
        echo "❌ Méthode saveSLADelays N'existe PAS<br>";
    }
    
    if (method_exists('PluginItstatsStats', 'getSLADelays')) {
        echo "✅ Méthode getSLADelays existe<br>";
    } else {
        echo "❌ Méthode getSLADelays N'existe PAS<br>";
    }
}

// Test 3: Test de sauvegarde directe
echo "<h3>🧪 Test 3: Test de sauvegarde directe</h3>";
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

// Test 4: Test de récupération directe
echo "<h3>🧪 Test 4: Test de récupération directe</h3>";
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

// Test 5: Test AJAX direct
echo "<h3>🧪 Test 5: Test AJAX direct</h3>";
echo "<button onclick='testAjaxSave()' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>Test Sauvegarde AJAX</button>";
echo "<div id='ajaxResult' style='margin-top: 10px; padding: 10px; border: 1px solid #ccc; display: none;'></div>";

echo "<script>
function testAjaxSave() {
    const formData = new FormData();
    formData.append('incident', '25');
    formData.append('assistance', '35');
    formData.append('evolution', '45');
    
    fetch('/glpi/plugins/itstats/ajax/save_sla_delays.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(text => {
        console.log('Raw response:', text);
        try {
            const data = JSON.parse(text);
            document.getElementById('ajaxResult').innerHTML = '<strong>Réponse JSON:</strong><br><pre>' + JSON.stringify(data, null, 2) + '</pre>';
        } catch (e) {
            document.getElementById('ajaxResult').innerHTML = '<strong>Erreur JSON:</strong><br><pre>' + text.substring(0, 500) + '</pre>';
        }
        document.getElementById('ajaxResult').style.display = 'block';
    })
    .catch(error => {
        document.getElementById('ajaxResult').innerHTML = '<strong>Erreur AJAX:</strong><br><pre>' + error.message + '</pre>';
        document.getElementById('ajaxResult').style.display = 'block';
    });
}
</script>";

echo "<hr>";
echo "<h3>🔧 Recommandations:</h3>";
echo "1. Si la classe n'existe pas, redémarrez le plugin dans GLPI<br>";
echo "2. Si les méthodes n'existent pas, vérifiez le fichier stats.class.php<br>";
echo "3. Si l'AJAX ne fonctionne pas, vérifiez les logs d'erreur<br>";

echo "<br><a href='../front/stats.php'>← Retour au dashboard</a>";
?> 