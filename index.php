<?php
require_once 'includes/header.php';

// Start session for potential future use
session_start();

// Initialize Google OAuth variables
$googleAuthUrl = '#';

try {
    // Include the Composer autoloader if it exists
    if (file_exists(__DIR__ . '/vendor/autoload.php')) {
        require_once __DIR__ . '/vendor/autoload.php';

        // Try to load the .env file if it exists
        if (file_exists(__DIR__ . '/.env')) {
            $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
            $dotenv->load();
        }

        // Check if environment variables are set
        if (isset($_ENV['GOOGLE_OAUTH_CLIENT_ID_INCIDENT']) && isset($_ENV['GOOGLE_OAUTH_CLIENT_SECRET_INCIDENT'])) {
            $clientID = $_ENV['GOOGLE_OAUTH_CLIENT_ID_INCIDENT'];
            $clientSecret = $_ENV['GOOGLE_OAUTH_CLIENT_SECRET_INCIDENT'];
            $redirectUri = 'http://localhost/p2-local/callback.php';
            //http://localhost/p2-local/callback.php
            //https://sanmiguelpasigblotter.com/callback.php
            // Create Client Request to access Google API
            $client = new Google_Client();
            $client->setClientId($clientID);
            $client->setClientSecret($clientSecret);
            $client->setRedirectUri($redirectUri);
            $client->addScope("email");
            $client->addScope("profile");
            
            $googleAuthUrl = $client->createAuthUrl();
        }
    }
} catch (Exception $e) {
    // Log error but don't break the page
    error_log("Google OAuth setup error: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
  <title>Barangay San Miguel - Incident Reporting</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            'poppins': ['Poppins', 'sans-serif'],
          },
          colors: {
            'primary': '#003366',
            'accent': '#dc3545',
          }
        }
      }
    }
  </script>

  <style>
    body {
      background: url('pics/brgybg.jpg') no-repeat center center fixed;
      background-size: cover;
      font-family: 'Poppins', sans-serif;
    }
    
    body::before {
      content: '';
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.1);
      backdrop-filter: blur(10px);
      z-index: 0;
    }

    /* Custom scrollbar */
    .incident-list::-webkit-scrollbar {
      width: 6px;
    }

    .incident-list::-webkit-scrollbar-track {
      background: #f1f5f9;
      border-radius: 10px;
    }

    .incident-list::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 10px;
    }

    .incident-list::-webkit-scrollbar-thumb:hover {
      background: #94a3b8;
    }
    
    /* Styles for Collapsible Panel */
    #panelBody {
      max-height: 400px; /* Adjust if your content is taller */
      transition: max-height 0.4s ease-in-out;
    }

    #panelBody.collapsed {
      max-height: 0;
      /* Ensure borders disappear when collapsed */
      border-top-width: 0;
      border-bottom-width: 0;
    }
    
    #toggleIcon.collapsed {
        transform: rotate(180deg);
    }
  </style>
</head>

