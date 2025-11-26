<?php
    require_once 'includes/auth_checkadmin.php';
    require_once 'includes/header.php';
    require_once 'includes/AuditLogger.php';
    require_once 'includes/sidebaradmin.php';

    // Retrieve session variables
    $google_loggedin = $_SESSION['google_loggedin'];
    $google_email = $_SESSION['google_email'];
    $google_name = $_SESSION['google_name'];
    $google_picture = $_SESSION['google_picture'];
    $user_role = $_SESSION['user_role'];

    // --- Basic Page Routing ---
    // Check for the 'view' parameter in the URL. Default to 'dashboard'.
    $view = isset($_GET['view']) ? $_GET['view'] : 'dashboard';


// --- START: DATABASE CONNECTION ---
$db_server = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "p2";
$conn = "";

try {
    $conn = mysqli_connect($db_server, $db_user, $db_pass, $db_name);
} catch (mysqli_sql_exception) {
    die("Database connection failed."); 
}

// Initialize count variables. They will be calculated inside the view logic.
$this_month_count = 0;
$last_month_count = 0;
$total_count = 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Dynamic page title -->
    <title>Barangay San Miguel - <?php echo ucfirst($view); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'primary': '#0E2F65',
                        'secondary': '#1D4ED8',
                        'light-gray': '#F3F4F6',
                        'active-blue': '#BFDBFE',
                    }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body class="bg-light-gray">

    <?php
    echo '<script>';
    echo 'if (localStorage.getItem(\'sidebarState\') === \'collapsed\') {';
    echo '    document.documentElement.classList.add(\'js-sidebar-initial-collapsed\');';
    echo '}';
    echo '</script>';
    ?>

    <div class="flex h-screen overflow-hidden">
        <?php
            // Call the function to render the sidebar
            sidepanel($google_picture);
        ?>

        <!-- Main Content -->
        <div id="mainContent" class="flex-1 ml-64 flex flex-col">
            <!-- START: MODIFIED HEADER -->
            <header class="bg-primary text-white p-4 flex justify-between items-center shadow-md z-10">
                <div class="flex items-center">
                    <!-- Hamburger Toggle Button -->
                    <button id="sidebarToggle" class="mr-4 text-white hover:text-gray-300">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                     <!-- Dynamic Header Title -->
                    <h1 class="text-3xl font-bold"><?php echo ($view === 'dashboard') ? 'Blotter Dashboard' : 'Incident Dashboard'; ?></h1>
                    
                    <!-- NEW: Relocated Navigation Button -->
                    <div class="ml-8">
                        <?php if ($view === 'dashboard'): ?>
                            <a href="?view=duplicate" class="bg-secondary text-white font-bold py-2 px-4 rounded hover:bg-blue-800 transition duration-300 text-sm">
                                Go to Incident Dashboard &rarr;
                            </a>
                        <?php elseif ($view === 'duplicate'): ?>
                             <a href="?view=dashboard" class="bg-gray-600 text-white font-bold py-2 px-4 rounded hover:bg-gray-700 transition duration-300 text-sm">
                                &larr; Back to Blotter Dashboard
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <img src="pics/Pasig.png" alt="Pasig Logo" class="h-12 object-contain">
                    <img src="pics/Pasig circle.png" alt="Pasig Circle Logo" class="h-12 object-contain">
                </div>
            </header>
            <!-- END: MODIFIED HEADER -->

            <main class="p-6 flex-1 overflow-y-auto">

            <!-- This is the main conditional block. It checks the $view variable. -->
            <?php if ($view === 'dashboard'): ?>
                
                <?php
                    // --- Calculate stats ONLY for the Blotter Dashboard ---
                    $this_month_sql = "SELECT COUNT(*) as count FROM complaints WHERE MONTH(incident_datetime) = MONTH(CURDATE()) AND YEAR(incident_datetime) = YEAR(CURDATE())";
                    $this_month_result = mysqli_query($conn, $this_month_sql);
                    $this_month_count = mysqli_fetch_assoc($this_month_result)['count'] ?? 0;

                    $last_month_sql = "SELECT COUNT(*) as count FROM complaints WHERE YEAR(incident_datetime) = YEAR(CURDATE() - INTERVAL 1 MONTH) AND MONTH(incident_datetime) = MONTH(CURDATE() - INTERVAL 1 MONTH)";
                    $last_month_result = mysqli_query($conn, $last_month_sql);
                    $last_month_count = mysqli_fetch_assoc($last_month_result)['count'] ?? 0;

                    $total_sql = "SELECT COUNT(*) as count FROM complaints";
                    $total_result = mysqli_query($conn, $total_sql);
                    $total_count = mysqli_fetch_assoc($total_result)['count'] ?? 0;
                ?>

                <!-- START: ORIGINAL DASHBOARD HTML -->
                
                <!-- Stat Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
                    <div class="bg-white p-6 rounded-xl shadow-md flex items-center space-x-4 transition hover:shadow-lg">
                        <div class="bg-gray-100 p-3 rounded-lg"><svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg></div>
                        <div>
                            <p class="text-gray-600">This Month Blotter Report</p>
                            <p class="text-3xl font-bold text-gray-800"><?php echo $this_month_count; ?></p>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-xl shadow-md flex items-center space-x-4 transition hover:shadow-lg">
                        <div class="bg-gray-100 p-3 rounded-lg"><svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg></div>
                        <div>
                            <p class="text-gray-600">Last Month Blotter Report</p>
                            <p class="text-3xl font-bold text-gray-800"><?php echo $last_month_count; ?></p>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-xl shadow-md flex items-center space-x-4 transition hover:shadow-lg">
                        <div class="bg-gray-100 p-3 rounded-lg"><svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg></div>
                        <div>
                            <p class="text-gray-600">Total Blotter Report</p>
                            <p class="text-3xl font-bold text-gray-800"><?php echo $total_count; ?></p>
                        </div>
                    </div>
                </div>
                <!-- Main Chart and Trends Row -->
                <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 mb-6">
                    <div class="lg:col-span-3 bg-white p-6 rounded-xl shadow-md h-[450px] flex flex-col">
                        <div class="flex justify-between items-center mb-4 gap-4">
                            <h3 class="text-lg font-semibold text-gray-700 shrink-0">Blotter Report Overview</h3>
                            <div class="flex items-center gap-2">
                                <select id="yearSelector" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2">
                                    <?php
                                        $currentYear = date('Y');
                                        // MODIFIED: Loop now ends at 2020
                                        for ($year = $currentYear; $year >= 2020; $year--) {
                                            echo "<option value='{$year}'" . ($year == $currentYear ? ' selected' : '') . ">{$year}</option>";
                                        }
                                    ?>
                                </select>
                                <select id="monthSelector" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2">
                                    <?php
                                        $currentMonth = date('n');
                                        for ($m = 1; $m <= 12; $m++) {
                                            $monthName = date('F', mktime(0, 0, 0, $m, 10));
                                            echo "<option value='{$m}'" . ($m == $currentMonth ? ' selected' : '') . ">{$monthName}</option>";
                                        }
                                    ?>
                                </select>
                                <div id="filter-buttons" class="flex space-x-2 p-1 bg-gray-200 rounded-lg">
                                    <button id="monthlyBtn" class="filter-btn px-3 py-1 text-sm font-medium rounded-md focus:outline-none">Monthly</button>
                                    <button id="yearlyBtn" class="filter-btn px-3 py-1 text-sm font-medium rounded-md focus:outline-none">Yearly</button>
                                </div>
                            </div>
                        </div>
                        <div class="relative flex-1"><canvas id="lineChart"></canvas></div>
                    </div>
                    <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow-md h-[450px] flex flex-col">
                        <h3 class="text-lg font-semibold mb-4 text-center text-gray-700">Blotter Distribution</h3>
                        <div class="relative flex-1"><canvas id="doughnutChart"></canvas></div>
                    </div>
                </div>

                <!-- START: Complaints Heatmap -->
                <div class="bg-white p-6 rounded-xl shadow-md mb-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-700">Complaints Heatmap</h3>
                        <div class="flex items-center gap-2">
                            <select id="heatmapYearSelector" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2">
                                <option value="">All Years</option>
                                <?php
                                    $currentYear = date('Y');
                                    // MODIFIED: Loop now ends at 2020
                                    for ($year = $currentYear; $year >= 2020; $year--) {
                                        echo "<option value='{$year}'>{$year}</option>";
                                    }
                                ?>
                            </select>
                            <select id="heatmapMonthSelector" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2">
                                <option value="">All Months</option>
                                <?php
                                    for ($m = 1; $m <= 12; $m++) {
                                        $monthName = date('F', mktime(0, 0, 0, $m, 10));
                                        echo "<option value='{$m}'>{$monthName}</option>";
                                    }
                                ?>
                            </select>
                            <select id="heatmapDaySelector" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2">
                                <option value="">All Days</option>
                                <?php
                                    for ($d = 1; $d <= 31; $d++) {
                                        echo "<option value='{$d}'>{$d}</option>";
                                    }
                                ?>
                            </select>
                            <div class="flex items-center gap-2">
                                <span class="text-sm text-gray-700">Heat:</span>
                                <button id="heatmapToggle" type="button" class="relative inline-flex h-6 w-11 items-center rounded-full bg-gray-300 transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2" aria-label="Toggle heatmap overlay">
                                    <span id="heatmapToggleText" class="inline-block h-4 w-4 translate-x-1 transform rounded-full bg-white transition-transform duration-200"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                    <p class="text-sm text-gray-500 mb-4">Visual representation of individual complaints (1 dot per complaint)</p>
                    <div class="bg-gray-50 p-3 rounded-lg mb-3">
                        <p class="text-xs font-semibold text-gray-700 mb-2">Legend:</p>
                        <div class="flex flex-wrap gap-3 text-xs items-center">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full border-2 border-white shadow" style="background-color: #ef4444;"></div>
                                <span>Individual complaint</span>
                            </div>
                        </div>
                    </div>
                    <div id="heatmapContainer" style="height: 600px; border-radius: 8px; overflow: hidden;"></div>
                    <div id="heatmapStats" class="mt-4 flex items-center justify-between text-sm text-gray-600">
                        <span>Total complaints displayed: <strong id="heatmapCount">0</strong></span>
                    </div>
                </div>
                <!-- END: Complaints Heatmap -->

                <!-- START: New Top Incidents Card -->
                <div class="bg-white p-6 rounded-xl shadow-md">
                    <h3 class="text-lg font-semibold text-gray-700 mb-4">Top Blotter (<span id="incident-period">Monthly</span>)</h3>
                    <div id="topIncidentsList" class="space-y-4">
                        <!-- Content will be generated by JavaScript -->
                    </div>
                </div>
                <!-- END: New Top Incidents Card -->

                
                <!-- END: ORIGINAL DASHBOARD HTML -->


            <?php elseif ($view === 'duplicate'): ?>
            
                <?php
                    // --- Calculate stats ONLY for the Incident Dashboard ---
                    $this_month_sql = "SELECT COUNT(*) as count FROM incident_report WHERE MONTH(report_timestamp) = MONTH(CURDATE()) AND YEAR(report_timestamp) = YEAR(CURDATE())";
                    $this_month_result = mysqli_query($conn, $this_month_sql);
                    $this_month_count = mysqli_fetch_assoc($this_month_result)['count'] ?? 0;

                    $last_month_sql = "SELECT COUNT(*) as count FROM incident_report WHERE YEAR(report_timestamp) = YEAR(CURDATE() - INTERVAL 1 MONTH) AND MONTH(report_timestamp) = MONTH(CURDATE() - INTERVAL 1 MONTH)";
                    $last_month_result = mysqli_query($conn, $last_month_sql);
                    $last_month_count = mysqli_fetch_assoc($last_month_result)['count'] ?? 0;

                    $total_sql = "SELECT COUNT(*) as count FROM incident_report";
                    $total_result = mysqli_query($conn, $total_sql);
                    $total_count = mysqli_fetch_assoc($total_result)['count'] ?? 0;
                ?>

                <!-- START: DUPLICATE PAGE HTML -->
                
                <!-- Stat Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
                    <div class="bg-white p-6 rounded-xl shadow-md flex items-center space-x-4 transition hover:shadow-lg">
                        <div class="bg-gray-100 p-3 rounded-lg"><svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg></div>
                        <div>
                            <p class="text-gray-600">This Month Incident Report</p>
                            <p class="text-3xl font-bold text-gray-800"><?php echo $this_month_count; ?></p>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-xl shadow-md flex items-center space-x-4 transition hover:shadow-lg">
                        <div class="bg-gray-100 p-3 rounded-lg"><svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg></div>
                        <div>
                            <p class="text-gray-600">Last Month Incident Report</p>
                            <p class="text-3xl font-bold text-gray-800"><?php echo $last_month_count; ?></p>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-xl shadow-md flex items-center space-x-4 transition hover:shadow-lg">
                        <div class="bg-gray-100 p-3 rounded-lg"><svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg></div>
                        <div>
                            <p class="text-gray-600">Total Incident Report</p>
                            <p class="text-3xl font-bold text-gray-800"><?php echo $total_count; ?></p>
                        </div>
                    </div>
                </div>
                <!-- Main Chart Row - Full Width -->
                <div class="bg-white p-6 rounded-xl shadow-md h-[450px] flex flex-col mb-6">
                    <div class="flex justify-between items-center mb-4 gap-4">
                        <h3 class="text-lg font-semibold text-gray-700 shrink-0">Incident Report Overview</h3>
                        <div class="flex items-center gap-2">
                            <select id="yearSelector" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2">
                                <?php
                                    $currentYear = date('Y');
                                    // MODIFIED: Loop now ends at 2020
                                    for ($year = $currentYear; $year >= 2020; $year--) {
                                        echo "<option value='{$year}'" . ($year == $currentYear ? ' selected' : '') . ">{$year}</option>";
                                    }
                                ?>
                            </select>
                            <select id="monthSelector" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2">
                                <?php
                                    $currentMonth = date('n');
                                    for ($m = 1; $m <= 12; $m++) {
                                        $monthName = date('F', mktime(0, 0, 0, $m, 10));
                                        echo "<option value='{$m}'" . ($m == $currentMonth ? ' selected' : '') . ">{$monthName}</option>";
                                    }
                                ?>
                            </select>
                            <div id="filter-buttons" class="flex space-x-2 p-1 bg-gray-200 rounded-lg">
                                <button id="monthlyBtn" class="filter-btn px-3 py-1 text-sm font-medium rounded-md focus:outline-none">Monthly</button>
                                <button id="yearlyBtn" class="filter-btn px-3 py-1 text-sm font-medium rounded-md focus:outline-none">Yearly</button>
                            </div>
                        </div>
                    </div>
                    <div class="relative flex-1"><canvas id="lineChart"></canvas></div>
                </div>

                <!-- Status Charts Row - Two Bar Charts Side by Side -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                    <div class="bg-white p-6 rounded-xl shadow-md h-[450px] flex flex-col">
                        <h3 class="text-lg font-semibold text-gray-700 mb-4">Incident Status (Simple)</h3>
                        <div class="relative flex-1"><canvas id="incidentStatusBarChartSimple"></canvas></div>
                    </div>
                    <div class="bg-white p-6 rounded-xl shadow-md h-[450px] flex flex-col">
                        <h3 class="text-lg font-semibold text-gray-700 mb-4">Residency</h3>
                        <div class="relative flex-1"><canvas id="incidentStatusBarChartDetailed"></canvas></div>
                    </div>
                </div>

                <!-- START: Incidents Heatmap -->
                <div class="bg-white p-6 rounded-xl shadow-md mb-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-700">Incidents Heatmap</h3>
                        <div class="flex items-center gap-2">
                            <select id="heatmapYearSelector" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2">
                                <option value="">All Years</option>
                                <?php
                                    $currentYear = date('Y');
                                    // MODIFIED: Loop now ends at 2020
                                    for ($year = $currentYear; $year >= 2020; $year--) {
                                        echo "<option value='{$year}'>{$year}</option>";
                                    }
                                ?>
                            </select>
                            <select id="heatmapMonthSelector" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2">
                                <option value="">All Months</option>
                                <?php
                                    for ($m = 1; $m <= 12; $m++) {
                                        $monthName = date('F', mktime(0, 0, 0, $m, 10));
                                        echo "<option value='{$m}'>{$monthName}</option>";
                                    }
                                ?>
                            </select>
                            <select id="heatmapDaySelector" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2">
                                <option value="">All Days</option>
                                <?php
                                    for ($d = 1; $d <= 31; $d++) {
                                        echo "<option value='{$d}'>{$d}</option>";
                                    }
                                ?>
                            </select>
                            <div class="flex items-center gap-2">
                                <span class="text-sm text-gray-700">Heat:</span>
                                <button id="heatmapToggle" type="button" class="relative inline-flex h-6 w-11 items-center rounded-full bg-gray-300 transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2" aria-label="Toggle heatmap overlay">
                                    <span id="heatmapToggleText" class="inline-block h-4 w-4 translate-x-1 transform rounded-full bg-white transition-transform duration-200"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                    <p class="text-sm text-gray-500 mb-4">Visual representation of individual incidents (1 dot per incident)</p>
                    <div class="bg-gray-50 p-3 rounded-lg mb-3">
                        <p class="text-xs font-semibold text-gray-700 mb-2">Legend:</p>
                        <div class="flex flex-wrap gap-3 text-xs items-center">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full border-2 border-white shadow" style="background-color: #ef4444;"></div>
                                <span>Individual incident</span>
                            </div>
                        </div>
                    </div>
                    <div id="heatmapContainer" style="height: 600px; border-radius: 8px; overflow: hidden;"></div>
                    <div id="heatmapStats" class="mt-4 flex items-center justify-between text-sm text-gray-600">
                        <span>Total Incidents displayed: <strong id="heatmapCount">0</strong></span>
                    </div>
                </div>
                <!-- END: Incidents Heatmap -->

                <!-- START: New Top Incidents Card -->
                <div class="bg-white p-6 rounded-xl shadow-md">
                    <h3 class="text-lg font-semibold text-gray-700 mb-4">Top Incidents (<span id="incident-period">Monthly</span>)</h3>
                    <div id="topIncidentsList" class="space-y-4">
                        <!-- Content will be generated by JavaScript -->
                    </div>
                </div>
                <!-- END: New Top Incidents Card -->

                <!-- END: DUPLICATE PAGE HTML -->
            <?php endif; ?>
            
            <?php
                // Close the database connection at the end of the main content
                mysqli_close($conn);
            ?>

            </main>
        </div>
    </div>
    
    <!-- ✅ Detailed View Modal -->
    <div
  id="detailsModal"
  class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50"
