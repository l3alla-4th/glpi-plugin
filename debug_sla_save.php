<?php
// Test simple de la sauvegarde SLA
echo "Test de sauvegarde SLA...\n";

// Simuler les données POST
$_POST['incident'] = 3;
$_POST['assistance'] = 7;
$_POST['evolution'] = 12;

// Inclure le fichier de sauvegarde
include 'ajax/simple_save_sla.php';
?> 