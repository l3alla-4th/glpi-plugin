<?php
include_once('../../../../inc/includes.php');

// Vérifier les permissions
Session::checkLoginUser();

// Récupérer les paramètres
$technician = $_GET['technician'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

if (empty($technician)) {
    http_response_code(400);
    echo json_encode(['error' => 'Technician name is required']);
    exit;
}

try {
    // Récupérer les tickets SLA dépassés
    $tickets = PluginItstatsStats::getTechnicianSLAExceededTickets($technician, $start_date, $end_date);
    
    // Retourner les données en JSON
    header('Content-Type: application/json');
    echo json_encode($tickets);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?> 