>
  <div
    id="modalContent"
    class="relative top-20 mx-auto p-5 border w-full max-w-3xl shadow-lg rounded-md bg-white max-h-[80vh] overflow-y-auto"
  >
    <!-- ✅ Title Bar -->
    <div
      class="flex justify-between items-center pb-3 border-b top-0 bg-white z-20 shadow-sm"
    >
      <h2 class="text-2xl font-bold text-gray-900">
        Case No # <span id="modal_case_no"></span>
      </h2>
      <button
        id="closeModalButton"
        class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
      >
        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
          <path
            fill-rule="evenodd"
            d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
            clip-rule="evenodd"
          ></path>
        </svg>
      </button>
    </div>

    <!-- ✅ Modal Body -->
    <div class="mt-4 space-y-4 text-left">
      <!-- Incident Information -->
      <h4 class="text-lg font-semibold text-black-700 border-b pb-2"> Incident Information</h4>
      <div>
        <strong>Petsa/Oras ng Insidente:</strong>
        <span id="modal_incident_datetime" class="text-black-600"></span>
      </div>
      <div>
        <strong>Lugar ng pinangyarihan:</strong>
        <p>
        <span id="modal_incident_location" class="text-black-600"></span>
        </p>
      </div>
      <div>
        <strong>Nagrereklamo:</strong>
        <span id="modal_complainant" class="text-black-600"></span>
      </div>
      <div>
        <strong>Biktima:</strong>
        <span id="modal_victim" class="text-black-600"></span>
      </div>
      <div>
        <strong>Maikling Salaysay ng Reklamo:</strong>
        <p
          id="modal_complaint_description"
          class="text-black-600 mt-1 text-sm bg-black-50 p-2 rounded-md"
        ></p>
      </div>

      <!-- Model Prediction & Recommendation -->
      <h4 class="text-lg font-semibold text-black-700 border-b pb-2 mt-6">
        Main Aspect & Recommendation
      </h4>
      <div>
        <strong>Predicted Aspect:</strong>
        <span id="modal_prediction_label" class="text-black-800 font-bold"></span>
      </div>
      <div>
        <strong>Confidence Score:</strong>
        <span id="modal_prediction_confidence" class="text-black-600"></span>
      </div>
      <div>
        <strong>Recommendation:</strong>
        <p>
        <span id="modal_recommendation" class="text-black-600"></span>
        </p>
      </div>
    
        <h4 class="text-lg font-semibold text-black-700 border-b pb-2 mt-6">
        Top 5 Aspect & Recommendation
      </h4>
      <!-- Predicted Aspects -->
      <div class="text-left mt-6">
        <ul
          id="modal_top_predictions"
          class="mt-2 text-sm text-black-600 space-y-1 list-none"
        ></ul>
      </div>
    </div>
  </div>
