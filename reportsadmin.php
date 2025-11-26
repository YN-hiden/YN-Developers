<?php

    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

    require_once 'includes/auth_checkadmin.php';
    require_once 'includes/header.php';
    require_once 'includes/AuditLogger.php'; // Included for blotter functionality
    require_once 'includes/sidebaradmin.php';


    // --- DATABASE CONNECTION ---
    $servername = "localhost";
    $username = "root";
    $password = "";
    $database = "p2";
    $conn = new mysqli($servername, $username, $password, $database);

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // --- SHARED SESSION & HELPER FUNCTIONS ---
    $google_picture = $_SESSION['google_picture'] ?? '';
    $google_name = $_SESSION['google_name'] ?? '';
    
    $message = '';
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        unset($_SESSION['message']); // Clear the message after use
    }

    function format_time_h12($time_24) {
        return date("h:i A", strtotime($time_24));
    }

    function truncate_text($text, $max_length = 15) {
        if (strlen($text) > $max_length) {
            return substr($text, 0, $max_length) . '...';
        }
        return $text;
    }

    // --- TAB & VIEW DETERMINATION ---
    $active_tab = isset($_GET['tab']) && $_GET['tab'] === 'incidents' ? 'incidents' : 'blotter';

    // --- INITIALIZE VARIABLES FOR BOTH TABS ---
    // Blotter variables
    $blotter_result = null;
    $blotter_total_pages = 1;
    $blotter_page = 1;
    $blotter_query_string = '';
    $is_archive_mode = false;
    $blotter_search_query = '';
    $blotter_start_date = '';
    $blotter_end_date = '';

    // Incident variables
    $incident_result = null;
    $incident_total_pages = 1;
    $incident_page = 1;
    $incident_query_string = '';
    $incident_view = 'resident';
    $incident_search_query = '';
    $incident_start_date = '';
    $incident_end_date = '';


    // --- LOGIC DISPATCHER BASED ON ACTIVE TAB ---
    if ($active_tab === 'blotter') {
        // --- BLOTTER RECORDS LOGIC (from reportsadmin.php) ---
        $is_archive_mode = isset($_GET['mode']) && $_GET['mode'] === 'archive';
        $base_table = 'complaints';

        $limit = 7;
        $blotter_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $offset = ($blotter_page - 1) * $limit;

        $blotter_search_query = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
        $blotter_start_date = isset($_GET['start_date']) ? $conn->real_escape_string($_GET['start_date']) : '';
        $blotter_end_date = isset($_GET['end_date']) ? $conn->real_escape_string($_GET['end_date']) : '';

        $where_clauses = ["is_archived = " . ($is_archive_mode ? '1' : '0')];
        $query_params = ['tab' => 'blotter'];

        if ($is_archive_mode) $query_params['mode'] = 'archive';
        if (!empty($blotter_search_query)) {
            $where_clauses[] = "(case_no LIKE '%$blotter_search_query%' OR complainant_first_name LIKE '%$blotter_search_query%' OR complainant_last_name LIKE '%$blotter_search_query%' OR complaint_description LIKE '%$blotter_search_query%' OR desk_officer_name LIKE '%$blotter_search_query%')";
            $query_params['search'] = $blotter_search_query;
        }
        if (!empty($blotter_start_date)) {
            $where_clauses[] = "incident_datetime >= '$blotter_start_date 00:00:00'";
            $query_params['start_date'] = $blotter_start_date;
        }
        if (!empty($blotter_end_date)) {
            $where_clauses[] = "incident_datetime <= '$blotter_end_date 23:59:59'";
            $query_params['end_date'] = $blotter_end_date;
        }

        $where_sql = " WHERE " . implode(" AND ", $where_clauses);
        $blotter_query_string = http_build_query($query_params);
        if (!empty($blotter_query_string)) $blotter_query_string = '&' . $blotter_query_string;

        $total_sql = "SELECT COUNT(*) AS total FROM $base_table" . $where_sql;
        $total_result = $conn->query($total_sql);
        $total_rows = $total_result->fetch_assoc()['total'];
        $blotter_total_pages = ceil($total_rows / $limit);

        // --- MODIFIED SQL QUERY WITH CORRECT SORTING ---
        $sql = "SELECT case_no, complainant_first_name, complainant_last_name, incident_datetime, complaint_description, desk_officer_name, received_datetime 
                FROM $base_table " . $where_sql . " 
                ORDER BY 
                    CAST(SUBSTRING_INDEX(case_no, '-', 1) AS UNSIGNED) DESC, 
                    CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(case_no, '-', 3), '-', -1) AS UNSIGNED) DESC, 
                    CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(case_no, '-', 2), '-', -1) AS UNSIGNED) DESC, 
                    CAST(SUBSTRING_INDEX(case_no, '-', -1) AS UNSIGNED) DESC 
                LIMIT $limit OFFSET $offset";
        $blotter_result = $conn->query($sql);

    } else {
        // --- COMMUNITY INCIDENT REPORTS LOGIC ---
        $incident_view = isset($_GET['view']) && $_GET['view'] === 'non_resident' ? 'non_resident' : 'resident';
        $rows_per_page = 6;
        $incident_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
        $offset = ($incident_page - 1) * $rows_per_page;

        $incident_search_query = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
        $incident_start_date = isset($_GET['start_date']) ? $conn->real_escape_string($_GET['start_date']) : '';
        $incident_end_date = isset($_GET['end_date']) ? $conn->real_escape_string($_GET['end_date']) : '';

        $where_clauses = ($incident_view === 'resident') ? ["is_resident = 1"] : ["is_resident = 0"];
        $where_clauses[] = "is_accepted = 0 AND is_rejected = 0"; // Only show pending incidents
        $query_params = ['tab' => 'incidents'];

        if ($incident_view === 'non_resident') $query_params['view'] = 'non_resident';
        if (!empty($incident_search_query)) {
            $where_clauses[] = "(location LIKE '%$incident_search_query%' OR incident_type LIKE '%$incident_search_query%' OR other_incident_details LIKE '%$incident_search_query%')";
            $query_params['search'] = $incident_search_query;
        }
        if (!empty($incident_start_date)) {
            $where_clauses[] = "DATE(report_timestamp) >= '$incident_start_date'";
            $query_params['start_date'] = $incident_start_date;
        }
        if (!empty($incident_end_date)) {
            $where_clauses[] = "DATE(report_timestamp) <= '$incident_end_date'";
            $query_params['end_date'] = $incident_end_date;
        }
        
        $where_sql = " WHERE " . implode(" AND ", $where_clauses);
        $incident_query_string = http_build_query($query_params);
        if (!empty($incident_query_string)) $incident_query_string = '&' . $incident_query_string;

        $total_reports_sql = "SELECT COUNT(*) AS total FROM incident_report" . $where_sql;
        $total_reports_result = $conn->query($total_reports_sql);
        $total_rows = $total_reports_result->fetch_assoc()['total'];
        $incident_total_pages = ceil($total_rows / $rows_per_page);
        
        $reports_sql = "SELECT report_id, location, incident_type, other_incident_details, incident_time, front_id_image, back_id_image, report_timestamp FROM incident_report " . $where_sql . " ORDER BY report_timestamp DESC LIMIT $rows_per_page OFFSET $offset";
        $incident_result = $conn->query($reports_sql);
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay San Miguel Reports</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { 'primary': '#0E2F65', 'secondary': '#1D4ED8', 'light-gray': '#F3F4F6', 'active-blue': '#BFDBFE' }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/main.css">
    <style>
        body { font-family: 'Poppins', sans-serif; }
        .clickable-row:hover { background-color: #f0f0f0; cursor: pointer; }
        [data-tooltip]:hover::after {
            content: attr(data-tooltip); position: absolute; background-color: #333; color: #fff;
            padding: 5px 10px; border-radius: 4px; white-space: nowrap; z-index: 50;
            left: 50%; transform: translateX(-50%) translateY(calc(-100% - 5px));
        }
        [data-tooltip] { position: relative; }
        #image-container { width: 90vw; height: 90vh; overflow: hidden; display: flex; justify-content: center; align-items: center; }
        #modal-image { max-width: none; max-height: none; cursor: grab; user-select: none; }
        #modal-image.grabbing { cursor: grabbing; }
        .tab-link { padding: 0.75rem 1.5rem; font-weight: 500; color: #4B5563; border-bottom: 3px solid transparent; transition: all 0.2s ease-in-out; }
        .tab-link:hover { color: #0E2F65; }
        .tab-link.active { color: #0E2F65; border-bottom-color: #1D4ED8; }

        #incident-map-modal, #blotter-map-modal {
            height: 250px;
            width: 100%;
            border-radius: 8px;
            border: 1px solid #ccc;
            margin-bottom: 1rem;
            z-index: 10;
        }

        /* --- REVISED STYLES FOR PDF FORMATTING --- */
        .pdf-container {
            width: 8.5in;
            min-height: 11in;
            padding: 0.5in;
            background: white;
            box-sizing: border-box;
            color: #000;
            font-family: 'Times New Roman', Times, serif;
            font-size: 11px;
        }
        .pdf-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        .pdf-header .logo-left { width: 75px; height: auto; }
        .pdf-header .logo-right { width: 75px; height: auto; }
        .pdf-header .header-text { text-align: center; flex-grow: 1; }
        .pdf-header .header-text h1 { font-size: 18px; font-weight: bold; margin: 0; padding: 0; }
        .pdf-header .header-text p { font-size: 14px; margin: 0; padding: 0; }
        .pdf-title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 20px; /* Increased space before the first line */
            padding-bottom: 5px;
        }
        .pdf-main-layout {
             border-top: 2px solid #000; /* Thicker main border */
             border-bottom: 2px solid #000; /* Thicker main border */
             padding: 12px 0; /* Added more vertical padding */
        }
        .party-section {
            border-top: 1.5px solid #000; /* Medium thickness for section separation */
            padding-top: 12px; /* Increased space after the separator line */
            margin-top: 12px; /* Added space before the separator line */
            margin-bottom: 12px;
        }
        .pdf-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 10px;
            width: 100%;
        }
        .pdf-field-group {
            display: flex;
            align-items: baseline;
        }
        .pdf-field-group.full-width { width: 100%; }
        .pdf-field-group span:first-child { white-space: nowrap; padding-right: 5px; }
        .pdf-data-field {
            border-bottom: 1px solid #000;
            flex-grow: 1;
            min-height: 16px;
            padding-left: 5px;
            font-weight: bold;
        }
        .party-top-row, .party-bottom-row {
            display: flex;
            justify-content: space-between;
            width: 100%;
            margin-bottom: 10px;
        }
        .narrative-section {
            margin-top: 20px; /* Increased space after the last line */
            border: 1px solid #000;
            padding: 10px;
        }
        .narrative-section p { margin: 0; }
        .narrative-box {
            margin-top: 5px;
            min-height: 100px;
            font-size: 11px;
        }
        .pdf-footer-grid {
            display: grid;
            grid-template-columns: 48% 48%;
            justify-content: space-between;
            margin-top: 40px;
            row-gap: 0;
            grid-template-areas:
                "content-left content-right"
                "sig-left sig-right"
                "cap-left cap-right";
        }
        .footer-content-left {
            grid-area: content-left;
            margin-bottom: 0;
        }
        .footer-content-right {
            grid-area: content-right;
            font-size: 10px;
            text-align: justify;
            margin-bottom: 0;
        }
        .footer-sig-left { grid-area: sig-left; }
        .footer-sig-right { grid-area: sig-right; }
        .footer-cap-left { grid-area: cap-left; }
        .footer-cap-right { grid-area: cap-right; }

        .signature-line {
            border-bottom: 1px solid #000;
            min-height: 30px;
            margin-top: 5px;
            text-align: center;
            font-weight: bold;
            padding-top: 5px;
        }
        .signature-caption {
            text-align: center;
            margin-top: 2px;
        }
    </style>
</head>
<body class="bg-light-gray">

    <div class="flex h-screen overflow-hidden">
        <?php sidepanel($google_picture); ?>

        <!-- Main Content -->
        <div id="mainContent" class="flex-1 ml-64 flex flex-col">
            <!-- Global Message Container -->
            <div id="global-message"class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-[100] transition-all duration-300 ease-out transform opacity-0 scale-95 hidden">
                <div class="px-6 py-3 rounded-lg shadow-lg text-white text-center w-auto max-w-lg bg-gray-800">
                    <span id="global-message-text" class="font-medium"></span>
                </div>
            </div>
            
            <!-- Top Header -->
            <header class="bg-primary text-white p-4 flex justify-between items-center shadow-md z-10">
                <div class="flex items-center">
                    <button id="sidebarToggle" class="mr-4 text-white hover:text-gray-300">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
                    </button>
                    <h1 id="main-header-title" class="text-3xl font-bold">
                        <?php
                            if ($active_tab === 'blotter') {
                                echo 'Blotter Records (' . ($is_archive_mode ? 'Archived' : 'Active') . ')';
                            } else {
                                echo 'Pending Community Incidents (' . ($incident_view === 'resident' ? 'Resident' : 'Non-Resident') . ')';
                            }
                        ?>
                    </h1>
                </div>
                <div class="flex items-center space-x-4">
                    <img src="pics/Pasig.png" alt="Pasig Logo" class="h-12 object-contain">
                    <img src="pics/Pasig circle.png" alt="Pasig Circle Logo" class="h-12 object-contain">
                </div>
            </header>

            <main class="p-6 flex-1 overflow-y-auto">
                <!-- Tab Navigation -->
                <div class="border-b border-gray-200 mb-6">
                    <nav class="flex -mb-px" aria-label="Tabs">
                        <a href="?tab=blotter" class="tab-link <?= $active_tab === 'blotter' ? 'active' : '' ?>">Blotter</a>
                        <a href="?tab=incidents" class="tab-link <?= $active_tab === 'incidents' ? 'active' : '' ?>">Community Incidents</a>
                    </nav>
                </div>

                <!-- Blotter Records Container -->
                <div id="blotter-container" class="<?= $active_tab === 'blotter' ? '' : 'hidden' ?>">
                    <div class="bg-white p-6 rounded-xl shadow-md">
                        <div class="flex flex-col md:flex-row items-center justify-between mb-4 gap-4">
                            <div class="relative w-full md:w-1/3">
                                <input type="text" id="search-input-blotter" placeholder="Search by Case No, Complainant..." class="w-full pl-10 pr-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary" value="<?= htmlspecialchars($blotter_search_query) ?>">
                                <svg class="absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>
                            <div class="flex flex-col sm:flex-row w-full md:w-auto gap-4">
                                <input type="date" id="start-date-blotter" class="border rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" value="<?= htmlspecialchars($blotter_start_date) ?>">
                                <input type="date" id="end-date-blotter" class="border rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" value="<?= htmlspecialchars($blotter_end_date) ?>">
                            </div>
                            <div class="flex-grow flex justify-end gap-4">
                                <button id="archive-toggle-btn" class="w-32 h-10 flex items-center justify-center rounded-lg <?= $is_archive_mode ? 'bg-green-500 text-white hover:bg-green-600' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
                                    <?= $is_archive_mode ? 'View Active' : 'View Archived' ?>
                                </button>
                                <button id="apply-filters-blotter" class="w-32 h-10 bg-blue-500 text-white rounded-lg hover:bg-blue-600">Apply Filters</button>
                                <button id="clear-filters-blotter" class="w-32 h-10 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">Clear Filters</button>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full bg-white table-fixed">
                                <thead class="bg-gray-50"><tr class="text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <th class="px-6 py-3 w-[15%]">Case No.</th>
                                    <th class="px-6 py-3 w-[20%]">Complainant</th>
                                    <th class="px-6 py-3 w-[15%]">Date of Incident</th>
                                    <th class="px-6 py-3 w-[30%]">Type of Incident</th>
                                    <th class="px-6 py-3 w-[20%]">Desk Officer</th>
                                </tr></thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php if ($blotter_result && $blotter_result->num_rows > 0): ?>
                                        <?php while ($row = $blotter_result->fetch_assoc()): ?>
                                            <tr class="clickable-row" data-case-no="<?= htmlspecialchars($row['case_no']) ?>" data-archived="<?= $is_archive_mode ? 'true' : 'false' ?>" data-received-datetime="<?= htmlspecialchars($row['received_datetime']) ?>">
                                                <td class="px-6 py-4 text-sm font-medium text-gray-900 truncate"><?= htmlspecialchars($row['case_no']) ?></td>
                                                <td class="px-6 py-4 text-sm text-gray-600 truncate"><?= htmlspecialchars($row['complainant_first_name'] . ' ' . $row['complainant_last_name']) ?></td>
                                                <td class="px-6 py-4 text-sm text-gray-600 truncate"><?= date('Y-m-d', strtotime($row['incident_datetime'])) ?></td>
                                                <td class="px-6 py-4 text-sm text-gray-600 truncate"><span class="block max-w-full overflow-hidden text-ellipsis whitespace-nowrap" data-tooltip="<?= htmlspecialchars($row['complaint_description']) ?>"><?= truncate_text(htmlspecialchars($row['complaint_description']), 20) ?></span></td>
                                                <td class="px-6 py-4 text-sm text-gray-600"><?= htmlspecialchars($row['desk_officer_name'] ?? 'N/A') ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5" class="text-center px-6 py-4 text-gray-500">No blotter records found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="flex justify-center mt-6">
                             <div class="flex space-x-2">
                                <a href="?page=<?= max(1, $blotter_page - 1) . $blotter_query_string ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 <?= ($blotter_page <= 1) ? 'opacity-50 cursor-not-allowed' : '' ?>">Previous</a>
                                <a href="?page=<?= min($blotter_total_pages, $blotter_page + 1) . $blotter_query_string ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 <?= ($blotter_page >= $blotter_total_pages) ? 'opacity-50 cursor-not-allowed' : '' ?>">Next</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Community Incidents Container -->
                <div id="incidents-container" class="<?= $active_tab === 'incidents' ? '' : 'hidden' ?>">
                    <!-- Resident Reports Sub-Container -->
                    <div id="resident-reports-container" class="<?= $incident_view === 'resident' ? '' : 'hidden' ?>">
                        <div class="bg-white p-6 rounded-xl shadow-md">
                            <div class="flex flex-col md:flex-row items-center justify-between mb-4 gap-4">
                                <div class="relative w-full md:w-1/3">
                                    <input type="text" id="search-input-resident" placeholder="Search..." class="w-full pl-10 pr-4 py-2 border rounded-lg" value="<?= htmlspecialchars($incident_search_query) ?>">
                                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                </div>
                                <div class="flex flex-col sm:flex-row w-full md:w-auto items-center gap-2">
                                    <input type="date" id="start-date-resident" class="border rounded-lg px-4 h-10" value="<?= htmlspecialchars($incident_start_date) ?>">
                                    <input type="date" id="end-date-resident" class="border rounded-lg px-4 h-10" value="<?= htmlspecialchars($incident_end_date) ?>">
                                    <button id="toggle-to-non-resident-btn" class="w-auto h-10 px-3 py-2 bg-secondary text-white text-sm font-medium rounded-lg shadow-md hover:bg-primary whitespace-nowrap">Non-Resident</button>
                                    <button class="filter-btn w-32 h-10 bg-blue-500 text-white rounded-lg hover:bg-blue-600">Apply Filters</button>
                                    <button class="clear-btn w-32 h-10 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">Clear Filters</button>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full bg-white">
                                    <thead class="bg-gray-50">
                                        <tr class="text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            <th class="px-6 py-3">Location</th>
                                            <th class="px-6 py-3">Incident Type</th>
                                            <th class="px-6 py-3">Time of Incident</th>
                                            <th class="px-6 py-3">Front ID</th>
                                            <th class="px-6 py-3">Back ID</th>
                                            <th class="px-6 py-3 text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <?php if ($incident_result && $incident_result->num_rows > 0 && $incident_view === 'resident'): ?>
                                            <?php while($row = $incident_result->fetch_assoc()): ?>
                                            <tr id="incident-row-<?= $row['report_id'] ?>" class="clickable-row" data-report-id="<?= $row['report_id'] ?>">
                                                <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($row['location']) ?></td>
                                                <td class="px-6 py-4 text-sm text-gray-600">
                                                    <?php 
                                                        if (trim(strtolower($row['incident_type'])) === 'others' && !empty($row['other_incident_details'])) {
                                                            echo htmlspecialchars($row['incident_type']) . '(' . htmlspecialchars($row['other_incident_details']) . ')';
                                                        } else {
                                                            echo htmlspecialchars($row['incident_type']);
                                                        }
                                                    ?>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-600"><?= format_time_h12($row['incident_time']) ?></td>
                                                <td class="px-6 py-4"><img src="data:image/jpeg;base64,<?= base64_encode($row['front_id_image']) ?>" alt="Front ID" class="h-10 w-16 object-cover rounded-md cursor-pointer" onclick="showImageModal(this.src)"></td>
                                                <td class="px-6 py-4"><img src="data:image/jpeg;base64,<?= base64_encode($row['back_id_image']) ?>" alt="Back ID" class="h-10 w-16 object-cover rounded-md cursor-pointer" onclick="showImageModal(this.src)"></td>
                                                <td class="px-6 py-4 text-center">
                                                    <button class="incident-action-btn p-2 rounded-full hover:bg-green-100" data-report-id="<?= $row['report_id'] ?>" data-action="accept" title="Accept Incident">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                                    </button>
                                                    <button class="incident-action-btn p-2 rounded-full hover:bg-red-100" data-report-id="<?= $row['report_id'] ?>" data-action="reject" title="Reject Incident">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr><td colspan="6" class="text-center px-6 py-4 text-gray-500">No pending resident reports found.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="flex justify-center mt-6">
                                <div class="flex space-x-2">
                                    <a href="?page=<?= max(1, $incident_page - 1) . $incident_query_string ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 <?= ($incident_page <= 1) ? 'opacity-50 cursor-not-allowed' : '' ?>">Previous</a>
                                    <a href="?page=<?= min($incident_total_pages, $incident_page + 1) . $incident_query_string ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 <?= ($incident_page >= $incident_total_pages) ? 'opacity-50 cursor-not-allowed' : '' ?>">Next</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Non-Resident Reports Sub-Container -->
                    <div id="non-resident-reports-container" class="<?= $incident_view === 'non_resident' ? '' : 'hidden' ?>">
                         <div class="bg-white p-6 rounded-xl shadow-md">
                            <div class="flex flex-col md:flex-row items-center justify-between mb-4 gap-4">
                                <div class="relative w-full md:w-1/3">
                                    <input type="text" id="search-input-non-resident" placeholder="Search..." class="w-full pl-10 pr-4 py-2 border rounded-lg" value="<?= htmlspecialchars($incident_search_query) ?>">
                                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                </div>
                                <div class="flex flex-col sm:flex-row w-full md:w-auto items-center gap-2">
                                    <input type="date" id="start-date-non-resident" class="border rounded-lg px-4 h-10" value="<?= htmlspecialchars($incident_start_date) ?>">
                                    <input type="date" id="end-date-non-resident" class="border rounded-lg px-4 h-10" value="<?= htmlspecialchars($incident_end_date) ?>">
                                    <button id="toggle-to-resident-btn" class="w-auto h-10 px-3 py-2 bg-green-600 text-white text-sm font-medium rounded-lg shadow-md hover:bg-green-700 whitespace-nowrap">Resident Records</button>
                                    <button class="filter-btn w-32 h-10 bg-blue-500 text-white rounded-lg hover:bg-blue-600">Apply Filters</button>
                                    <button class="clear-btn w-32 h-10 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">Clear Filters</button>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full bg-white">
                                    <thead class="bg-gray-50">
                                        <tr class="text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            <th class="px-6 py-3">Location</th>
                                            <th class="px-6 py-3">Incident Type</th>
                                            <th class="px-6 py-3">Time of Incident</th>
                                            <th class="px-6 py-3 text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <?php if ($incident_result && $incident_result->num_rows > 0 && $incident_view === 'non_resident'): ?>
                                            <?php $incident_result->data_seek(0); ?>
                                            <?php while($row = $incident_result->fetch_assoc()): ?>
                                            <tr id="incident-row-<?= $row['report_id'] ?>" class="clickable-row" data-report-id="<?= $row['report_id'] ?>">
                                                <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($row['location']) ?></td>
                                                <td class="px-6 py-4 text-sm text-gray-600">
                                                    <?php 
                                                        if (trim(strtolower($row['incident_type'])) === 'others' && !empty($row['other_incident_details'])) {
                                                            echo htmlspecialchars($row['incident_type']) . '(' . htmlspecialchars($row['other_incident_details']) . ')';
                                                        } else {
                                                            echo htmlspecialchars($row['incident_type']);
                                                        }
                                                    ?>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-600"><?= format_time_h12($row['incident_time']) ?></td>
                                                <td class="px-6 py-4 text-center">
                                                    <button class="incident-action-btn p-2 rounded-full hover:bg-green-100" data-report-id="<?= $row['report_id'] ?>" data-action="accept" title="Accept Incident">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                                    </button>
                                                    <button class="incident-action-btn p-2 rounded-full hover:bg-red-100" data-report-id="<?= $row['report_id'] ?>" data-action="reject" title="Reject Incident">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr><td colspan="4" class="text-center px-6 py-4 text-gray-500">No pending non-resident reports found.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="flex justify-center mt-6">
                                <div class="flex space-x-2">
                                    <a href="?page=<?= max(1, $incident_page - 1) . $incident_query_string ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 <?= ($incident_page <= 1) ? 'opacity-50 cursor-not-allowed' : '' ?>">Previous</a>
                                    <a href="?page=<?= min($incident_total_pages, $incident_page + 1) . $incident_query_string ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 <?= ($incident_page >= $incident_total_pages) ? 'opacity-50 cursor-not-allowed' : '' ?>">Next</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- MODALS SECTION -->
    <div id="details-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white p-6 rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4 border-b pb-2">
                <h3 class="text-2xl font-bold text-gray-800">Mga Detalye</h3>
                <button id="close-details-modal" class="text-gray-500 hover:text-gray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <div id="details-modal-content" class="text-gray-700 space-y-2"></div>
             <div id="details-modal-footer" class="flex justify-end mt-6 pt-4 border-t space-x-3"></div>
        </div>
    </div>

    <div id="incident-details-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white p-6 rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4 border-b pb-2">
                <h3 class="text-2xl font-bold text-gray-800">Incident Report Details</h3>
                <button id="close-incident-details-modal" class="text-gray-500 hover:text-gray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <div id="incident-details-modal-content" class="text-gray-700 space-y-2">
                <!-- Content will be populated by JavaScript -->
            </div>
             <div class="flex justify-end mt-6 pt-4 border-t space-x-3">
                 <button id="close-incident-details-modal-footer" class="px-6 py-2 bg-gray-300 text-gray-800 rounded-lg hover:bg-gray-400">Close</button>
             </div>
        </div>
    </div>

    <div id="image-modal" class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center hidden z-50">
        <button id="close-image-modal" class="absolute top-4 right-4 text-white bg-red-500 rounded-full h-10 w-10 text-2xl z-50">&times;</button>
        <div id="image-container"><img id="modal-image" src="" alt="ID Image"></div>
    </div>

    <!-- START: REVISED HIDDEN PDF TEMPLATE -->
    <div style="position: fixed; left: -9999px; top: -9999px; font-size: 11px;">
        <div id="pdf-format-container" class="pdf-container">
            <!-- START: MOVED COMPLAINT SHEET NO. -->
            <div style="text-align: left; margin-bottom: 15px; height: 16px;">
                <span>Complaint Sheet No: </span>
                <span id="pdf-case-no" style="font-weight: bold;">&nbsp;</span>
            </div>
            <!-- END: MOVED COMPLAINT SHEET NO. -->
            
            <div class="pdf-header">
                <img src="pics/brgylogo.png" alt="Barangay Logo" class="logo-left">
                <div class="header-text">
                    <h1>Barangay San Miguel Council</h1>
                    <p>City of Pasig</p>
                </div>
                <img src="pics/Pasig circle.png" alt="Pasig Logo" class="logo-right">
            </div>
            <div class="pdf-title">Barangay Security Task Force Complainant Sheet</div>
            
            <div class="pdf-main-layout">
                <div class="pdf-row">
                    <div class="pdf-field-group" style="width: 49%;">
                        <span>Petsa / Oras na natanggap ang reklamo:</span>
                        <div class="pdf-data-field"><span id="pdf-received-datetime">&nbsp;</span></div>
                    </div>
                    <div class="pdf-field-group" style="width: 49%;">
                        <span>Uri ng Reklamo:</span>
                        <div class="pdf-data-field"><span id="pdf-complaint-type">&nbsp;</span></div>
                    </div>
                </div>
                <div class="pdf-row" style="position: relative; min-height: 32px; align-items: flex-start; margin-bottom: 5px;">
                    <div style="position: absolute; z-index: 1; line-height: 16px;">
                        <span style="white-space: nowrap; padding-right: 5px;">Lugar ng pinangyarihan:</span>
                        <span id="pdf-location" style="font-weight: bold; padding-left: 5px;">&nbsp;</span>
                    </div>
                    <div style="position: absolute; top: 15px; left: 128px; right: 0; height: 1px; background: #000; z-index: 0;"></div>
                    <div style="position: absolute; top: 31px; left: 0; right: 0; height: 1px; background: #000; z-index: 0;"></div>
                </div>
                 <div class="pdf-row">
                    <div class="pdf-field-group" style="width: 49%;">
                        <span>Petsa / Oras ng Insidente:</span>
                        <div class="pdf-data-field"><span id="pdf-incident-datetime">&nbsp;</span></div>
                    </div>
                    <div class="pdf-field-group" style="visibility: hidden; width: 49%;"></div>
                </div>

                <!-- Complainant -->
                <div class="party-section">
                    <div class="party-top-row">
                        <div class="pdf-field-group" style="width: 60%;">
                            <span>Pangalan ng nagrereklamo:</span>
                            <div class="pdf-data-field"><span id="pdf-complainant-name">&nbsp;</span></div>
                        </div>
                        <div class="pdf-field-group" style="width: 12%;">
                            <span>Edad:</span>
                            <div class="pdf-data-field"><span id="pdf-complainant-age">&nbsp;</span></div>
                        </div>
                        <div class="pdf-field-group" style="width: 24%;">
                            <span>Kasarian:</span>
                            <div class="pdf-data-field"><span id="pdf-complainant-gender">&nbsp;</span></div>
                        </div>
                    </div>
                    <div class="party-bottom-row">
                        <div class="pdf-field-group" style="width: 30%;">
                            <span>Telepono:</span>
                            <div class="pdf-data-field"><span id="pdf-complainant-phone">&nbsp;</span></div>
                        </div>
                        <div class="pdf-field-group" style="width: 68%;">
                            <span>Tirahan:</span>
                            <div class="pdf-data-field"><span id="pdf-complainant-address">&nbsp;</span></div>
                        </div>
                    </div>
                </div>
                <!-- Victim -->
                <div class="party-section">
                    <div class="party-top-row">
                        <div class="pdf-field-group" style="width: 60%;">
                            <span>Pangalan ng Biktima:</span>
                            <div class="pdf-data-field"><span id="pdf-victim-name">&nbsp;</span></div>
                        </div>
                        <div class="pdf-field-group" style="width: 12%;">
                            <span>Edad:</span>
                            <div class="pdf-data-field"><span id="pdf-victim-age">&nbsp;</span></div>
                        </div>
                        <div class="pdf-field-group" style="width: 24%;">
                            <span>Kasarian:</span>
                            <div class="pdf-data-field"><span id="pdf-victim-gender">&nbsp;</span></div>
                        </div>
                    </div>
                    <div class="party-bottom-row">
                        <div class="pdf-field-group" style="width: 30%;">
                            <span>Telepono:</span>
                            <div class="pdf-data-field"><span id="pdf-victim-phone">&nbsp;</span></div>
                        </div>
                        <div class="pdf-field-group" style="width: 68%;">
                            <span>Tirahan:</span>
                            <div class="pdf-data-field"><span id="pdf-victim-address">&nbsp;</span></div>
                        </div>
                    </div>
                </div>
                <!-- Witness -->
                 <div class="party-section">
                    <div class="party-top-row">
                        <div class="pdf-field-group" style="width: 60%;">
                            <span>Pangalan ng Saksi (Kung Meron):</span>
                            <div class="pdf-data-field"><span id="pdf-witness-name">&nbsp;</span></div>
                        </div>
                        <div class="pdf-field-group" style="width: 12%;">
                            <span>Edad:</span>
                            <div class="pdf-data-field"><span id="pdf-witness-age">&nbsp;</span></div>
                        </div>
                        <div class="pdf-field-group" style="width: 24%;">
                            <span>Kasarian:</span>
                            <div class="pdf-data-field"><span id="pdf-witness-gender">&nbsp;</span></div>
                        </div>
                    </div>
                    <div class="party-bottom-row">
                        <div class="pdf-field-group" style="width: 30%;">
                            <span>Telepono:</span>
                            <div class="pdf-data-field"><span id="pdf-witness-phone">&nbsp;</span></div>
                        </div>
                        <div class="pdf-field-group" style="width: 68%;">
                            <span>Tirahan:</span>
                            <div class="pdf-data-field"><span id="pdf-witness-address">&nbsp;</span></div>
                        </div>
                    </div>
                </div>
                <!-- Respondent -->
                <div class="party-section" style="margin-bottom: 0;">
                    <div class="party-top-row">
                        <div class="pdf-field-group" style="width: 60%;">
                            <span>Pangalan ng Inireklamo (Kung Meron):</span>
                            <div class="pdf-data-field"><span id="pdf-respondent-name">&nbsp;</span></div>
                        </div>
                        <div class="pdf-field-group" style="width: 12%;">
                            <span>Edad:</span>
                            <div class="pdf-data-field"><span id="pdf-respondent-age">&nbsp;</span></div>
                        </div>
                        <div class="pdf-field-group" style="width: 24%;">
                            <span>Kasarian:</span>
                            <div class="pdf-data-field"><span id="pdf-respondent-gender">&nbsp;</span></div>
                        </div>
                    </div>
                    <div class="party-bottom-row" style="margin-bottom: 0;">
                        <div class="pdf-field-group" style="width: 30%;">
                            <span>Telepono:</span>
                            <div class="pdf-data-field"><span id="pdf-respondent-phone">&nbsp;</span></div>
                        </div>
                        <div class="pdf-field-group" style="width: 68%;">
                            <span>Tirahan:</span>
                            <div class="pdf-data-field"><span id="pdf-respondent-address">&nbsp;</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="narrative-section">
                <p><strong>Maikling Salaysay ng Reklamo:</strong></p>
                <div class="narrative-box">
                    <p id="pdf-narrative"></p>
                </div>
            </div>

            <div class="pdf-footer-grid">
                <!-- Row 1: Content -->
                <p class="footer-content-left">Pangalan ng tumanggap / Desk Officer</p>
                <p class="footer-content-right">Pinapatunayan ko na ang mga detalye ng reklamo na nakasaad sa itaas ay totoo at tama sa abot ng aking kaalaman.</p>
                
                <!-- Row 2: Signature Lines -->
                <div class="footer-sig-left">
                    <div class="signature-line"><span id="pdf-desk-officer">&nbsp;</span></div>
                </div>
                <div class="footer-sig-right">
                    <div class="signature-line">&nbsp;</div>
                </div>
                
                <!-- Row 3: Captions -->
                <div class="footer-cap-left"></div>
                <div class="footer-cap-right">
                     <p class="signature-caption">(Pangalan at Pirma)</p>
                </div>
            </div>
        </div>
    </div>
    <!-- END: HIDDEN PDF TEMPLATE -->

    <script src="js/sidebar.js" defer></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        function showGlobalMessage(message, type = 'error') {
            const container = document.getElementById('global-message');
            const textElement = document.getElementById('global-message-text');
            const content = container.querySelector('div');
            if (!container || !textElement || !content) { alert(message); return; }
            textElement.textContent = message;
            content.classList.remove('bg-red-500', 'bg-green-500');
            content.classList.add(type === 'success' ? 'bg-green-500' : 'bg-red-500');
            container.classList.remove('hidden', 'opacity-0', 'scale-95');
            void container.offsetWidth;
            container.classList.add('opacity-100', 'scale-100');
            setTimeout(() => {
                container.classList.remove('opacity-100', 'scale-100');
                container.classList.add('opacity-0', 'scale-95');
                setTimeout(() => container.classList.add('hidden'), 300);
            }, 3000);
        }

        // --- GLOBAL MAP BOUNDARY ---
        const barangaySanMiguelPolygon = [
            [14.5711, 121.0945], [14.5698, 121.0950], [14.5690, 121.0946], [14.5692, 121.0954],
            [14.5692, 121.0962], [14.5693, 121.0970], [14.5698, 121.0980], [14.5700, 121.0983],
            [14.5683, 121.0982], [14.5676, 121.0984], [14.5673, 121.0984], [14.5637, 121.0983],
            [14.5629, 121.0983], [14.5623, 121.0979], [14.5612, 121.0943], [14.5622, 121.0940],
            [14.5625, 121.0904], [14.5632, 121.0907], [14.5638, 121.0904], [14.5641, 121.0899],
            [14.5643, 121.0888], [14.5647, 121.0879], [14.5646, 121.0872], [14.5641, 121.0858],
            [14.5640, 121.0848], [14.5642, 121.0845], [14.5649, 121.0843], [14.5656, 121.0842],
            [14.5663, 121.0838], [14.5662, 121.0830], [14.5657, 121.0823], [14.5653, 121.0817],
            [14.5652, 121.0812], [14.5653, 121.0807], [14.5651, 121.0801], [14.5661, 121.0799],
            [14.5667, 121.0791], [14.5672, 121.0801], [14.5682, 121.0809], [14.5694, 121.0815],
            [14.5702, 121.0819], [14.5684, 121.0859], [14.5719, 121.0878], [14.5710, 121.0914],
            [14.5711, 121.0945], [14.5711, 121.0945]
        ];

        // --- BLOTTER RECORDS SCRIPT ---
        if (document.getElementById('blotter-container')) {
            const searchInput = document.getElementById('search-input-blotter');
            const startDateInput = document.getElementById('start-date-blotter');
            const endDateInput = document.getElementById('end-date-blotter');
            const applyFiltersBtn = document.getElementById('apply-filters-blotter');
            const clearFiltersBtn = document.getElementById('clear-filters-blotter');
            const archiveToggleBtn = document.getElementById('archive-toggle-btn');
            const serverMessage = <?= json_encode($message) ?>;
            const initialArchiveMode = <?= json_encode($is_archive_mode ? "archive" : "active") ?>;

            let reportDataForPdf = {};
            let currentMode = initialArchiveMode;
            let blotterMap = null; 

            if (serverMessage) {
                showGlobalMessage(serverMessage, serverMessage.toLowerCase().includes('error') ? 'error' : 'success');
            }
            
            function buildBlotterUrl(includeMode = true) {
                const params = new URLSearchParams();
                params.set('tab', 'blotter');
                params.set('page', '1');
                if (searchInput.value) params.set('search', searchInput.value);
                if (startDateInput.value) params.set('start_date', startDateInput.value);
                if (endDateInput.value) params.set('end_date', endDateInput.value);
                if (includeMode && currentMode === 'archive') params.set('mode', 'archive');
                return '?' + params.toString();
            }

            applyFiltersBtn.addEventListener('click', () => { window.location.href = buildBlotterUrl(true); });
            clearFiltersBtn.addEventListener('click', () => {
                let targetUrl = '?tab=blotter';
                if (currentMode === 'archive') targetUrl += '&mode=archive';
                window.location.href = targetUrl;
            });
            archiveToggleBtn.addEventListener('click', () => {
                currentMode = (currentMode === 'active') ? 'archive' : 'active';
                window.location.href = buildBlotterUrl(true);
            });
            searchInput.addEventListener('keypress', e => { if (e.key === 'Enter') { window.location.href = buildBlotterUrl(true); } });

            // --- MODAL & EDITING LOGIC ---
            let caseNoToActOn = null;
            let isReportCurrentlyArchived = false;
            const detailsModal = document.getElementById('details-modal');
            const detailsModalContent = document.getElementById('details-modal-content');
            const detailsModalFooter = document.getElementById('details-modal-footer');
            const closeDetailsModalBtn = document.getElementById('close-details-modal');

            const savePdfButton = document.createElement('button');
            savePdfButton.id = 'save-pdf-button'; savePdfButton.className = 'px-6 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600'; savePdfButton.textContent = 'Export to PDF';
            
            const editButtonInDetailsModal = document.createElement('button');
            editButtonInDetailsModal.id = 'edit-report-button';
            editButtonInDetailsModal.className = 'px-6 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors disabled:bg-blue-300 disabled:cursor-not-allowed';
            editButtonInDetailsModal.textContent = 'Edit Report';
            
            const saveButtonInDetailsModal = document.createElement('button');
            saveButtonInDetailsModal.id = 'save-report-button'; saveButtonInDetailsModal.className = 'px-6 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 hidden'; saveButtonInDetailsModal.textContent = 'Save Changes';
            const actionButtonInDetailsModal = document.createElement('button');
            actionButtonInDetailsModal.id = 'action-button-in-details-modal'; actionButtonInDetailsModal.className = 'px-6 py-2 rounded-lg';
            const closeDetailsModalFooterBtn = document.createElement('button');
            closeDetailsModalFooterBtn.id = 'close-details-modal-footer'; closeDetailsModalFooterBtn.className = 'px-6 py-2 bg-gray-300 text-gray-800 rounded-lg hover:bg-gray-400'; closeDetailsModalFooterBtn.textContent = 'Close';
            
            while (detailsModalFooter.firstChild) { detailsModalFooter.removeChild(detailsModalFooter.firstChild); }
            detailsModalFooter.appendChild(savePdfButton);
            detailsModalFooter.appendChild(editButtonInDetailsModal);
            detailsModalFooter.appendChild(saveButtonInDetailsModal);
            detailsModalFooter.appendChild(actionButtonInDetailsModal);
            detailsModalFooter.appendChild(closeDetailsModalFooterBtn);

            let isEditMode = false;
            function setEditMode(enable) {
                isEditMode = enable;
                detailsModalContent.querySelectorAll('input, select, textarea').forEach(input => {
                    if (input.name !== 'case_no' && input.name !== 'received_datetime' && input.name !== 'desk_officer_name') {
                        input.readOnly = !enable;
                        input.disabled = !enable;
                        input.classList.toggle('bg-gray-50', !enable);
                        input.classList.toggle('bg-white', enable);
                    }
                });
                if (enable) { editButtonInDetailsModal.classList.add('hidden'); } 
                else { editButtonInDetailsModal.classList.remove('hidden'); }
                actionButtonInDetailsModal.classList.toggle('hidden', enable);
                saveButtonInDetailsModal.classList.toggle('hidden', !enable);
                savePdfButton.classList.toggle('hidden', enable);
                closeDetailsModalFooterBtn.textContent = enable ? 'Cancel Edit' : 'Close';
            }
            
            const keyMapping = { 'case_no': 'Case Number', 'incident_datetime': 'Petsa at Oras', 'incident_location': 'Lugar ng Pinangyarihan', 'complaint_description': 'Uri ng Reklamo', 'complainant_first_name': 'Unang Pangalan', 'complainant_middle_name': 'Gitnang Pangalan', 'complainant_last_name': 'Apelyido', 'complainant_age': 'Edad', 'complainant_gender': 'Kasarian', 'complainant_phone': 'Telepono', 'complainant_address': 'Tirahan', 'victim_first_name': 'Unang Pangalan', 'victim_middle_name': 'Gitnang Pangalan', 'victim_last_name': 'Apelyido', 'victim_age': 'Edad', 'victim_gender': 'Kasarian', 'victim_phone': 'Telepono', 'victim_address': 'Tirahan', 'witness_first_name': 'Unang Pangalan', 'witness_middle_name': 'Gitnang Pangalan', 'witness_last_name': 'Apelyido', 'witness_age': 'Edad', 'witness_gender': 'Kasarian', 'witness_phone': 'Telepono', 'witness_address': 'Tirahan', 'respondent_first_name': 'Unang Pangalan', 'respondent_middle_name': 'Gitnang Pangalan', 'respondent_last_name': 'Apelyido', 'respondent_age': 'Edad', 'respondent_gender': 'Kasarian', 'respondent_phone': 'Telepono', 'respondent_address': 'Tirahan', 'complaint_statement': 'Maikling Salaysay ng Pangyayari', 'is_affirmed': 'Impormasyon na Kumpirmado', 'desk_officer_name': 'Pangalan ng Desk Officer Name', 'received_datetime': 'Petsa at Oras nakuha' };
            function htmlspecialchars(str) { if (typeof str !== 'string' && typeof str !== 'number') return str; const s = String(str); const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }; return s.replace(/[&<>"']/g, function(m) { return map[m]; }); }
            
            function formatDetail(key, value) {
                value = (value === null || value === undefined) ? '' : value;
                let inputType = 'text', isSelect = false, selectOptions = [], isEditable = true;
                if (key === 'is_affirmed') { isEditable = false; value = (String(value) === '1') ? 'Yes' : 'No'; } 
                else if (key.endsWith('_gender')) { isSelect = true; selectOptions = [{ value: '', text: 'Select Gender' }, { value: 'Male', text: 'Male' }, { value: 'Female', text: 'Female' }]; }
                else if (key.includes('_age')) { inputType = 'number'; } 
                else if (key === 'incident_datetime') {
                    inputType = 'datetime-local';
                    if (value) { try { const d = new Date(value); value = `${d.getFullYear()}-${(d.getMonth() + 1).toString().padStart(2, '0')}-${d.getDate().toString().padStart(2, '0')}T${d.getHours().toString().padStart(2, '0')}:${d.getMinutes().toString().padStart(2, '0')}`; } catch (e) { value = ''; } }
                } 
                else if (['received_datetime', 'case_no', 'desk_officer_name'].includes(key)) { isEditable = false; }
                const label = keyMapping[key] || key.replace(/_/g, " ").replace(/\b\w/g, l => l.toUpperCase());
                let inputElement;
                if (!isEditable) { inputElement = `<span class="col-span-2 text-gray-700">${htmlspecialchars(value) || 'N/A'}</span>`; } 
                else if (isSelect) {
                    inputElement = `<select name="${key}" class="col-span-2 form-select border rounded-md px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-secondary">`;
                    selectOptions.forEach(opt => {
                        const isSelected = String(value) === String(opt.value);
                        
                        // --- THIS IS THE FIX ---
                        // If the option's value is empty, it's our placeholder.
                        // It should be disabled and only selected if there is no current value from the database.
                        if (opt.value === '') { 
                            inputElement += `<option value="" disabled ${!value ? 'selected' : ''}>${htmlspecialchars(opt.text)}</option>`;
                        } else { 
                            // This is for real values like "Male" and "Female".
                            inputElement += `<option value="${htmlspecialchars(opt.value)}" ${isSelected ? 'selected' : ''}>${htmlspecialchars(opt.text)}</option>`;
                        }
                        // --- END OF FIX ---
                    });
                    inputElement += `</select>`;
                }
                else if (key === 'complaint_statement' || key === 'complaint_description') { inputElement = `<textarea name="${key}" class="col-span-2 form-textarea border rounded-md px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-secondary" rows="3">${htmlspecialchars(value)}</textarea>`; }
                else { inputElement = `<input type="${inputType}" name="${key}" value="${htmlspecialchars(value)}" class="col-span-2 form-input border rounded-md px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-secondary">`; }
                return `<div class="grid grid-cols-1 sm:grid-cols-3 gap-2 py-1 border-b border-gray-100"><strong class="col-span-1 text-gray-900">${label}:</strong>${inputElement}</div>`;
            }

            function validateAndCollectFormData() {
                const form = document.getElementById('edit-report-form');
                const formData = new FormData(form);
                const jsonData = {};
                for (let [key, value] of formData.entries()) { jsonData[key] = value; }
                jsonData['case_no'] = form.dataset.caseNo;
                jsonData['is_archive_mode'] = isReportCurrentlyArchived;
                return jsonData;
            }

            function performArchiveUnarchiveAction() {
                let endpoint = isReportCurrentlyArchived ? 'actions/unarchive_complaint.php' : 'actions/archive_complaint.php';
                fetch(endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ case_no: caseNoToActOn }) })
                .then(res => res.json()).then(data => {
                    if (data.success) { window.location.reload(); } else { showGlobalMessage(data.message || 'An error occurred.', 'error'); }
                }).catch(err => showGlobalMessage('An unexpected error occurred.', 'error'));
            }

            document.querySelectorAll('#blotter-container .clickable-row').forEach(row => {
                row.addEventListener('click', function() {
                    caseNoToActOn = this.dataset.caseNo; 
                    isReportCurrentlyArchived = this.dataset.archived === 'true';
                    const receivedDatetimeStr = this.dataset.receivedDatetime; 
                    let canEdit = true;
                    if (isReportCurrentlyArchived) {
                        canEdit = false;
                    } else if (receivedDatetimeStr) {
                        const receivedTime = new Date(receivedDatetimeStr.replace(' ', 'T'));
                        const now = new Date();
                        const differenceInMillis = now.getTime() - receivedTime.getTime();
                        const thirtyMinutesInMillis = 30 * 60 * 1000;
                        if (isNaN(receivedTime.getTime()) || differenceInMillis > thirtyMinutesInMillis) { canEdit = false; }
                    } else { canEdit = false; }
                    editButtonInDetailsModal.disabled = !canEdit;
                    actionButtonInDetailsModal.textContent = isReportCurrentlyArchived ? 'Unarchive' : 'Archive';
                    actionButtonInDetailsModal.className = `px-6 py-2 text-white rounded-lg ${isReportCurrentlyArchived ? 'bg-green-500 hover:bg-green-600' : 'bg-red-500 hover:bg-red-600'}`;
                    detailsModal.classList.remove('hidden');

                    fetch('actions/get_report_details.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ case_no: caseNoToActOn, is_archive_mode: isReportCurrentlyArchived }) })
                    .then(res => res.json()).then(reportData => {
                        if (!reportData.success) throw new Error(reportData.message);
                        reportDataForPdf = reportData.data; // Store data for PDF
                        return fetch('actions/get_report_predictions_admin.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ case_no: caseNoToActOn }) })
                        .then(async predRes => {
                            // Gracefully handle empty/HTML/error responses to avoid breaking the modal
                            try {
                                if (!predRes.ok) return null;
                                const raw = await predRes.text();
                                if (!raw) return null;
                                return JSON.parse(raw);
                            } catch (_) {
                                return null;
                            }
                        }).then(predictionData => {
                            const fullData = { ...reportData.data, predictions: predictionData && predictionData.success ? predictionData.predictions : null };
                            let htmlContent = `<form id="edit-report-form" data-case-no="${fullData.case_no}">`;
                            htmlContent += `<div id="blotter-map-modal"></div>`;
                            htmlContent += `<p class="text-lg font-semibold mb-4">Case Number: ${htmlspecialchars(fullData.case_no)}</p>`;
                            const sections = { '': ['incident_datetime', 'incident_location', 'complaint_description'], 'Nagrereklamo': ['complainant_first_name', 'complainant_middle_name', 'complainant_last_name', 'complainant_age', 'complainant_gender', 'complainant_phone', 'complainant_address'], 'Biktima': ['victim_first_name', 'victim_middle_name', 'victim_last_name', 'victim_age', 'victim_gender', 'victim_phone', 'victim_address'], 'Saksi': ['witness_first_name', 'witness_middle_name', 'witness_last_name', 'witness_age', 'witness_gender', 'witness_phone', 'witness_address'], 'Inireklamo': ['respondent_first_name', 'respondent_middle_name', 'respondent_last_name', 'respondent_age', 'respondent_gender', 'respondent_phone', 'respondent_address'], 'Salaysay': ['complaint_statement'], 'Pahayag at Pamamahala': ['is_affirmed', 'desk_officer_name', 'received_datetime'] };
                            for (const sectionTitle in sections) {
                                let sectionHtml = sections[sectionTitle].map(key => formatDetail(key, fullData[key])).join('');
                                if (sectionHtml.trim()) { htmlContent += `<h4 class="text-lg font-semibold mt-4 mb-2 text-primary border-b pb-1">${sectionTitle}</h4>${sectionHtml}`; }
                            }
                            // Always show recommendation; fallbacks: predictions.rec_1, else show Required
                            (function(){
                                const p = fullData.predictions || {};
                                const rec = (fullData.complaint_recommendation && String(fullData.complaint_recommendation).trim()) ? fullData.complaint_recommendation : (p.rec_1 || '');
                                const hasRec = !!(rec && String(rec).trim());
                                const cardClass = hasRec ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800';
                                const text = hasRec ? htmlspecialchars(rec) : 'Required';
                                htmlContent += `<div class=\"mt-2 p-3 rounded-md border ${cardClass}\"><p class=\"text-sm font-semibold ${hasRec ? 'text-green-800' : 'text-red-800'} mb-1\">Recommended Barangay Action</p><p class=\"text-sm ${hasRec ? 'text-green-800' : 'text-red-800'}\">${text}</p></div>`;
                            })();
                            if (fullData.predictions) {
                                const p = fullData.predictions;
                                htmlContent += `<h4 class=\"text-lg font-semibold mt-4 mb-2 text-primary border-b pb-1\">Prediction Insights</h4><div class=\"grid grid-cols-1 sm:grid-cols-3 gap-2 py-1\"><strong class=\"col-span-1\">Primary Label:</strong><span class=\"col-span-2\">${htmlspecialchars(p.label || 'N/A')}</span></div><div class=\"grid grid-cols-1 sm:grid-cols-3 gap-2 py-1\"><strong class=\"col-span-1\">Confidence:</strong><span class=\"col-span-2\">${p.confidence ? (parseFloat(p.confidence) * 100).toFixed(2) + '%' : 'N/A'}</span></div><div class=\"mt-4\"><h5 class=\"text-md font-semibold mb-2\">Top 5 Predictions & Recommendations:</h5><ul class=\"list-disc pl-5 space-y-1\">`;
                                for (let i = 1; i <= 5; i++) { if (p[`top_${i}`]) htmlContent += `<li><strong>${i}. ${htmlspecialchars(p[`top_${i}`])}</strong> <span class="text-gray-600">(Action: ${htmlspecialchars(p[`rec_${i}`])})</span></li>`; }
                                htmlContent += `</ul></div>`;
                            }
                            detailsModalContent.innerHTML = htmlContent + `</form>`;
                            setEditMode(false);

                            const lat = parseFloat(fullData.incident_latitude);
                            const lng = parseFloat(fullData.incident_longitude);

                            if (lat && lng) {
                                if (blotterMap) {
                                    blotterMap.remove();
                                }
                                blotterMap = L.map('blotter-map-modal').setView([lat, lng], 17);
                                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                    attribution: '© OpenStreetMap contributors'
                                }).addTo(blotterMap);
                                L.marker([lat, lng]).addTo(blotterMap);

                                L.polygon(barangaySanMiguelPolygon, {
                                    color: '#e60000',
                                    weight: 4,
                                    fillColor: '#ff0000',
                                    fillOpacity: 0.1,
                                    dashArray: '10, 15'
                                }).addTo(blotterMap);

                                setTimeout(() => {
                                    if (blotterMap) {
                                        blotterMap.invalidateSize();
                                    }
                                }, 10);
                            } else {
                                document.getElementById('blotter-map-modal').innerHTML = '<p class="text-center text-gray-500 flex items-center justify-center h-full">No geolocation data available for this report.</p>';
                            }
                        });
                    }).catch(err => { detailsModalContent.innerHTML = `<p class="text-red-600">${err.message}</p>`; setEditMode(false); });
                });
            });
            
            const closeModal = () => {
                detailsModal.classList.add('hidden');
                setEditMode(false);
                if (blotterMap) {
                    blotterMap.remove();
                    blotterMap = null;
                }
            };

            closeDetailsModalBtn.addEventListener('click', closeModal);
            closeDetailsModalFooterBtn.addEventListener('click', closeModal);
            detailsModal.addEventListener('click', e => { if (e.target === detailsModal) closeModal(); });
            editButtonInDetailsModal.addEventListener('click', () => setEditMode(true));
            actionButtonInDetailsModal.addEventListener('click', performArchiveUnarchiveAction);
            saveButtonInDetailsModal.addEventListener('click', function() {
                const validatedData = validateAndCollectFormData();
                if (validatedData) {
                    fetch('actions/update_report.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(validatedData) })
                    .then(res => res.json()).then(data => {
                        if (data.success) { window.location.reload(); } 
                        else { showGlobalMessage(data.message || 'Error updating report.', 'error'); }
                    }).catch(err => showGlobalMessage('An unexpected error occurred while saving.', 'error'));
                }
            });

            // --- PDF EXPORT LOGIC ---
            savePdfButton.addEventListener('click', function() {
                const data = reportDataForPdf;
                if (!data || Object.keys(data).length === 0) {
                    showGlobalMessage('Report data is not loaded yet.', 'error');
                    return;
                }
                const val = (value, defaultVal = "\u00A0") => value || defaultVal;
                const name = (first, middle, last) => [first, middle, last].filter(Boolean).join(' ') || "\u00A0";
                const formatDate = (dateString) => {
                    if (!dateString) return "\u00A0";
                    try {
                        return new Date(dateString).toLocaleString('en-US', {
                            month: 'long', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true
                        }).replace(',', '');
                    } catch (e) {
                        return "\u00A0";
                    }
                };
                const setContent = (id, text) => {
                    const el = document.getElementById(id);
                    if (el) el.innerHTML = text; 
                };

                setContent('pdf-case-no', val(data.case_no));
                setContent('pdf-received-datetime', formatDate(data.received_datetime));
                setContent('pdf-complaint-type', val(data.complaint_description));
                setContent('pdf-location', val(data.incident_location));
                setContent('pdf-incident-datetime', formatDate(data.incident_datetime));

                setContent('pdf-complainant-name', name(data.complainant_first_name, data.complainant_middle_name, data.complainant_last_name));
                setContent('pdf-complainant-address', val(data.complainant_address));
                setContent('pdf-complainant-age', val(data.complainant_age));
                setContent('pdf-complainant-gender', val(data.complainant_gender));
                setContent('pdf-complainant-phone', val(data.complainant_phone));

                setContent('pdf-victim-name', name(data.victim_first_name, data.victim_middle_name, data.victim_last_name));
                setContent('pdf-victim-address', val(data.victim_address));
                setContent('pdf-victim-age', val(data.victim_age));
                setContent('pdf-victim-gender', val(data.victim_gender));
                setContent('pdf-victim-phone', val(data.victim_phone));
                
                setContent('pdf-witness-name', name(data.witness_first_name, data.witness_middle_name, data.witness_last_name));
                setContent('pdf-witness-address', val(data.witness_address));
                setContent('pdf-witness-age', val(data.witness_age));
                setContent('pdf-witness-gender', val(data.witness_gender));
                setContent('pdf-witness-phone', val(data.witness_phone));
                
                setContent('pdf-respondent-name', name(data.respondent_first_name, data.respondent_middle_name, data.respondent_last_name));
                setContent('pdf-respondent-address', val(data.respondent_address));
                setContent('pdf-respondent-age', val(data.respondent_age));
                setContent('pdf-respondent-gender', val(data.respondent_gender));
                setContent('pdf-respondent-phone', val(data.respondent_phone));

                setContent('pdf-narrative', val(data.complaint_statement));
                setContent('pdf-desk-officer', val(data.desk_officer_name));

                const element = document.getElementById('pdf-format-container');
                const opt = {
                    margin: 0,
                    filename: `Complaint-Sheet-${data.case_no || 'N-A'}.pdf`,
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: { scale: 3, useCORS: true, letterRendering: true, scrollY: 0 },
                    jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' }
                };

                html2pdf().from(element).set(opt).save();
            });
        }

        // --- COMMUNITY INCIDENTS SCRIPT ---
        if (document.getElementById('incidents-container')) {
            const modal = document.getElementById('image-modal');
            const modalImage = document.getElementById('modal-image');
            const imageContainer = document.getElementById('image-container');
            let isDragging = false, startX, startY, currentX = 0, currentY = 0, lastX = 0, lastY = 0;
            
            let modalMap = null;

            function htmlspecialchars(str) { 
                if (typeof str !== 'string' && typeof str !== 'number') return '';
                const s = String(str);
                const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
                return s.replace(/[&<>"']/g, function(m) { return map[m]; });
            }
            
            function format_time_h12(time_24) {
                if (!time_24) return '';
                const [hours, minutes] = time_24.split(':');
                const date = new Date();
                date.setHours(hours);
                date.setMinutes(minutes);
                return date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
            }
            
            window.showImageModal = function(src) {
                modalImage.src = src; currentX = currentY = lastX = lastY = 0;
                modalImage.style.transform = 'translate(0px, 0px)'; modal.classList.remove('hidden');
            }
            function closeImageModal() { modal.classList.add('hidden'); }
            document.getElementById('close-image-modal').addEventListener('click', closeImageModal);
            modal.addEventListener('click', e => { if (e.target === modal || e.target === imageContainer) closeImageModal(); });
            imageContainer.addEventListener('mousedown', e => { if (e.target === modalImage) { e.preventDefault(); isDragging = true; startX = e.clientX; startY = e.clientY; modalImage.classList.add('grabbing'); } });
            window.addEventListener('mousemove', e => { if (!isDragging) return; e.preventDefault(); currentX = lastX + e.clientX - startX; currentY = lastY + e.clientY - startY; modalImage.style.transform = `translate(${currentX}px, ${currentY}px)`; });
            window.addEventListener('mouseup', () => { if (isDragging) { isDragging = false; modalImage.classList.remove('grabbing'); lastX = currentX; lastY = currentY; } });
            document.getElementById('toggle-to-non-resident-btn').addEventListener('click', () => { const params = new URLSearchParams(window.location.search); params.set('tab', 'incidents'); params.set('view', 'non_resident'); params.delete('page'); window.location.search = params.toString(); });
            document.getElementById('toggle-to-resident-btn').addEventListener('click', () => { const params = new URLSearchParams(window.location.search); params.set('tab', 'incidents'); params.delete('view'); params.delete('page'); window.location.search = params.toString(); });
            const setupIncidentFilters = (containerId) => {
                const container = document.getElementById(containerId);
                if (!container) return;
                const searchInput = container.querySelector('input[type="text"]');
                const startDateInput = container.querySelector('input[id^="start-date"]');
                const endDateInput = container.querySelector('input[id^="end-date"]');
                const applyBtn = container.querySelector('.filter-btn');
                const clearBtn = container.querySelector('.clear-btn');
                const applyFilters = () => { const params = new URLSearchParams(window.location.search); params.set('tab', 'incidents'); params.set('page', '1'); if (searchInput.value) params.set('search', searchInput.value); else params.delete('search'); if (startDateInput.value) params.set('start_date', startDateInput.value); else params.delete('start_date'); if (endDateInput.value) params.set('end_date', endDateInput.value); else params.delete('end_date'); if (containerId.includes('non-resident')) params.set('view', 'non_resident'); else params.delete('view'); window.location.search = params.toString(); };
                const clearFilters = () => { const params = new URLSearchParams(window.location.search); params.set('tab', 'incidents'); params.delete('search'); params.delete('start_date'); params.delete('end_date'); params.delete('page'); if(!containerId.includes('non-resident')) params.delete('view'); window.location.search = params.toString(); };
                applyBtn.addEventListener('click', applyFilters);
                clearBtn.addEventListener('click', clearFilters);
                searchInput.addEventListener('keypress', (e) => e.key === 'Enter' && applyFilters());
            };
            setupIncidentFilters('resident-reports-container');
            setupIncidentFilters('non-resident-reports-container');

            const setupIncidentActionListeners = () => {
                document.querySelectorAll('.incident-action-btn').forEach(button => {
                    button.addEventListener('click', function(e) {
                        e.stopPropagation(); // Prevent row click when clicking a button
                        const reportId = this.dataset.reportId;
                        const action = this.dataset.action;
                        const actionText = action === 'accept' ? 'Accept' : 'Reject';
                        
                        if (!confirm(`Are you sure you want to ${actionText.toLowerCase()} this incident?`)) return;

                        fetch('actions/update_incident_status.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ report_id: reportId, action: action }) })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                const rowToRemove = document.getElementById(`incident-row-${reportId}`);
                                if (rowToRemove) {
                                    rowToRemove.style.transition = 'opacity 0.3s ease-out';
                                    rowToRemove.style.opacity = '0';
                                    setTimeout(() => rowToRemove.remove(), 300);
                                }
                                showGlobalMessage(`Incident ${actionText}ed successfully.`, 'success');
                            } else {
                                showGlobalMessage(data.message || `Failed to ${actionText.toLowerCase()} incident.`, 'error');
                            }
                        })
                        .catch(err => showGlobalMessage('An unexpected network error occurred.', 'error'));
                    });
                });
            };
            setupIncidentActionListeners();

            // --- START: SCRIPT FOR INCIDENT DETAILS MODAL ---
            const incidentModal = document.getElementById('incident-details-modal');
            const incidentModalContent = document.getElementById('incident-details-modal-content');
            const closeIncidentModalBtn = document.getElementById('close-incident-details-modal');
            const closeIncidentModalFooterBtn = document.getElementById('close-incident-details-modal-footer');

            function closeIncidentModal() { 
                incidentModal.classList.add('hidden'); 
                if (modalMap) {
                    modalMap.remove();
                    modalMap = null;
                }
            }
            closeIncidentModalBtn.addEventListener('click', closeIncidentModal);
            closeIncidentModalFooterBtn.addEventListener('click', closeIncidentModal);
            incidentModal.addEventListener('click', e => { if (e.target === incidentModal) closeIncidentModal(); });

            function formatIncidentDetail(label, value) {
                if (!value || String(value).trim() === '') return ''; // Don't show empty fields
                return `<div class="grid grid-cols-1 sm:grid-cols-3 gap-2 py-2 border-b border-gray-100">
                            <strong class="col-span-1 text-gray-900">${label}:</strong>
                            <span class="col-span-2 text-gray-700">${value}</span>
                        </div>`;
            }

            function populateIncidentModal(data) {
                let fullIncidentType;
                // Check if incident_type is 'other' (case-insensitive, ignoring whitespace) and other_incident_details is not empty
                if (data.incident_type && data.incident_type.trim().toLowerCase() === 'others' && data.other_incident_details && data.other_incident_details.trim() !== '') {
                    fullIncidentType = htmlspecialchars(data.incident_type) + '(' + htmlspecialchars(data.other_incident_details) + ')';
                } else {
                    fullIncidentType = htmlspecialchars(data.incident_type);
                }

                let html = '<div id="incident-map-modal"></div>';
                html += formatIncidentDetail('Report ID', data.report_id);
                html += formatIncidentDetail('Reported By (Email)', htmlspecialchars(data.user_email));
                html += formatIncidentDetail('Location', htmlspecialchars(data.location));
                html += formatIncidentDetail('Incident Type', fullIncidentType);
                html += formatIncidentDetail('Time of Incident', format_time_h12(data.incident_time));
                html += formatIncidentDetail('Reported On', new Date(data.report_timestamp).toLocaleString());

                let imagesHtml = '';
                if (data.front_id_image) {
                    imagesHtml += `<div class="mr-4 mb-2"><p class="font-semibold text-sm mb-1">Front ID</p><img src="data:image/jpeg;base64,${data.front_id_image}" alt="Front ID" class="h-24 w-auto object-cover rounded-md cursor-pointer border" onclick="event.stopPropagation(); showImageModal(this.src)"></div>`;
                }
                if (data.back_id_image) {
                    imagesHtml += `<div class="mr-4 mb-2"><p class="font-semibold text-sm mb-1">Back ID</p><img src="data:image/jpeg;base64,${data.back_id_image}" alt="Back ID" class="h-24 w-auto object-cover rounded-md cursor-pointer border" onclick="event.stopPropagation(); showImageModal(this.src)"></div>`;
                }
                if (data.incident_proof_image) {
                    imagesHtml += `<div class="mr-4 mb-2"><p class="font-semibold text-sm mb-1">Proof of Incident</p><img src="data:image/jpeg;base64,${data.incident_proof_image}" alt="Incident Proof" class="h-24 w-auto object-cover rounded-md cursor-pointer border" onclick="event.stopPropagation(); showImageModal(this.src)"></div>`;
                }

                if (imagesHtml !== '') {
                    html += `<div class="py-2 border-b border-gray-100"><strong class="block text-gray-900 mb-2">Submitted Images:</strong><div class="flex flex-wrap">${imagesHtml}</div></div>`;
                }

                incidentModalContent.innerHTML = html;
            }

            document.querySelectorAll('#incidents-container .clickable-row').forEach(row => {
                row.addEventListener('click', function() {
                    const reportId = this.dataset.reportId;
                    incidentModalContent.innerHTML = '<p>Loading details...</p>';
                    incidentModal.classList.remove('hidden');

                    fetch('actions/get_incident_details.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ report_id: reportId }) })
                    .then(res => res.json())
                    .then(response => {
                        if (response.success) {
                            populateIncidentModal(response.data);

                            const lat = parseFloat(response.data.latitude);
                            const lng = parseFloat(response.data.longitude);

                            if (lat && lng) {
                                if (modalMap) {
                                    modalMap.remove();
                                }
                                modalMap = L.map('incident-map-modal').setView([lat, lng], 17);
                                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                    attribution: '© OpenStreetMap contributors'
                                }).addTo(modalMap);
                                L.marker([lat, lng]).addTo(modalMap);

                                L.polygon(barangaySanMiguelPolygon, { 
                                    color: '#e60000', 
                                    weight: 4, 
                                    fillColor: '#ff0000', 
                                    fillOpacity: 0.1, 
                                    dashArray: '10, 15' 
                                }).addTo(modalMap);

                                setTimeout(() => {
                                    if (modalMap) {
                                        modalMap.invalidateSize();
                                    }
                                }, 10);
                            }

                        } else {
                            incidentModalContent.innerHTML = `<p class="text-red-500">Error: ${response.message || 'Could not fetch details.'}</p>`;
                        }
                    })
                    .catch(err => {
                        incidentModalContent.innerHTML = `<p class="text-red-500">An unexpected network error occurred.</p>`;
                        console.error('Fetch error:', err);
                    });
                });
            });
            // --- END: SCRIPT FOR INCIDENT DETAILS MODAL ---
        }
    });
    </script>
</body>
</html>
<?php
$conn->close();
?>