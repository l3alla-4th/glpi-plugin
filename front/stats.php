<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include ('../../../inc/includes.php');

Session::checkRight("plugin_itstats", READ);

// Initialize filter variables BEFORE any HTML output
$filter_start = isset($_GET['from']) ? $_GET['from'] : '';
$filter_end = isset($_GET['to']) ? $_GET['to'] : '';
$resolved_start = isset($_GET['resolved_from']) ? $_GET['resolved_from'] : '';
$resolved_end = isset($_GET['resolved_to']) ? $_GET['resolved_to'] : '';

Html::header(__('IT Statistics Dashboard', 'itstats'), $_SERVER['PHP_SELF'], "assets", "pluginitstats");

echo "<div class='center'>";
echo "<div class='itstats-dashboard-title-wrapper'>";
echo "  <div class='itstats-dashboard-title-card'>";
echo "    <div class='itstats-dashboard-title-accent'></div>";
echo "    <h1 class='itstats-dashboard-title'>".__('IT Team Statistics Dashboard', 'itstats')."</h1>";
echo "  </div>";
echo "</div>";
echo "<p class='center'>".__('Analytics for IT support ticket management', 'itstats')."</p>";
// Enhanced filter card styling (improved)
echo "<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
body, .itstats-filter-card, .itstats-filter-title { font-family: 'Inter', Arial, sans-serif; }
.itstats-filter-bg {
  background: linear-gradient(120deg, #f8fafc 0%, #e9f0fa 100%);
  padding: 40px 0 24px 0;
  margin-bottom: 28px;
  animation: fadeInBg 1.2s cubic-bezier(.4,0,.2,1);
}
@keyframes fadeInBg { from { opacity: 0; } to { opacity: 1; } }
.itstats-filter-card {
  position: relative;
  background: rgba(255,255,255,0.65);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  padding: 32px 32px 18px 32px;
  border: 1.5px solid #e3e6ea;
  border-radius: 22px;
  box-shadow: 0 8px 32px rgba(0,0,0,0.13);
  width: 900px;
  display: flex;
  flex-direction: row;
  align-items: flex-end;
  gap: 48px;
  margin: 0 auto;
  transition: box-shadow 0.25s, border-color 0.25s, background 0.25s;
  overflow: hidden;
  animation: fadeInCard 1.2s cubic-bezier(.4,0,.2,1);
}
@keyframes fadeInCard { from { opacity: 0; transform: translateY(30px);} to { opacity: 1; transform: none; } }
.itstats-filter-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0; height: 7px;
  background: linear-gradient(90deg, #007bff 0%, #20c997 100%);
  border-top-left-radius: 22px;
  border-top-right-radius: 22px;
  z-index: 2;
}
.itstats-filter-card:hover {
  box-shadow: 0 16px 48px rgba(0,123,255,0.18);
  border-color: #b6d4fe;
  background: rgba(255,255,255,0.80);
}
.itstats-filter-col {
  display: flex;
  flex-direction: column;
  gap: 18px;
  min-width: 220px;
}
.itstats-filter-label {
  font-weight: 600;
  color: #495057;
  margin-bottom: 4px;
  letter-spacing: 0.2px;
  font-size: 1.04em;
}
.itstats-filter-input {
  padding: 10px 14px 10px 40px;
  border-radius: 10px;
  border: 1.5px solid #b6c2d1;
  font-size: 1.08em;
  background: rgba(247,250,253,0.85) url('data:image/svg+xml;utf8,<svg fill=\'%236c757d\' height=\'20\' viewBox=\'0 0 24 24\' width=\'20\' xmlns=\'http://www.w3.org/2000/svg\'><path d=\'M7 10V7a5 5 0 0 1 10 0v3M5 21h14a2 2 0 0 0 2-2v-7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2z\'/></svg>') no-repeat 12px center;
  background-size: 20px 20px;
  transition: border-color 0.2s, background 0.2s;
  box-shadow: 0 1px 4px rgba(0,123,255,0.04);
}
.itstats-filter-input:focus {
  border-color: #007bff;
  outline: none;
  background-color: #fff;
}
.itstats-filter-btns {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

/* Popup Styles */
.popup-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    z-index: 1000;
}

.popup-content {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    max-width: 90%;
    max-height: 80%;
    overflow-y: auto;
}

.popup-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #667eea;
}

.popup-title {
    font-size: 1.5em;
    font-weight: bold;
    color: #333;
}

.popup-close {
    background: #dc3545;
    color: white;
    border: none;
    padding: 8px 12px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 1.2em;
}

.popup-close:hover {
    background: #c82333;
}

.sla-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

.sla-table th {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 12px;
    text-align: center;
    font-weight: 600;
}

.sla-table td {
    padding: 10px;
    border: 1px solid #dee2e6;
    text-align: center;
}

.sla-table tr:nth-child(even) {
    background-color: #f8f9fa;
}

.overdue-high {
    background-color: #ffebee !important;
    color: #c62828;
    font-weight: bold;
}

.overdue-medium {
    background-color: #fff3e0 !important;
    color: #ef6c00;
    font-weight: bold;
}

.clickable-row {
    cursor: pointer;
    transition: background-color 0.2s;
}