</div>


    <!-- Option 1: from CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Leaflet for Heatmap -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
    <script src="js/sidebar.js" defer></script>
    
    <!-- Conditionally load the correct chart script -->
    <?php if ($view === 'dashboard'): ?>
        <script src="js/charts_Blotter.js" defer></script>
    <?php elseif ($view === 'duplicate'): ?>
        <script src="js/charts_Incident.js" defer></script>
    <?php endif; ?>
    
    

    <script>
        // This variable tells heatmap.js which type of data to fetch.
        // It's 'blotter' for the dashboard view and 'incident' for the duplicate/incident view.
        const heatmapDataType = '<?php echo $view === "dashboard" ? "blotter" : "incident"; ?>';
    </script>
    <script src="js/heatmap.js" defer></script>

    <script>
    if (localStorage.getItem('sidebarState') === 'collapsed') {
        document.documentElement.classList.add('sidebar-collapsed');
    }

      const modal = document.getElementById("detailsModal");
  const modalContent = document.getElementById("modalContent");
  const closeModalButton = document.getElementById("closeModalButton");

  // Close when clicking the X
  closeModalButton.addEventListener("click", () => {
    modal.classList.add("hidden");
  });

  // Close when clicking outside modal content
  modal.addEventListener("click", (event) => {
    if (!modalContent.contains(event.target)) {
      modal.classList.add("hidden");
    }
  });
    </script>
</body>
</html>