<body class="relative min-h-screen">
  <div class="flex flex-col lg:flex-row lg:h-screen relative z-10">
    <!-- Left Panel - Login -->
    <div class="w-full lg:w-1/3 bg-white/90 backdrop-blur-md px-4 sm:px-8 lg:px-10 py-6 sm:py-12 lg:py-16 flex flex-col items-center justify-center shadow-lg relative lg:overflow-y-auto">
      <div class="text-center mb-6 sm:mb-10 w-full max-w-sm">
        <div class="mb-4 sm:mb-8">
          <img src="pics/brgylogo.png" alt="Barangay Logo" class="w-20 sm:w-28 lg:w-36 mx-auto">
        </div>
        <h1 class="text-xl sm:text-2xl lg:text-3xl xl:text-4xl font-semibold text-primary mb-2 sm:mb-3 italic">Barangay San Miguel</h1>
        <p class="text-xs sm:text-sm lg:text-base text-gray-700 italic tracking-wider">
          <span class="text-accent font-semibold">M</span> A B I L I S &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; N A &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="text-accent font-semibold">A</span> K S Y O N
        </p>
      </div>

      <div class="w-full max-w-xs space-y-4 sm:space-y-6">
        <a href="<?php echo htmlspecialchars($googleAuthUrl); ?>" 
           class="flex items-center justify-center gap-3 px-5 sm:px-6 py-3 sm:py-3.5 bg-white border border-gray-200 rounded-full text-sm sm:text-base font-medium text-gray-700 w-full transition-all duration-200 shadow-sm hover:shadow-md hover:bg-gray-50 hover:border-gray-300 active:scale-[0.98] touch-manipulation">
          <img src="pics/google logo.png" alt="Google Icon" class="w-5 h-5 sm:w-6 sm:h-6 object-contain flex-shrink-0">
          <span>Login with Google</span>
        </a>

        <p class="text-center text-xs sm:text-sm text-gray-600">
          Incident Reporting
        </p>
      </div>
    </div>

    <!-- Right Panel - Map -->
    <div class="h-[85vh] lg:h-auto lg:flex-1 flex flex-col bg-white m-2 sm:m-4 lg:m-5 rounded-lg shadow-xl overflow-hidden min-h-0">
      <!-- Header -->
      <div class="px-4 sm:px-6 lg:px-8 py-3 sm:py-4 bg-primary border-b border-primary/20 flex-shrink-0">
        <h2 class="text-lg sm:text-xl lg:text-2xl font-bold text-white">Incident Heatmap</h2>
        <p class="text-xs sm:text-sm text-white/90 mt-0.5">Real-time incident visualization</p>
      </div>
      
      <!-- Map Container -->
      <div class="flex-1 min-h-[250px] relative bg-gray-100">
        <div id="incidentMap" class="w-full h-full"></div>
      </div>
      
      <!-- [START] Collapsible Bottom Panel -->
      <div id="bottomPanel" class="flex-shrink-0 bg-white">
        <!-- Panel Header (Clickable Toggle) -->
        <div id="panelHeader" class="flex items-center justify-between px-4 sm:px-6 lg:px-8 py-3 border-t border-gray-200 cursor-pointer select-none hover:bg-gray-50 transition-colors">
          <div class="flex items-center gap-3">
             <h3 class="text-sm sm:text-base lg:text-lg font-semibold text-gray-900">Mga Inireport na Insidente</h3>
             <span id="incidentCount" class="text-xs text-gray-600 font-medium bg-gray-100 px-2 py-1 rounded-full"></span>
          </div>
          <button id="toggleButton" aria-label="Toggle incident panel" class="p-1">
            <svg id="toggleIcon" class="w-6 h-6 text-gray-500 transition-transform duration-300" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5" />
            </svg>
          </button>
        </div>

        <!-- Panel Body (This will collapse) -->
        <div id="panelBody" class="overflow-hidden">
          <!-- Incident Timeline Filter -->
          <div class="px-4 sm:px-6 lg:px-8 py-3 bg-gray-50 border-t border-b border-gray-200">
            <h4 class="text-sm font-semibold text-gray-800 mb-2">Insidente sa loob ng:</h4>
            <div class="flex flex-wrap gap-x-4 gap-y-2" id="timelineFilter">
              <div class="flex items-center">
                <input type="radio" id="6hours" name="timeline" value="6" class="h-4 w-4 text-primary focus:ring-primary border-gray-300">
                <label for="6hours" class="ml-2 block text-sm text-gray-700">6 hours</label>
              </div>
              <div class="flex items-center">
                <input type="radio" id="12hours" name="timeline" value="12" class="h-4 w-4 text-primary focus:ring-primary border-gray-300">
                <label for="12hours" class="ml-2 block text-sm text-gray-700">12 hours</label>
              </div>
              <div class="flex items-center">
                <input type="radio" id="24hours" name="timeline" value="24" checked class="h-4 w-4 text-primary focus:ring-primary border-gray-300">
                <label for="24hours" class="ml-2 block text-sm text-gray-700">24 hours</label>
              </div>
            </div>
          </div>
          
          <!-- Incident List -->
          <div class="incident-list max-h-[150px] sm:max-h-[200px] overflow-y-auto px-4 sm:px-6 lg:px-8 py-3 sm:py-4">
            <div id="incidentListContainer" class="space-y-2 sm:space-y-3">
              <div class="flex items-center justify-center py-4 sm:py-8">
                <p class="text-gray-500 text-xs sm:text-sm">Naglo-load ng mga insidente...</p>
              </div>
            </div>
          </div>
        </div>
      </div>
      <!-- [END] Collapsible Bottom Panel -->
    </div>
  </div>

  <script>
    // Barangay San Miguel boundaries
    const barangayCenter = [14.566, 121.089];
    const barangayBounds = [
        [14.5610, 121.0790],
        [14.5720, 121.0990]
    ];

    const barangaySanMiguelPolygon = [
        [14.571169819335282, 121.09453306641467],[14.569835859220277, 121.09502635719764],[14.569045450356725, 121.09466356942511],[14.569213662778509, 121.0954186355072],[14.569220591346351, 121.09624450259884],[14.56936971499384, 121.09706116503446],[14.569887101836684, 121.09800160534081],[14.570041737469168, 121.09837317252675],[14.568342645009082, 121.09829643952833],[14.56768211240518, 121.09841203934076],[14.567364481862313, 121.09848590327368],[14.563770391241889, 121.09839692415323],[14.562933760684288, 121.09835541204319],[14.56237979473606, 121.0979500881158],[14.561231732539397, 121.09436553470488],[14.562265676067128, 121.09404882344512],[14.562572868662969, 121.09043211288764],[14.563209775539235, 121.09075012504809],[14.56381021391664, 121.09045387121108],[14.564155809453865, 121.08993553316827],[14.564349886930117, 121.08883900422757],[14.564771105515959, 121.08798480672789],[14.564626635732068, 121.08724970981234],[14.564150304998321, 121.08586268291612],[14.564094063637214, 121.08488817909455],[14.564220957215625, 121.08456435917668],[14.56495086022312, 121.08433882767508],[14.565690185759792, 121.08425659248792],[14.566392820502202, 121.0838540559102],[14.566218100359038, 121.08304852675292],[14.56574792113237, 121.08239915347684],[14.56539634604438, 121.08178071874914],[14.565293382993858, 121.0812396542579],[14.565332010017627, 121.08076059372144],[14.565179102207537, 121.08018298470563],[14.566127451935415, 121.07995694422749],[14.566799149412503, 121.0791752573557],[14.5672595254903, 121.08011325801584],[14.568222417490773, 121.08090580595427],[14.56949759072208, 121.08155656857917],[14.570217680181742, 121.08194418653471],[14.568458508612323, 121.08597255836077],[14.571968946474897, 121.08783309465377],[14.571052873761289, 121.09142218353315],[14.571187071253917, 121.09452366953974]
    ];

    let incidentMap = null;
    let heatmapLayer = null;
    let markerGroup = null;
    let allIncidents = []; // Store all incidents here

    // Initialize map
    function initMap() {
        incidentMap = L.map('incidentMap', {
            center: barangayCenter,
            zoom: 16,
            minZoom: 15,
            maxZoom: 18,
            maxBounds: barangayBounds,
            maxBoundsViscosity: 1.0
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(incidentMap);

        // Add Barangay boundary
        L.polygon(barangaySanMiguelPolygon, {
            color: '#e60000',
            weight: 4,
            fillColor: '#ff0000',
            fillOpacity: 0.15,
            dashArray: '10, 15'
        }).addTo(incidentMap);
    }

    // Helper function to parse "time_ago" string into hours
    function parseTimeAgo(timeAgoStr) {
        if (!timeAgoStr) return Infinity;
        const match = timeAgoStr.match(/(\d+)\s+(minute|hour|day|week|month|year)s?/);
        if (!match) return Infinity;

        const value = parseInt(match[1], 10);
        const unit = match[2];

        switch (unit) {
            case 'minute': return value / 60;
            case 'hour': return value;
            case 'day': return value * 24;
            case 'week': return value * 24 * 7;
            case 'month': return value * 24 * 30; // Approximation
            case 'year': return value * 24 * 365; // Approximation
            default: return Infinity;
        }
    }

    // Fetch and display all incidents
    async function fetchIncidents() {
        try {
            const response = await fetch(`actions/get_public_incidents.php`);
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            const data = await response.json();
            if (data.error) throw new Error(data.error);

            allIncidents = data.incidents || [];
            allIncidents.forEach(incident => {
                incident.hours_ago = parseTimeAgo(incident.time_ago);
            });

            filterAndDisplayIncidents();
        } catch (error) {
            console.error('Error fetching incidents:', error);
            document.getElementById('incidentListContainer').innerHTML =
                '<p class="text-red-500 text-center py-4">Failed to load incidents.</p>';
        }
    }

    // Filter incidents and update the display
    function filterAndDisplayIncidents() {
        const selectedTimeline = document.querySelector('input[name="timeline"]:checked').value;
        
        const hours = parseInt(selectedTimeline, 10);
        const filteredIncidents = allIncidents.filter(incident => incident.hours_ago < hours);

        updateMap(filteredIncidents);
        updateIncidentList(filteredIncidents);
    }

    // Update map with incidents
    function updateMap(incidents) {
        if (heatmapLayer) incidentMap.removeLayer(heatmapLayer);
        if (markerGroup) incidentMap.removeLayer(markerGroup);
        markerGroup = L.layerGroup().addTo(incidentMap);

        if (!incidents || incidents.length === 0) return;

        const heatPoints = incidents.map(incident => [incident.lat, incident.lng, 1.0]);

        heatmapLayer = L.heatLayer(heatPoints, {
            radius: 30, blur: 20, maxZoom: 19, minOpacity: 0.4,
            gradient: { 0.0: 'blue', 0.3: 'cyan', 0.6: 'yellow', 0.8: 'orange', 1.0: 'red' }
        }).addTo(incidentMap);

        incidents.forEach(incident => {
            const dotIcon = L.divIcon({
                className: 'custom-dot-icon',
                html: `<div style="background-color: #ef4444; width: 10px; height: 10px; border-radius: 50%; border: 2px solid white; box-shadow: 0 0 4px rgba(0,0,0,0.3);"></div>`,
                iconSize: [14, 14]
            });
            
            let displayType = incident.type;
            if (incident.type.toLowerCase() === 'others' && incident.other_incident_details) {
                displayType = incident.other_incident_details;
            }

            const marker = L.marker([incident.lat, incident.lng], { icon: dotIcon });
            
            // <<< MODIFICATION 1: Added inline style to the <strong> tag for word wrapping >>>
            // This prevents long text without spaces from overflowing the popup container.
            marker.bindPopup(`<strong style="word-wrap: break-word;">${displayType}</strong><br><small>${incident.location}</small><br><small style="color: #666;">${incident.time_ago}</small>`);
            markerGroup.addLayer(marker);
        });
    }

    // Update incident list
    function updateIncidentList(incidents) {
        const container = document.getElementById('incidentListContainer');
        const countElement = document.getElementById('incidentCount');
        
        countElement.textContent = incidents ? `${incidents.length} insidente` : '0 insidente';
        
        if (!incidents || incidents.length === 0) {
            container.innerHTML = `<div class="text-center py-4"><p class="text-gray-500 text-sm">No incidents found for the selected time.</p></div>`;
            return;
        }

        container.innerHTML = incidents.slice(0, 10).map(incident => {
            let typeText = incident.type;
            if (incident.type.toLowerCase() === 'others' && incident.other_incident_details) {
                typeText = incident.other_incident_details;
            }
            
            const verb = ['vandalism', 'baha', 'flood'].includes(typeText.toLowerCase()) ? 'ay inireport' : 'inireport';
            const displayText = `${typeText} ${verb} ${incident.time_ago}`;
            
            return `
            <div class="bg-white p-3 sm:p-4 rounded-lg border border-gray-200 border-l-4 border-l-red-500 flex justify-between items-center gap-3 transition-all hover:shadow-sm">
                <div class="flex-1 min-w-0">
                    <div class="font-semibold text-gray-900 mb-1 text-sm leading-tight break-words">${displayText}</div>
                    <div class="text-xs text-gray-600 break-words line-clamp-2">${incident.location}</div>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <div class="w-2 h-2 bg-red-500 rounded-full"></div>
                    <div class="text-sm font-medium text-gray-700">${incident.time_display}</div>
                </div>
            </div>`;
        }).join('');
    }

    // --- NEW: Panel Toggling Logic ---
    function setupPanelToggle() {
        const panelHeader = document.getElementById('panelHeader');
        const panelBody = document.getElementById('panelBody');
        const toggleIcon = document.getElementById('toggleIcon');

        // Start with the panel open
        toggleIcon.classList.add('collapsed');

        panelHeader.addEventListener('click', () => {
            panelBody.classList.toggle('collapsed');
            toggleIcon.classList.toggle('collapsed');
            
            // Crucial: Tell the map to resize after the animation
            setTimeout(() => {
                incidentMap.invalidateSize({ animate: true });
            }, 400); // Should match the CSS transition duration
        });
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', () => {
        initMap();
        fetchIncidents();
        setupPanelToggle(); // Set up the new collapsible panel
        
        const timelineFilter = document.getElementById('timelineFilter');
        timelineFilter.addEventListener('change', filterAndDisplayIncidents);
    });
  </script>
</body>
</html>