.clickable-row:hover {
    background-color: #e3f2fd !important;
}
  flex-direction: column;
  gap: 16px;
  align-items: center;
  margin-top: 28px;
}
.itstats-filter-title {
  font-size: 1.22em;
  font-weight: 700;
  color: #007bff;
  margin-bottom: 28px;
  letter-spacing: 0.7px;
  text-align: center;
  width: 100%;
  text-shadow: 0 2px 8px rgba(0,123,255,0.08);
}
.itstats-filter-btns button {
  font-family: 'Inter', Arial, sans-serif;
  font-weight: 700;
  font-size: 1.08em;
  padding: 12px 32px;
  border-radius: 10px;
  border: none;
  box-shadow: 0 2px 12px rgba(0,123,255,0.10);
  transition: background 0.18s, box-shadow 0.18s, color 0.18s;
}
.itstats-filter-btns button[type='submit'] {
  background: linear-gradient(90deg, #007bff 0%, #20c997 100%);
  color: #fff;
}
.itstats-filter-btns button[type='submit']:hover {
  background: linear-gradient(90deg, #0056b3 0%, #138f75 100%);
  box-shadow: 0 4px 18px rgba(0,123,255,0.18);
}
.itstats-filter-btns button[type='button'] {
  background: #f1f3f7;
  color: #007bff;
  border: 1.5px solid #b6d4fe;
}
.itstats-filter-btns button[type='button']:hover {
  background: #e3f0fa;
  color: #20c997;
  border-color: #20c997;
}
/* Added for filter form row layout */
.itstats-filter-form-row {
  display: flex;
  flex-direction: row;
  gap: 90px;
  width: 100%;
  align-items: flex-end;
}
/* Gradient style for toggle buttons to match filter button */
.itstats-filter-btn-gradient {
  background: linear-gradient(90deg, #007bff 0%, #20c997 100%) !important;
  color: #fff !important;
  transition: background 0.18s, box-shadow 0.18s, color 0.18s;
}
.itstats-filter-btn-gradient:hover, .itstats-filter-btn-gradient:focus {
  background: linear-gradient(90deg, #0056b3 0%, #138f75 100%) !important;
  box-shadow: 0 4px 18px rgba(0,123,255,0.18);
  color: #fff !important;
}
/* Inactive toggle button style */
.itstats-filter-btn-inactive {
  background: #fff !important;
  color: #007bff !important;
  border: 2px solid #b6d4fe !important;
  box-shadow: 0 2px 12px rgba(0,123,255,0.04);
}
.itstats-filter-btn-inactive:hover, .itstats-filter-btn-inactive:focus {
  background: #f1f3f7 !important;
  color: #20c997 !important;
  border-color: #20c997 !important;
}
/* Elegant glassmorphism dashboard title style */
.itstats-dashboard-title-wrapper {
  display: flex;
  justify-content: center;
  align-items: center;
  margin-bottom: 18px;
}
.itstats-dashboard-title-card {
  display: flex;
  align-items: center;
  background: rgba(255,255,255,0.65);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  border-radius: 18px;
  box-shadow: 0 6px 32px rgba(0,123,255,0.10);
  padding: 18px 44px 18px 32px;
  position: relative;
}
.itstats-dashboard-title-accent {
  width: 7px;
  height: 48px;
  background: linear-gradient(180deg, #007bff 0%, #20c997 100%);
  border-radius: 6px;
  margin-right: 22px;
  box-shadow: 0 2px 12px rgba(0,123,255,0.10);
}
.itstats-dashboard-title {
  font-size: 2.3em;
  font-weight: 800;
  color: #1a237e;
  letter-spacing: 1.1px;
  text-shadow: 0 2px 12px rgba(32,201,151,0.08), 0 1.5px 0 #fff;
  line-height: 1.1;
  font-family: 'Inter', Arial, sans-serif;
}
@media (max-width: 1000px) {
  .itstats-filter-card {
    flex-direction: column;
    width: 98vw;
    gap: 28px;
    padding: 18px 8px 12px 8px;
  }
  .itstats-filter-col {
    min-width: 0;
    width: 100%;
  }
  .itstats-filter-form-row {
    flex-direction: column;
    gap: 28px;
  }
}
</style>";
// Filter form
 echo "<div class='itstats-filter-bg'>";
 echo "<div class='itstats-filter-card'>";
 echo "<form method='get' class='itstats-filter-form-row'>";
 // Filter by opening date
 echo "<div class='itstats-filter-col'>";
 echo "<label for='from' class='itstats-filter-label'>Date d'ouverture du</label> ";
 echo "<input type='date' id='from' name='from' value='".htmlspecialchars($filter_start ?? '', ENT_QUOTES)."' class='itstats-filter-input'>";
 echo "<label for='to' class='itstats-filter-label'>au</label> ";
 echo "<input type='date' id='to' name='to' value='".htmlspecialchars($filter_end ?? '', ENT_QUOTES)."' class='itstats-filter-input'>";
 echo "</div>";
 // Filter by resolution date
 echo "<div class='itstats-filter-col'>";
 echo "<label for='resolved_from' class='itstats-filter-label'>Date de résolution du</label> ";
 echo "<input type='date' id='resolved_from' name='resolved_from' value='".htmlspecialchars($resolved_start ?? '', ENT_QUOTES)."' class='itstats-filter-input'>";
 echo "<label for='resolved_to' class='itstats-filter-label'>au</label> ";
 echo "<input type='date' id='resolved_to' name='resolved_to' value='".htmlspecialchars($resolved_end ?? '', ENT_QUOTES)."' class='itstats-filter-input'>";
 echo "</div>";
 // Buttons
 echo "<div class='itstats-filter-btns'>";
 echo "<button type='submit'>Filtrer</button>";
 echo "<button type='button' onclick=\"window.location.href='stats.php'\">Réinitialiser</button>";
 echo "</div>";
 echo "</form>";
 echo "</div>";
 echo "</div>";

// Conteneur principal pour tous les boutons avec espacement uniforme
echo "<div style='width: 220px; display: flex; flex-direction: column; align-items: center; gap: 16px;'>";

// Bouton toggle principal
echo "<div id='mainButtonsContainer' style='width: 100%; display: flex; flex-direction: column; align-items: center; gap: 12px;'>";
echo "<button id='toggleChartsBtn' class='itstats-filter-btn-gradient' style='width: 100%; padding: 12px 32px; font-size: 1.08em; border-radius: 10px; border: none; box-shadow: 0 2px 12px rgba(0,123,255,0.10); font-family: Inter, Arial, sans-serif; font-weight: 700; display: flex; align-items: center; gap: 10px;'>Tickets ouverts <span id='toggleArrow' style='display:inline-block; transition: transform 0.2s; font-size:1.2em;'>&#9660;</span></button>";
echo "<button id='toggleClosedBtn' class='itstats-filter-btn-gradient' style='width: 100%; padding: 12px 32px; font-size: 1.08em; border-radius: 10px; border: none; box-shadow: 0 2px 12px rgba(0,123,255,0.10); font-family: Inter, Arial, sans-serif; font-weight: 700; display: flex; align-items: center; gap: 10px;'>Tickets clôturés <span id='closedArrow' style='display:inline-block; font-size:1.2em; transition: transform 0.2s;'>&#9654;</span></button>";
echo "<button id='toggleTableBtn' class='itstats-filter-btn-gradient' style='width: 100%; padding: 12px 32px; font-size: 1.08em; border-radius: 10px; border: none; box-shadow: 0 2px 12px rgba(0,123,255,0.10); font-family: Inter, Arial, sans-serif; font-weight: 700; display: flex; align-items: center; gap: 10px;'>Délais SLA <span id='tableArrow' style='display:inline-block; font-size:1.2em; transition: transform 0.2s;'>&#9654;</span></button>";
echo "</div>";

echo "</div>";

// Ajout du style pour la transition fluide
echo "<style>
.charts-transition {
  max-height: 2000px;
  opacity: 1;
  overflow: hidden;
  transition: max-height 0.5s cubic-bezier(.4,0,.2,1), opacity 0.4s;
}
.charts-transition.closed {
  max-height: 0;
  opacity: 0;
  pointer-events: none;
}
</style>\n";

// Conteneur des graphiques
echo "<div id='chartsContainer' class='charts-transition closed'>";

echo "<script src='https://cdn.jsdelivr.net/npm/chart.js'></script>";

// (1) Place le formulaire juste avant la section Tickets clôturés
// (2) Applique le filtre uniquement aux données de la section Tickets clôturés

// Define filter variables before any usage
// $filter_start = isset($_GET['from']) ? $_GET['from'] : '';
// $filter_end = isset($_GET['to']) ? $_GET['to'] : '';
// $resolved_start = isset($_GET['resolved_from']) ? $_GET['resolved_from'] : '';
// $resolved_end = isset($_GET['resolved_to']) ? $_GET['resolved_to'] : '';

// Get data (tickets ouverts, SANS filtre)
try {
    $statusData = PluginItstatsStats::getTicketsByStatus($filter_start, $filter_end);
            $technicianData = PluginItstatsStats::getTechnicianDetailedStats($filter_start, $filter_end);
    $priorityData = PluginItstatsStats::getTicketsByPriority($filter_start, $filter_end);
    $categoryData = PluginItstatsStats::getTicketsByCategory($filter_start, $filter_end);
    $totalTickets = PluginItstatsStats::getTotalTickets($filter_start, $filter_end);
    $avgDelay = PluginItstatsStats::getAverageProcessingDelay($filter_start, $filter_end);
    $categoryOverTimeData = PluginItstatsStats::getTicketsByCategoryOverTime($filter_start, $filter_end);
    $ticketsByMonth = PluginItstatsStats::getTicketsByMonth($filter_start, $filter_end);
    
    // Initialiser les tableaux avec des valeurs par défaut
    $resolvedTicketsByType = ['Infra' => 0, 'Applicatif' => 0];
    $openTicketsByType = [];
    
    // Récupération des données pour les tableaux avec la nouvelle fonction JOIN
    try {
        $detailedStats = PluginItstatsStats::getDetailedTicketStatsWithJoin($filter_start, $filter_end, $resolved_start, $resolved_end);
        
        // Extraire les données pour les tickets ouverts par type (Incident/Demande)
        $openTicketsByType = [];
        $totalIncidents = 0;
        $totalDemandes = 0;
        
        foreach (['Infra', 'Applicatif'] as $subtype) {
            if (isset($detailedStats['open'][$subtype])) {
                $totalIncidents += $detailedStats['open'][$subtype]['incident_count'];
                $totalDemandes += $detailedStats['open'][$subtype]['demande_count'];
            }
        }
        
        // Créer le tableau pour le graphique Incident/Demande
        if ($totalIncidents > 0) {
            $openTicketsByType[] = [
                'type' => 'Incident',
                'count' => $totalIncidents
            ];
        }
        if ($totalDemandes > 0) {
            $openTicketsByType[] = [
                'type' => 'Demande',
                'count' => $totalDemandes
            ];
        }
        
        // Extraire les données pour les tickets résolus
        $resolvedTicketsByType = [];
        foreach (['Infra', 'Applicatif'] as $subtype) {
            if (isset($detailedStats['closed'][$subtype])) {
                $resolvedTicketsByType[$subtype] = $detailedStats['closed'][$subtype]['total'];
            } else {
                $resolvedTicketsByType[$subtype] = 0;
            }
        }
        
        // Debug: Afficher les données
        error_log("DEBUG - openTicketsByType: " . print_r($openTicketsByType, true));
        error_log("DEBUG - resolvedTicketsByType: " . print_r($resolvedTicketsByType, true));
        
    } catch (Exception $e) {
        // Garder les valeurs par défaut
        error_log("DEBUG - Erreur getDetailedTicketStatsWithJoin: " . $e->getMessage());
        $openTicketsByType = [];
        $resolvedTicketsByType = ['Infra' => 0, 'Applicatif' => 0];
    }
    $ticketsClosedByMonth = PluginItstatsStats::getClosedOrResolvedTicketsByMonth($filter_start, $filter_end, $resolved_start, $resolved_end);
    $closedTicketsByTechnician = PluginItstatsStats::getClosedOrResolvedTicketsByTechnician($filter_start, $filter_end, $resolved_start, $resolved_end);
    // $openTicketsByType est déjà initialisé avec les bonnes clés plus haut
    // Cette ligne est supprimée car elle écrase notre initialisation sécurisée
    $closedTicketsByOpeningMonth = PluginItstatsStats::getClosedTicketsByOpeningMonth($filter_start, $filter_end, $resolved_start, $resolved_end);
    // NOUVEAU : données pour les 4 nouveaux graphiques (tickets résolus ou clôturés)
    $closedTicketsByCategory = PluginItstatsStats::getClosedOrResolvedTicketsByCategory($filter_start, $filter_end, $resolved_start, $resolved_end);
    $closedTicketsByType = PluginItstatsStats::getClosedOrResolvedTicketsByType($filter_start, $filter_end, $resolved_start, $resolved_end);
    $closedTicketsByPriority = PluginItstatsStats::getClosedOrResolvedTicketsByPriority($filter_start, $filter_end, $resolved_start, $resolved_end);
    $closedOrResolvedTicketsByStatus = PluginItstatsStats::getClosedOrResolvedTicketsByStatus($filter_start, $filter_end, $resolved_start, $resolved_end);
    // NOUVEAU : nombre et moyenne délai pour tickets résolus ou clôturés
    $closedOrResolvedCount = PluginItstatsStats::getClosedOrResolvedTicketsCount($filter_start, $filter_end, $resolved_start, $resolved_end);
    $closedOrResolvedAvgDelay = PluginItstatsStats::getClosedOrResolvedAverageProcessingDelay($filter_start, $filter_end, $resolved_start, $resolved_end);
    error_log('DEBUG closedOrResolvedAvgDelay: ' . var_export($closedOrResolvedAvgDelay, true));
} catch (Exception $e) {
    echo "<div style='color: red; padding: 20px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px;'>";
    echo "<strong>Error loading data:</strong> " . $e->getMessage();
    echo "</div>";

Html::footer();
    exit;
}

if (empty($statusData) && empty($technicianData) && empty($priorityData)) {
    echo "<div style='color: #888; margin: 20px 0; font-size: 1.2em;'>Aucun ticket trouvé.</div>";
}

// Affichage du nombre total de tickets et de la moyenne du délai de traitement
echo "<div style='display: flex; justify-content: center; gap: 40px; margin: 30px 0 10px 0;'>";
echo "<div style='background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 18px 32px; font-size: 1.3em; color: #333; box-shadow: 0 2px 4px rgba(0,0,0,0.04);'>";
echo "<strong>Nombre total de tickets :</strong> $totalTickets";
echo "</div>";
echo "<div style='background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 18px 32px; font-size: 1.3em; color: #333; box-shadow: 0 2px 4px rgba(0,0,0,0.04);'>";
if (is_numeric($avgDelay)) {
  echo "<strong>Moyenne du délai de traitement :</strong> " . number_format($avgDelay, 2) . " jours";
} else {
  echo "<strong>Moyenne du délai de traitement :</strong> N/A";
}
echo "</div>";
echo "</div>";

// Regroupe tous les graphiques dans un seul flex-wrap, 3 par ligne
echo "<div style='display: flex; flex-wrap: wrap; gap: 30px; justify-content: center; margin: 30px 0;'>";
// Tickets by Status
    echo "<div style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; width: 300px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin-bottom: 30px;'>";
    echo "<h3 style='color: #495057;'><i class='fas fa-tasks'></i> ".__('Tickets par Status', 'itstats')."</h3>";
    echo "<canvas id='statusChart' width='250' height='200'></canvas>";
    echo "</div>";
// Tickets by Technician
    echo "<div style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; width: 300px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin-bottom: 30px;'>";
    echo "<h3 style='color: #495057;'><i class='fas fa-users'></i> ".__('Tickets par Technicien', 'itstats')."</h3>";
    echo "<canvas id='technicianChart' width='250' height='200'></canvas>";
    echo "</div>";
// Tickets by Priority
    echo "<div style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; width: 300px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin-bottom: 30px;'>";
    echo "<h3 style='color: #495057;'><i class='fas fa-exclamation-triangle'></i> ".__('Tickets par Priorité', 'itstats')."</h3>";
    echo "<canvas id='priorityChart' width='250' height='200'></canvas>";
    echo "</div>";
// Tickets by Category (Pie)
    echo "<div style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; width: 300px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin-bottom: 30px;'>";
    echo "<h3 style='color: #495057;'><i class='fas fa-tags'></i> Tickets par Catégorie</h3>";
    echo "<canvas id='categoryChart' width='250' height='200'></canvas>";
    echo "</div>";
// Tickets ouverts par mois (Line)
    echo "<div style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; width: 300px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin-bottom: 30px;'>";
    echo "<h3 style='color: #495057;'><i class='fas fa-chart-line'></i> Tickets ouverts par mois</h3>";
    echo "<canvas id='ticketsMonthLineChart' width='250' height='200'></canvas>";
    echo "</div>";
// Tickets ouverts par type (Pie)
    echo "<div style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; width: 300px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin-bottom: 30px;'>";
    echo "<h3 style='color: #495057;'><i class='fas fa-pizza-slice'></i> Tickets ouverts par type</h3>";
    echo "<canvas id='openTicketsTypePieChart' width='250' height='200'></canvas>";
    echo "</div>";
echo "</div>";

echo "</div>"; // Fin chartsContainer

// Conteneur spécifique pour les tickets ouverts
echo "<div id='openTicketsContainer' class='charts-transition closed' style='margin-top: 20px;'>";

// Table des tickets ouverts
echo "<div style='background: white; border: 1px solid #dee2e6; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin: 30px 0; overflow: hidden;'>";
echo "<div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 15px; text-align: center;'>";
echo "<h3 style='color: white; margin: 0; font-size: 1.1em;'><i class='fas fa-table'></i> Table des tickets ouverts</h3>";
echo "</div>";
echo "<div style='padding: 20px;'>";
echo "<div style='overflow-x: auto;'>";
echo "<table style='width: 100%; border-collapse: collapse; border: 1px solid #dee2e6;'>";
echo "<thead>";
                echo "<tr>";
                echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>Responsable</th>";
                echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>Ouvert</th>";
                echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>Incident</th>";
                echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>Non renseigne</th>";
                echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>D.assistance</th>";
                echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>D.evolution</th>";
                echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>Projet</th>";
                echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>Ticket plus ancien</th>";
                echo "</tr>";
echo "</thead>";
echo "<tbody>";
// Récupérer les techniciens depuis les données
$technicians = [];
if (isset($technicianData) && is_array($technicianData)) {
    foreach ($technicianData as $tech) {
        if (isset($tech['technician']) && !empty($tech['technician'])) {
            $technicians[] = $tech['technician'];
        }
    }
}

// Si aucun technicien trouvé, afficher un message
if (empty($technicians)) {
    echo "<tr><td colspan='7' style='padding: 12px; border: 1px solid #dee2e6; text-align: center; color: #888;'>Aucun technicien trouvé</td></tr>";
} else {
                        // Afficher chaque technicien avec ses statistiques
                    foreach ($technicians as $index => $technician) {
                        echo "<tr class='clickable-row' onclick='showSLAExceededTickets(\"" . htmlspecialchars($technician, ENT_QUOTES) . "\")'>";
        
        // Trouver les données pour ce technicien spécifique
        $techData = null;
        if (isset($technicianData) && is_array($technicianData)) {
            foreach ($technicianData as $tech) {
                if (isset($tech['technician']) && $tech['technician'] === $technician) {
                    $techData = $tech;
                    break;
                }
            }
        }
        
        for ($col = 1; $col <= 8; $col++) {
            if ($col == 1) {
                echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600;'>" . htmlspecialchars($technician) . "</td>";
            } else {
                // Afficher les statistiques spécifiques au technicien
                if ($col == 2) { // Ouvert
                    $totalTickets = $techData['total_tickets'] ?? 0;
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>" . $totalTickets . "</td>";
                } elseif ($col == 3) { // Incident
                    $incidentCount = $techData['incident_count'] ?? 0;
                    $incidentSlaExceeded = $techData['incident_sla_exceeded'] ?? 0;
                    $displayText = $incidentCount;
                    if ($incidentSlaExceeded > 0) {
                        $displayText .= " (" . $incidentSlaExceeded . ")";
                    }
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>" . $displayText . "</td>";
                } elseif ($col == 4) { // Non renseigne
                    $nonRenseigneCount = $techData['non_renseigne_count'] ?? 0;
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>" . $nonRenseigneCount . "</td>";
                } elseif ($col == 5) { // D.assistance
                    $assistanceCount = $techData['assistance_count'] ?? 0;
                    $assistanceSlaExceeded = $techData['assistance_sla_exceeded'] ?? 0;
                    $displayText = $assistanceCount;
                    if ($assistanceSlaExceeded > 0) {
                        $displayText .= " (" . $assistanceSlaExceeded . ")";
                    }
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>" . $displayText . "</td>";
                } elseif ($col == 6) { // D.evolution
                    $evolutionCount = $techData['evolution_count'] ?? 0;
                    $evolutionSlaExceeded = $techData['evolution_sla_exceeded'] ?? 0;
                    $displayText = $evolutionCount;
                    if ($evolutionSlaExceeded > 0) {
                        $displayText .= " (" . $evolutionSlaExceeded . ")";
                    }
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>" . $displayText . "</td>";
                } elseif ($col == 7) { // Projet
                    $projetCount = $techData['projet_count'] ?? 0;
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>" . $projetCount . "</td>";
                } elseif ($col == 8) { // Ticket plus ancien
                    $oldestTicketTitle = $techData['oldest_ticket_title'] ?? 'Aucun ticket';
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>" . htmlspecialchars($oldestTicketTitle) . "</td>";
                } else {
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>-</td>";
                }
            }
        }
        echo "</tr>";
    }
    
    // Ligne Total
    echo "<tr>";
    for ($col = 1; $col <= 8; $col++) {
        if ($col == 1) {
            echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>Total</td>";
        } else {
            // Calculer les totaux si nécessaire
            if ($col == 2) { // Ouvert
                $total = 0;
                if (isset($technicianData) && is_array($technicianData)) {
                    foreach ($technicianData as $tech) {
                        $total += $tech['total_tickets'] ?? 0;
                    }
                }
                echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>" . $total . "</td>";
            } elseif ($col == 3) { // Incident
                $totalIncidents = 0;
                if (isset($technicianData) && is_array($technicianData)) {
                    foreach ($technicianData as $tech) {
                        $totalIncidents += $tech['incident_count'] ?? 0;
                    }
                }
                echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>" . $totalIncidents . "</td>";
            } elseif ($col == 4) { // Non renseigne
                $totalNonRenseigne = 0;
                if (isset($technicianData) && is_array($technicianData)) {
                    foreach ($technicianData as $tech) {
                        $totalNonRenseigne += $tech['non_renseigne_count'] ?? 0;
                    }
                }
                echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>" . $totalNonRenseigne . "</td>";
            } elseif ($col == 5) { // D.assistance
                $totalAssistance = 0;
                if (isset($technicianData) && is_array($technicianData)) {
                    foreach ($technicianData as $tech) {
                        $totalAssistance += $tech['assistance_count'] ?? 0;
                    }
                }
                echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>" . $totalAssistance . "</td>";
            } elseif ($col == 6) { // D.evolution
                $totalEvolution = 0;
                if (isset($technicianData) && is_array($technicianData)) {
                    foreach ($technicianData as $tech) {
                        $totalEvolution += $tech['evolution_count'] ?? 0;
                    }
                }
                echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>" . $totalEvolution . "</td>";
            } elseif ($col == 7) { // Projet
                $totalProjet = 0;
                if (isset($technicianData) && is_array($technicianData)) {
                    foreach ($technicianData as $tech) {
                        $totalProjet += $tech['projet_count'] ?? 0;
                    }
                }
                echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>" . $totalProjet . "</td>";
            } else {
                echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>-</td>";
            }
        }
    }
    echo "</tr>";
}
echo "</tbody>";
echo "</table>";
echo "</div>";
echo "</div>";
echo "</div>"; // Fin de la div padding

echo "</div>"; // Fin openTicketsContainer

// (1) Ajoute le bouton du bas (sous les graphiques, masqué par défaut)
// (2) Applique le filtre uniquement aux données de la section Tickets clôturés
echo "<div id='closedBtnBottomWrapper' style='width: 220px; display: flex; flex-direction: column; align-items: center; gap: 16px; display: none;'>";
echo "<div style='width: 100%; display: flex; flex-direction: column; align-items: center; gap: 12px;'>";
echo "<button id='toggleClosedBtnBottom' class='itstats-filter-btn-gradient' style='width: 100%; padding: 12px 32px; font-size: 1.08em; border-radius: 10px; border: none; box-shadow: 0 2px 12px rgba(0,123,255,0.10); font-family: Inter, Arial, sans-serif; font-weight: 700; display: flex; align-items: center; gap: 10px;'>Tickets clôturés <span id='closedArrowBottom' style='display:inline-block; font-size:1.2em; transition: transform 0.2s;'>&#9654;</span></button>";
echo "</div>";
echo "</div>";




// (1) Conteneur pour les graphiques de tickets clôturés (masqué par défaut) - déplacé après le bouton du bas
// (2) Applique le filtre uniquement aux données de la section Tickets clôturés
echo "<div id='closedChartsContainer' class='charts-transition closed' style='margin-top: 20px;'>";
// Add filter form for tickets clôturés only
// $filter_start = isset($_GET['closed_from']) ? $_GET['closed_from'] : '';
// $filter_end = isset($_GET['closed_to']) ? $_GET['closed_to'] : '';
// echo "<div style='display: flex; justify-content: center; margin-bottom: 18px;'>";
// echo "<div style='background: white; padding: 20px 16px; border: 1px solid #dee2e6; border-radius: 8px; width: 300px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); display: flex; flex-direction: column; align-items: center;'>";
// echo "<form method='get' style='display: flex; flex-direction: column; gap: 10px; width: 100%; align-items: center;'>";
// echo "<div style='display: flex; gap: 8px; align-items: center;'>";
// echo "<label for='closed_from'><strong>Date d'ouverture du</strong></label> ";
// echo "<input type='date' id='closed_from' name='closed_from' value='".htmlspecialchars($filter_start ?? '', ENT_QUOTES)."' style='padding: 4px 8px; border-radius: 4px; border: 1px solid #ccc;'>";
// echo "</div>";
// echo "<div style='display: flex; gap: 8px; align-items: center;'>";
// echo "<label for='closed_to'><strong>au</strong></label> ";
// echo "<input type='date' id='closed_to' name='closed_to' value='".htmlspecialchars($filter_end ?? '', ENT_QUOTES)."' style='padding: 4px 8px; border-radius: 4px; border: 1px solid #ccc;'>";
// echo "</div>";
// echo "<button type='submit' style='padding: 6px 18px; background: #007bff; color: white; border: none; border-radius: 4px; font-size: 1em; cursor: pointer; margin-top: 10px;'>Filtrer</button>";
// echo "</form>";
// echo "</div>";
// echo "</div>";
// (1) Ajoute l'encadré en haut
    echo "<div style='display: flex; justify-content: center; gap: 40px; margin: 0 0 30px 0;'>";
    echo "<div style='background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 18px 32px; font-size: 1.1em; color: #333; box-shadow: 0 2px 4px rgba(0,0,0,0.04);'>";
    echo "<strong>Nombre de tickets résolus ou clôturés :</strong> $closedOrResolvedCount";
    echo "</div>";
    echo "<div style='background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 18px 32px; font-size: 1.1em; color: #333; box-shadow: 0 2px 4px rgba(0,0,0,0.04);'>";
    if (is_numeric($closedOrResolvedAvgDelay)) {
      echo "<strong>Moyenne du délai de traitement :</strong> " . number_format($closedOrResolvedAvgDelay, 2) . " jours";
    } else {
      echo "<strong>Moyenne du délai de traitement :</strong> N/A";
    }
    echo "</div>";
    echo "</div>";
// After the summary boxes in closedChartsContainer, replace the closed charts block with:
echo "<div style='display: flex; flex-wrap: wrap; gap: 30px; justify-content: center; margin: 0 0 30px 0;'>";
// Tickets fermés par mois
echo "<div style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; width: 300px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin-bottom: 30px;'>";
echo "<h3 style='color: #495057;'><i class='fas fa-chart-line'></i> Tickets fermés par mois</h3>";
echo "<canvas id='ticketsClosedMonthLineChart' width='250' height='200'></canvas>";
echo "</div>";
// Tickets Clôturés par Mois d'Ouverture
echo "<div style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; width: 300px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin-bottom: 30px;'>";
echo "<h3 style='color: #495057;'><i class='fas fa-calendar-alt'></i> Tickets Clôturés par Mois d'Ouverture</h3>";
echo "<canvas id='closedTicketsByOpeningMonthChart' width='250' height='200'></canvas>";
echo "</div>";
// Tickets clôturés par technicien
echo "<div style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; width: 300px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin-bottom: 30px;'>";
echo "<h3 style='color: #495057;'><i class='fas fa-user-check'></i> Tickets clôturés par technicien</h3>";
echo "<canvas id='closedTicketsByTechnicianChart' width='250' height='200'></canvas>";
echo "</div>";
// Tickets clôturés par catégorie
echo "<div style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; width: 300px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin-bottom: 30px;'>";
echo "<h3 style='color: #495057;'><i class='fas fa-tags'></i> Tickets clôturés par catégorie</h3>";
echo "<canvas id='closedTicketsByCategoryChart' width='250' height='200'></canvas>";
echo "</div>";
// Tickets clôturés par type
echo "<div style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; width: 300px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin-bottom: 30px;'>";
echo "<h3 style='color: #495057;'><i class='fas fa-pizza-slice'></i> Tickets clôturés par type</h3>";
echo "<canvas id='closedTicketsByTypeChart' width='250' height='200'></canvas>";
echo "</div>";
// Tickets clôturés par priorité
echo "<div style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; width: 300px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin-bottom: 30px;'>";
echo "<h3 style='color: #495057;'><i class='fas fa-exclamation-triangle'></i> Tickets clôturés par priorité</h3>";
echo "<canvas id='closedTicketsByPriorityChart' width='250' height='200'></canvas>";
echo "</div>";
// Tickets résolus ou clôturés par statut
echo "<div style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; width: 300px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin-bottom: 30px;'>";
echo "<h3 style='color: #495057;'><i class='fas fa-tasks'></i> Tickets résolus ou clôturés par statut</h3>";
echo "<canvas id='closedOrResolvedTicketsByStatusChart' width='250' height='200'></canvas>";
echo "</div>";
echo "</div>";

// Chart.js rendering
// Use fallback if data is empty

echo "<script>\ndocument.addEventListener('DOMContentLoaded', function() {\n";
// Status Chart
    echo "const statusData = ".json_encode(array_column($statusData, 'count')).";\n";
    echo "const statusLabels = ".json_encode(array_column($statusData, 'status')).";\n";
    echo "const statusColors = ['#20c997', '#007bff', '#fbbf24', '#f87171', '#a78bfa', '#34d399'];\n";
    echo "if (statusData.length > 0) {\n";
    echo "  new Chart(document.getElementById('statusChart').getContext('2d'), {\n";
    echo "    type: 'doughnut',\n";
    echo "    data: { labels: statusLabels, datasets: [{ data: statusData, backgroundColor: statusColors }] },\n";
    echo "    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }\n";
    echo "  });\n";
    echo "} else { document.getElementById('statusChart').parentNode.innerHTML += '<div style=\'color:#888;\'>No data</div>'; }\n";
        // Technician Chart
    echo "const techLabels = Array.isArray(".json_encode(array_column($technicianData, 'technician')).") ? ".json_encode(array_column($technicianData, 'technician'))." : [".json_encode(array_column($technicianData, 'technician'))."];
";
    echo "const techTotal = Array.isArray(".json_encode(array_column($technicianData, 'total_tickets')).") ? ".json_encode(array_column($technicianData, 'total_tickets'))." : [".json_encode(array_column($technicianData, 'total_tickets'))."];
";
    echo "if (techLabels.length > 0 && techLabels[0] !== null && techLabels[0] !== undefined) {\n";
    echo "  new Chart(document.getElementById('technicianChart').getContext('2d'), {\n";
    echo "    type: 'bar',\n";
    echo "    data: { \n";
    echo "      labels: techLabels, \n";
    echo "      datasets: [\n";
    echo "        { label: 'Tickets ouverts', data: techTotal, backgroundColor: '#20c997' }\n";
    echo "      ]\n";
    echo "    },\n";
    echo "    options: { responsive: true, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true } } }\n";
    echo "  });\n";
    echo "} else { document.getElementById('technicianChart').parentNode.innerHTML += '<div style=\'color:#888;\'>No data</div>'; }\n";
// Priority Chart
    echo "const priorityData = ".json_encode(array_column($priorityData, 'count')).";\n";
    echo "const priorityLabels = ".json_encode(array_column($priorityData, 'priority')).";\n";
    echo "const priorityColors = ['#20c997', '#007bff', '#fbbf24', '#f87171', '#a78bfa'];\n";
    echo "if (priorityData.length > 0) {\n";
    echo "  new Chart(document.getElementById('priorityChart').getContext('2d'), {\n";
    echo "    type: 'pie',\n";
    echo "    data: { labels: priorityLabels, datasets: [{ data: priorityData, backgroundColor: priorityColors }] },\n";
    echo "    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }\n";
    echo "  });\n";
    echo "} else { document.getElementById('priorityChart').parentNode.innerHTML += '<div style=\'color:#888;\'>No data</div>'; }\n";
        // Category Chart
    echo "const categoryLabels = ".json_encode(array_column($categoryData, 'category')).";\n";
    echo "const categoryCounts = ".json_encode(array_column($categoryData, 'count')).";\n";
    echo "const categoryColors = ['#20c997', '#007bff', '#fbbf24', '#f87171', '#a78bfa', '#34d399', '#818cf8', '#fb7185', '#fcd34d', '#6ee7b7'];\n";
    echo "if (categoryLabels.length > 0) {\n";
    echo "  new Chart(document.getElementById('categoryChart').getContext('2d'), {\n";
    echo "    type: 'pie',\n";
    echo "    data: { labels: categoryLabels, datasets: [{ data: categoryCounts, backgroundColor: categoryColors }] },\n";
    echo "    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }\n";
    echo "  });\n";
    echo "} else {\n";
    echo "  document.getElementById('categoryChart').parentNode.innerHTML += '<div style=\'color:#888;\'>No data</div>';\n";
    echo "}\n";


    // Tickets by Month Line Chart
    echo "const ticketsByMonth = ".json_encode($ticketsByMonth).";\n";
    echo "const monthLabels = ticketsByMonth.map(row => row.month);\n";
    echo "const monthCounts = ticketsByMonth.map(row => row.count);\n";
    echo "if (monthLabels.length > 0) {\n";
    echo "  new Chart(document.getElementById('ticketsMonthLineChart').getContext('2d'), {\n";
    echo "    type: 'line',\n";
    echo "    data: { labels: monthLabels, datasets: [{ label: 'Tickets ouverts', data: monthCounts, borderColor: '#20c997', backgroundColor: 'rgba(32,201,151,0.2)', fill: true, tension: 0.2 }] },\n";
    echo "    options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }\n";
    echo "  });\n";
    echo "} else {\n";
    echo "  document.getElementById('ticketsMonthLineChart').parentNode.innerHTML += '<div style=\\'color:#888;\\'>No data</div>';\n";
    echo "}\n";

    // Tickets Closed by Month Line Chart
    echo "const ticketsClosedByMonth = ".json_encode($ticketsClosedByMonth).";\n";
    echo "const closedMonthLabels = ticketsClosedByMonth.map(row => row.month);\n";
    echo "const closedMonthCounts = ticketsClosedByMonth.map(row => row.count);\n";
    echo "if (closedMonthLabels.length > 0) {\n";
    echo "  new Chart(document.getElementById('ticketsClosedMonthLineChart').getContext('2d'), {\n";
    echo "    type: 'line',\n";
    echo "    data: { labels: closedMonthLabels, datasets: [{ label: 'Tickets fermés', data: closedMonthCounts, borderColor: '#20c997', backgroundColor: 'rgba(32,201,151,0.2)', fill: true, tension: 0.2 }] },\n";
    echo "    options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }\n";
    echo "  });\n";
    echo "} else {\n";
    echo "  document.getElementById('ticketsClosedMonthLineChart').parentNode.innerHTML += '<div style=\\'color:#888;\\'>No data</div>';\n";
    echo "}\n";

    // Tickets Closed by Opening Month Line Chart
    echo "const closedByOpeningMonthData = ".json_encode($closedTicketsByOpeningMonth).";\n";
    echo "const closedByOpeningMonthLabels = closedByOpeningMonthData.map(row => row.month);\n";
    echo "const closedByOpeningMonthCounts = closedByOpeningMonthData.map(row => row.count);\n";
    echo "if (closedByOpeningMonthLabels.length > 0) {\n";
    echo "  new Chart(document.getElementById('closedTicketsByOpeningMonthChart').getContext('2d'), {\n";
    echo "    type: 'line',\n";
    echo "    data: { labels: closedByOpeningMonthLabels, datasets: [{ label: 'Tickets clôturés', data: closedByOpeningMonthCounts, borderColor: '#20c997', backgroundColor: 'rgba(32,201,151,0.2)', fill: true, tension: 0.2 }] },\n";
    echo "    options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }\n";
    echo "  });\n";
    echo "} else {\n";
    echo "  document.getElementById('closedTicketsByOpeningMonthChart').parentNode.innerHTML += '<div style=\\'color:#888;\\'>No data</div>';\n";
    echo "}\n";

    // Closed Tickets by Technician Bar Chart
    echo "const closedTechLabels = ".json_encode(array_column($closedTicketsByTechnician, 'technician')).";\n";
    echo "const closedTechCounts = ".json_encode(array_column($closedTicketsByTechnician, 'count')).";\n";
    echo "if (closedTechLabels.length > 0) {\n";
    echo "  new Chart(document.getElementById('closedTicketsByTechnicianChart').getContext('2d'), {\n";
    echo "    type: 'bar',\n";
    echo "    data: { labels: closedTechLabels, datasets: [{ label: 'Tickets clôturés', data: closedTechCounts, backgroundColor: '#20c997' }] },\n";
    echo "    options: { responsive: true, plugins: { legend: { display: false }, title: { display: false } }, scales: { y: { beginAtZero: true } } }\n";
    echo "  });\n";
    echo "} else {\n";
    echo "  document.getElementById('closedTicketsByTechnicianChart').parentNode.innerHTML += '<div style=\\'color:#888;\\'>No data</div>';\n";
    echo "}\n";

    // Tickets ouverts par type (Pie)
    echo "const openTypeLabels = ".json_encode(array_column($openTicketsByType, 'type')).";\n";
    echo "const openTypeCounts = ".json_encode(array_column($openTicketsByType, 'count')).";\n";
    echo "const openTypeColors = ['#4ade80', '#60a5fa', '#fbbf24', '#f87171', '#a78bfa', '#34d399', '#818cf8', '#fb7185', '#fcd34d', '#6ee7b7'];\n";
    echo "if (openTypeLabels.length > 0) {\n";
    echo "  new Chart(document.getElementById('openTicketsTypePieChart').getContext('2d'), {\n";
    echo "    type: 'pie',\n";
    echo "    data: { labels: openTypeLabels, datasets: [{ data: openTypeCounts, backgroundColor: openTypeColors }] },\n";
    echo "    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }\n";
    echo "  });\n";
    echo "} else {\n";
    echo "  document.getElementById('openTicketsTypePieChart').parentNode.innerHTML += '<div style=\\'color:#888;\\'>No data</div>';\n";
    echo "}\n";

    // NOUVEAU : 4 nouveaux graphiques
    echo "const closedCatLabels = ".json_encode(array_column($closedTicketsByCategory, 'category')).";\n";
    echo "const closedCatCounts = ".json_encode(array_column($closedTicketsByCategory, 'count')).";\n";
    echo "const closedCatColors = ['#34d399', '#818cf8', '#fb7185', '#fcd34d', '#6ee7b7', '#4ade80', '#60a5fa', '#fbbf24', '#f87171', '#a78bfa'];\n";
    echo "if (closedCatLabels.length > 0) {\n";
    echo "  new Chart(document.getElementById('closedTicketsByCategoryChart').getContext('2d'), {\n";
    echo "    type: 'pie',\n";
    echo "    data: { labels: closedCatLabels, datasets: [{ data: closedCatCounts, backgroundColor: closedCatColors }] },\n";
    echo "    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }\n";
    echo "  });\n";
    echo "} else { document.getElementById('closedTicketsByCategoryChart').parentNode.innerHTML += '<div style=\\'color:#888;\\'>No data</div>'; }\n";
    // Par type (donut)
    echo "const closedTypeLabels = ".json_encode(array_column($closedTicketsByType, 'type')).";\n";
    echo "const closedTypeCounts = ".json_encode(array_column($closedTicketsByType, 'count')).";\n";
    echo "const closedTypeColors = ['#20c997', '#007bff', '#fbbf24', '#f87171', '#a78bfa', '#34d399', '#818cf8', '#fb7185', '#fcd34d', '#6ee7b7'];\n";
    echo "if (closedTypeLabels.length > 0) {\n";
    echo "  new Chart(document.getElementById('closedTicketsByTypeChart').getContext('2d'), {\n";
    echo "    type: 'doughnut',\n";
    echo "    data: { labels: closedTypeLabels, datasets: [{ data: closedTypeCounts, backgroundColor: closedTypeColors }] },\n";
    echo "    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }\n";
    echo "  });\n";
    echo "} else { document.getElementById('closedTicketsByTypeChart').parentNode.innerHTML += '<div style=\\'color:#888;\\'>No data</div>'; }\n";
    // Par priorité
    echo "const closedPriorityLabels = ".json_encode(array_column($closedTicketsByPriority, 'priority')).";\n";
    echo "const closedPriorityCounts = ".json_encode(array_column($closedTicketsByPriority, 'count')).";\n";
    echo "const closedPriorityColors = ['#20c997', '#007bff', '#fbbf24', '#f87171', '#a78bfa'];\n";
    echo "if (closedPriorityLabels.length > 0) {\n";
    echo "  new Chart(document.getElementById('closedTicketsByPriorityChart').getContext('2d'), {\n";
    echo "    type: 'pie',\n";
    echo "    data: { labels: closedPriorityLabels, datasets: [{ data: closedPriorityCounts, backgroundColor: closedPriorityColors }] },\n";
    echo "    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }\n";
    echo "  });\n";
    echo "} else { document.getElementById('closedTicketsByPriorityChart').parentNode.innerHTML += '<div style=\\'color:#888;\\'>No data</div>'; }\n";
    // Par statut (résolu ou clôturé)
    echo "const closedStatusLabels = ".json_encode(array_column($closedOrResolvedTicketsByStatus, 'status')).";\n";
    echo "const closedStatusCounts = ".json_encode(array_column($closedOrResolvedTicketsByStatus, 'count')).";\n";
    echo "const closedStatusColors = ['#20c997', '#007bff'];\n";
    echo "if (closedStatusLabels.length > 0) {\n";
    echo "  new Chart(document.getElementById('closedOrResolvedTicketsByStatusChart').getContext('2d'), {\n";
    echo "    type: 'pie',\n";
    echo "    data: { labels: closedStatusLabels, datasets: [{ data: closedStatusCounts, backgroundColor: closedStatusColors }] },\n";
    echo "    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }\n";
    echo "  });\n";
    echo "} else { document.getElementById('closedOrResolvedTicketsByStatusChart').parentNode.innerHTML += '<div style=\\'color:#888;\\'>No data</div>'; }\n";


echo "});\n</script>";

// Ajouter la table des tickets résolus dans le conteneur des tickets clôturés
echo "<div style='background: white; border: 1px solid #dee2e6; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin: 30px 0; overflow: hidden;'>";
echo "<div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 15px; text-align: center;'>";
echo "<h3 style='color: white; margin: 0; font-size: 1.1em;'><i class='fas fa-table'></i> Table des tickets résolus</h3>";
echo "</div>";
echo "<div style='padding: 20px;'>";
echo "<div style='overflow-x: auto;'>";
echo "<table style='width: 100%; border-collapse: collapse; border: 1px solid #dee2e6;'>";
echo "<thead>";
echo "<tr>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>Type</th>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>Tickets resolus</th>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>D.assistance/Non renseigne</th>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>Taux D.Assistance</th>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>moy en jr</th>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>moy en jr(-3 mois)</th>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>D.evolution</th>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>Taux Evolution</th>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>Moy en jr</th>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>Moy en jr (-3mois)</th>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>Incident</th>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>Taux d'incident</th>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>moy en jr.</th>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057;'>Moy en jr (-3mois)</th>";
echo "</tr>";
echo "</thead>";
echo "<tbody>";
for ($row = 1; $row <= 3; $row++) {
    echo "<tr>";
    for ($col = 1; $col <= 14; $col++) {
        if ($col == 1) {
            if ($row == 1) {
                echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600;'>Infra</td>";
            } elseif ($row == 2) {
                echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600;'>Applicatif</td>";
            } elseif ($row == 3) {
                echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600;'>∑</td>";
            }
        } else {
            // Afficher les vraies données selon le type et la colonne
            if ($row == 1) { // Infra
                $infraData = $detailedStats['closed']['Infra'] ?? ['total' => 0, 'incident_count' => 0, 'incident_rate' => 0, 'avg_processing_days' => 0];
                
                if ($col == 2) {
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600;'>" . $infraData['total'] . "</td>";
                } elseif ($col == 3) { // D.assistance/Non renseigne
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>-</td>";
                } elseif ($col == 4) { // Taux D.Assistance
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>-</td>";
                } elseif ($col == 5) { // moy en jr
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>-</td>";
                } elseif ($col == 6) { // moy en jr(-3 mois)
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>-</td>";
                } elseif ($col == 11) { // Incident (Format X/Y)
                    $incidentsInSla = $infraData['incidents_in_sla'] ?? 0;
                    $totalIncidents = $infraData['incident_count'] ?? 0;
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>" . $incidentsInSla . "/" . $totalIncidents . "</td>";
                } elseif ($col == 12) { // Taux d'incident
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>" . $infraData['incident_rate'] . "%</td>";
                } elseif ($col == 13) { // moy en jr.
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>" . $infraData['avg_processing_days'] . "</td>";
                } elseif ($col == 14) { // Moy en jr (-3mois)
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>" . ($infraData['avg_processing_days_3months'] ?? 0) . "</td>";
                } else {
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>-</td>";
                }
            } elseif ($row == 2) { // Applicatif
                $applicatifData = $detailedStats['closed']['Applicatif'] ?? ['total' => 0, 'incident_count' => 0, 'incident_rate' => 0, 'avg_processing_days' => 0];
                
                if ($col == 2) {
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600;'>" . $applicatifData['total'] . "</td>";
                } elseif ($col == 3) { // D.assistance/Non renseigne
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>-</td>";
                } elseif ($col == 4) { // Taux D.Assistance
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>-</td>";
                } elseif ($col == 5) { // moy en jr
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>-</td>";
                } elseif ($col == 6) { // moy en jr(-3 mois)
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>-</td>";
                } elseif ($col == 11) { // Incident (Format X/Y)
                    $incidentsInSla = $applicatifData['incidents_in_sla'] ?? 0;
                    $totalIncidents = $applicatifData['incident_count'] ?? 0;
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>" . $incidentsInSla . "/" . $totalIncidents . "</td>";
                } elseif ($col == 12) { // Taux d'incident
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>" . $applicatifData['incident_rate'] . "%</td>";
                } elseif ($col == 13) { // moy en jr.
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>" . $applicatifData['avg_processing_days'] . "</td>";
                } elseif ($col == 14) { // Moy en jr (-3mois)
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>" . ($applicatifData['avg_processing_days_3months'] ?? 0) . "</td>";
                } else {
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center;'>-</td>";
                }
            } elseif ($row == 3) { // Total (∑)
                $infraData = $detailedStats['closed']['Infra'] ?? ['total' => 0, 'incident_count' => 0, 'incident_rate' => 0, 'avg_processing_days' => 0];
                $applicatifData = $detailedStats['closed']['Applicatif'] ?? ['total' => 0, 'incident_count' => 0, 'incident_rate' => 0, 'avg_processing_days' => 0];
                
                if ($col == 2) {
                    $total = $infraData['total'] + $applicatifData['total'];
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>" . $total . "</td>";
                } elseif ($col == 3) { // D.assistance/Non renseigne
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>-</td>";
                } elseif ($col == 4) { // Taux D.Assistance
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>-</td>";
                } elseif ($col == 5) { // moy en jr
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>-</td>";
                } elseif ($col == 6) { // moy en jr(-3 mois)
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>-</td>";
                } elseif ($col == 11) { // Incident (Format X/Y)
                    $totalIncidentsInSla = ($infraData['incidents_in_sla'] ?? 0) + ($applicatifData['incidents_in_sla'] ?? 0);
                    $totalIncidents = ($infraData['incident_count'] ?? 0) + ($applicatifData['incident_count'] ?? 0);
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>" . $totalIncidentsInSla . "/" . $totalIncidents . "</td>";
                } elseif ($col == 12) { // Taux d'incident
                    $totalTickets = $infraData['total'] + $applicatifData['total'];
                    $totalIncidents = $infraData['incident_count'] + $applicatifData['incident_count'];
                    $totalRate = $totalTickets > 0 ? round(($totalIncidents / $totalTickets) * 100, 2) : 0;
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>" . $totalRate . "%</td>";
                } elseif ($col == 13) { // moy en jr.
                    $totalDays = $infraData['avg_processing_days'] + $applicatifData['avg_processing_days'];
                    $avgDays = 2 > 0 ? round($totalDays / 2, 2) : 0;
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>" . $avgDays . "</td>";
                } elseif ($col == 14) { // Moy en jr (-3mois)
                    $totalDays3Months = ($infraData['avg_processing_days_3months'] ?? 0) + ($applicatifData['avg_processing_days_3months'] ?? 0);
                    $avgDays3Months = 2 > 0 ? round($totalDays3Months / 2, 2) : 0;
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>" . $avgDays3Months . "</td>";
                } else {
                    echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 700; background-color: #f8f9fa;'>-</td>";
                }
            }
        }
    }
    echo "</tr>";
}
echo "</tbody>";
echo "</table>";
echo "</div>";
echo "</div>";
echo "</div>"; // Fin de la div padding

echo "</div>"; // Fin closedChartsContainer

// Conteneur séparé pour le bouton Table Ticket Ouvert en bas (après les graphiques des tickets clôturés)
echo "<div id='tableBtnBottomWrapper' style='width: 220px; display: flex; flex-direction: column; align-items: center; gap: 16px; display: none;'>";
echo "<div style='width: 100%; display: flex; flex-direction: column; align-items: center; gap: 12px;'>";
echo "<button id='toggleTableBtnBottom' class='itstats-filter-btn-gradient' style='width: 100%; padding: 12px 32px; font-size: 1.08em; border-radius: 10px; border: none; box-shadow: 0 2px 12px rgba(0,123,255,0.10); font-family: Inter, Arial, sans-serif; font-weight: 700; display: flex; align-items: center; gap: 10px;'>Délais SLA <span id='tableArrowBottom' style='display:inline-block; font-size:1.2em; transition: transform 0.2s;'>&#9654;</span></button>";
echo "</div>";
echo "</div>";

// Section séparée pour "Table Ticket Ouvert"
echo "<div id='tableContainer' class='charts-transition closed' style='margin-top: 20px;'>";

// Premier tableau - Délais SLA (style filtre) - EN HAUT
echo "<div style='display: flex; justify-content: center; margin: 0 0 30px 0;'>";
echo "<div style='background: white; border: 1px solid #dee2e6; border-radius: 10px; width: 400px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); overflow: hidden;'>";
echo "<div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 15px; text-align: center;'>";
echo "<h3 style='color: white; margin: 0; font-size: 1.1em;'><i class='fas fa-clock'></i> Délais SLA</h3>";
echo "</div>";
echo "<div style='padding: 20px 16px;'>";
echo "<div style='overflow-x: auto;'>";
echo "<table style='width: 100%; border-collapse: collapse; border: 1px solid #dee2e6; border-radius: 8px;'>";
echo "<thead>";
echo "<tr>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057; border-radius: 8px 8px 0 0;'>Type</th>";
echo "<th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #495057; border-radius: 8px 8px 0 0;'>Délai</th>";
echo "</tr>";
echo "</thead>";
echo "<tbody>";
echo "<tr>";
echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; color: #495057;'>Incident</td>";
echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; color: #495057;'>";
echo "<input type='number' id='delai_incident' value='1' min='1' max='365' style='width: 60px; padding: 4px; border: 1px solid #ccc; border-radius: 4px; text-align: center;'> jours";
echo "</td>";
echo "</tr>";
echo "<tr>";
echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; color: #495057;'>D.assistance</td>";
echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; color: #495057;'>";
echo "<input type='number' id='delai_assistance' value='5' min='1' max='365' style='width: 60px; padding: 4px; border: 1px solid #ccc; border-radius: 4px; text-align: center;'> jours";
echo "</td>";
echo "</tr>";
echo "<tr>";
echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; color: #495057; border-radius: 0 0 8px 8px;'>D.evolution</td>";
echo "<td style='padding: 12px; border: 1px solid #dee2e6; text-align: center; color: #495057; border-radius: 0 0 8px 8px;'>";
echo "<input type='number' id='delai_evolution' value='15' min='1' max='365' style='width: 60px; padding: 4px; border: 1px solid #ccc; border-radius: 4px; text-align: center;'> jours";
echo "</td>";
echo "</tr>";
echo "</tbody>";
echo "</table>";
echo "</div>";
echo "<div style='text-align: center; margin-top: 15px;'>";
echo "<button id='saveDelaisBtn' style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 600;'>Sauvegarder</button>";
echo "</div>";
echo "</div>";
echo "</div>";

echo "<div style='display: flex; flex-wrap: wrap; gap: 30px; justify-content: center; margin: 0 0 30px 0;'>";

echo "</div>";
echo "</div>";

// Script toggle
echo '<script>
const btn = document.getElementById("toggleChartsBtn");
const charts = document.getElementById("chartsContainer");
let chartsVisible = false;
const arrow = document.getElementById("toggleArrow");
arrow.style.transform = "rotate(-90deg)";
const closedBtnTop = document.getElementById("toggleClosedBtn");
const closedBtnBottomWrapper = document.getElementById("closedBtnBottomWrapper");
const closedCharts = document.getElementById("closedChartsContainer");
const closedBtnBottom = document.getElementById("toggleClosedBtnBottom");
const closedArrow = document.getElementById("closedArrow");
const closedArrowBottom = document.getElementById("closedArrowBottom");
let closedChartsVisible = false;

// Table button elements
const tableBtn = document.getElementById("toggleTableBtn");
const tableBtnBottom = document.getElementById("toggleTableBtnBottom");
const tableBtnBottomWrapper = document.getElementById("tableBtnBottomWrapper");
const tableContainer = document.getElementById("tableContainer");
const tableArrow = document.getElementById("tableArrow");
const tableArrowBottom = document.getElementById("tableArrowBottom");
let tableVisible = false;

// Open tickets container control
const openTicketsContainer = document.getElementById("openTicketsContainer");
let openTicketsVisible = false;

btn.addEventListener("click", function() {
  chartsVisible = !chartsVisible;
  if (chartsVisible) {
    charts.classList.remove("closed");
    openTicketsContainer.classList.remove("closed");
    // Hide all top buttons when charts are open
    closedBtnTop.style.display = "none";
    tableBtn.style.display = "none";
    // Show all bottom buttons when charts are open
    closedBtnBottomWrapper.style.display = "";
    tableBtnBottomWrapper.style.display = "";
    arrow.style.transform = "rotate(0deg)";
  } else {
    charts.classList.add("closed");
    openTicketsContainer.classList.add("closed");
    // Show top buttons when charts are closed
    closedBtnTop.style.display = "";
    // Always keep table button in bottom
    tableBtn.style.display = "none";
    tableBtnBottomWrapper.style.display = "";
    // Hide bottom wrapper for closed tickets only
    closedBtnBottomWrapper.style.display = "none";
    arrow.style.transform = "rotate(-90deg)";
  }
});

function showClosedCharts() {
  closedChartsVisible = !closedChartsVisible;
  if (closedChartsVisible) {
    closedCharts.classList.remove("closed");
    closedArrow.style.transform = "rotate(90deg)";
    closedArrowBottom.style.transform = "rotate(90deg)";
    closedBtnTop.classList.add("itstats-filter-btn-gradient");
    closedBtnBottom.classList.add("itstats-filter-btn-gradient");
    // Always show table button in bottom when closed charts are open
    tableBtn.style.display = "none";
    tableBtnBottomWrapper.style.display = "";
    // Also ensure the top button is hidden in the main container
    if (document.getElementById(\'toggleTableBtn\')) {
      document.getElementById(\'toggleTableBtn\').style.display = "none";
    }
  } else {
    closedCharts.classList.add("closed");
    closedArrow.style.transform = "rotate(0deg)";
    closedArrowBottom.style.transform = "rotate(0deg)";
    closedBtnTop.classList.add("itstats-filter-btn-gradient");
    closedBtnBottom.classList.add("itstats-filter-btn-gradient");
    // Always keep table button in bottom even when closed charts are closed
    tableBtn.style.display = "none";
    tableBtnBottomWrapper.style.display = "";
    // Also ensure the top button is hidden in the main container
    if (document.getElementById(\'toggleTableBtn\')) {
      document.getElementById(\'toggleTableBtn\').style.display = "none";
    }
  }
}
closedBtnTop.addEventListener("click", showClosedCharts);
closedBtnBottom.addEventListener("click", showClosedCharts);

// Table button event listener (top button)
tableBtn.addEventListener("click", function() {
  tableVisible = !tableVisible;
  if (tableVisible) {
    tableContainer.classList.remove("closed");
    tableArrow.style.transform = "rotate(90deg)";
    tableBtn.classList.add("itstats-filter-btn-gradient");
  } else {
    tableContainer.classList.add("closed");
    tableArrow.style.transform = "rotate(0deg)";
    tableBtn.classList.add("itstats-filter-btn-gradient");
  }
});

// Table button event listener (bottom button)
tableBtnBottom.addEventListener("click", function() {
  tableVisible = !tableVisible;
  if (tableVisible) {
    tableContainer.classList.remove("closed");
    tableArrowBottom.style.transform = "rotate(90deg)";
    tableBtnBottom.classList.add("itstats-filter-btn-gradient");
  } else {
    tableContainer.classList.add("closed");
    tableArrowBottom.style.transform = "rotate(0deg)";
    tableBtnBottom.classList.add("itstats-filter-btn-gradient");
  }
});

// Save délais button event listener
document.getElementById("saveDelaisBtn").addEventListener("click", function() {
  const incident = document.getElementById("delai_incident").value;
  const assistance = document.getElementById("delai_assistance").value;
  const evolution = document.getElementById("delai_evolution").value;
  
  // Validation
  if (incident < 1 || assistance < 1 || evolution < 1) {
    alert("Les delais doivent etre au moins 1 jour.");
    return;
  }
  
  // Save to database
  const formData = new FormData();
  formData.append(\'incident\', incident);
  formData.append(\'assistance\', assistance);
  formData.append(\'evolution\', evolution);
  
  fetch(\'/glpi/plugins/itstats/ajax/simple_save_sla_direct.php\', {
    method: \'POST\',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      alert(data.message);
    } else {
      alert(\'Erreur: \' + data.message);
    }
  })
  .catch(error => {
    console.error(\'Erreur lors de la sauvegarde:\', error);
    alert(\'Erreur lors de la sauvegarde des délais.\');
  });
});

// Load saved délais on page load
document.addEventListener("DOMContentLoaded", function() {
  // Load SLA delays from database
  fetch(\'/glpi/plugins/itstats/ajax/simple_get_sla_direct.php\')
    .then(response => response.json())
    .then(data => {
      if (data.success && data.data) {
        document.getElementById("delai_incident").value = data.data.incident;
        document.getElementById("delai_assistance").value = data.data.assistance;
        document.getElementById("delai_evolution").value = data.data.evolution;
      }
    })
    .catch(error => {
      console.error(\'Erreur lors du chargement des délais SLA:\', error);
    });
});
</script>';

echo "</div>";

// Popup pour les tickets SLA dépassés
echo "<div id='slaPopup' class='popup-overlay'>";
echo "<div class='popup-content'>";
echo "<div class='popup-header'>";
echo "<div class='popup-title' id='popupTitle'>Tickets SLA dépassés</div>";
echo "<button class='popup-close' onclick='closeSLAExceededTickets()'>&times;</button>";
echo "</div>";
echo "<div id='popupContent'>";
echo "<p>Chargement...</p>";
echo "</div>";
echo "</div>";
echo "</div>";

// JavaScript pour le popup
echo "<script>
function showSLAExceededTickets(technician) {
    console.log('Opening popup for technician:', technician);
    const popup = document.getElementById('slaPopup');
    const popupTitle = document.getElementById('popupTitle');
    const popupContent = document.getElementById('popupContent');
    
    if (!popup || !popupTitle || !popupContent) {
        console.error('Popup elements not found');
        return;
    }
    
    popupTitle.textContent = 'Tickets SLA dépassés - ' + technician;
    popupContent.innerHTML = '<p>Chargement...</p>';
    popup.style.display = 'block';
    
    // Récupérer les paramètres de filtrage
    const urlParams = new URLSearchParams(window.location.search);
    const startDate = urlParams.get('from') || '';
    const endDate = urlParams.get('to') || '';
    
    console.log('Fetching data for:', technician, 'with dates:', startDate, endDate);
    
    // Appel AJAX pour récupérer les tickets
    fetch('../ajax/get_sla_exceeded_tickets_mysqli.php?technician=' + encodeURIComponent(technician) + '&start_date=' + encodeURIComponent(startDate) + '&end_date=' + encodeURIComponent(endDate))
        .then(response => {
            console.log('Response status:', response.status);
            console.log('Response headers:', response.headers);
            return response.text().then(text => {
                console.log('Raw response:', text);
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('JSON parse error:', e);
                    throw new Error('Invalid JSON response: ' + text.substring(0, 100));
                }
            });
        })
        .then(data => {
            console.log('Parsed data:', data);
            if (data.error) {
                popupContent.innerHTML = '<p style=\"color: red;\">Erreur: ' + data.error + '</p>';
                return;
            }
            
            if (data.length === 0) {
                popupContent.innerHTML = '<p>Aucun ticket en dépassement SLA pour ce technicien.</p>';
                return;
            }
            
            let html = '<table class=\"sla-table\">';
            html += '<thead><tr>';
            html += '<th>ID Ticket</th>';
            html += '<th>Type</th>';
            html += '<th>Date d\'ouverture</th>';
            html += '<th>Titre</th>';
            html += '</tr></thead><tbody>';
            
            data.forEach(ticket => {
                html += '<tr>';
                html += '<td>' + ticket.id + '</td>';
                html += '<td>' + ticket.type + '</td>';
                html += '<td>' + ticket.date + '</td>';
                html += '<td>' + ticket.name + '</td>';
                html += '</tr>';
            });
            
            html += '</tbody></table>';
            popupContent.innerHTML = html;
        })
        .catch(error => {
            console.error('Fetch error:', error);
            popupContent.innerHTML = '<p style=\"color: red;\">Erreur lors du chargement des données: ' + error.message + '</p>';
        });
}

function closeSLAExceededTickets() {
    document.getElementById('slaPopup').style.display = 'none';
}

// Attendre que le DOM soit chargé
document.addEventListener('DOMContentLoaded', function() {
    // Fermer le popup en cliquant sur l'overlay
    const popup = document.getElementById('slaPopup');
    if (popup) {
        popup.addEventListener('click', function(e) {
            if (e.target === this) {
                closeSLAExceededTickets();
            }
        });
    }
    
    // Fermer le popup avec la touche Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeSLAExceededTickets();
        }
    });
});
</script>";

Html::footer();
?>
