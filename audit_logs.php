<?php
    require_once 'includes/auth_checkadmin.php';
    require_once 'includes/header.php';
    require_once 'includes/AuditLogger.php';

// Retrieve session variables
$google_loggedin = $_SESSION['google_loggedin'];
$google_email = $_SESSION['google_email'];
$google_name = $_SESSION['google_name'];
$google_picture = $_SESSION['google_picture'];

// Initialize AuditLogger
$auditLogger = new AuditLogger();

// Get filter parameters
$user_filter = isset($_GET['user']) ? $_GET['user'] : '';
$action_filter = isset($_GET['action']) ? $_GET['action'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Get audit logs for the current page
$audit_logs = $auditLogger->getAuditLogs($limit, $offset, $user_filter, $action_filter, $date_from, $date_to);

// Get audit statistics
$audit_stats = $auditLogger->getAuditStats($date_from, $date_to);

// Get total count for pagination
$total_logs = $auditLogger->getAuditLogsCount($user_filter, $action_filter, $date_from, $date_to);
$total_pages = max(1, ceil($total_logs / $limit));

// Helper function to format action names
function formatActionName($action) {
    $action_names = [
        'USER_LOGIN' => 'User Login',
        'USER_LOGOUT' => 'User Logout',
        'CREATED_BLOTTER_ENTRY' => 'Created Blotter Entry',
        'UPDATED_BLOTTER_ENTRY' => 'Updated Blotter Entry',
        'DELETED_BLOTTER_ENTRY' => 'Deleted Blotter Entry',
        'ARCHIVED_BLOTTER_ENTRY' => 'Archived Blotter Entry',
        'UNARCHIVED_BLOTTER_ENTRY' => 'Unarchived Blotter Entry',
        'ADDED_USER' => 'Added User',
        'UPDATED_USER' => 'Updated User',
        'DELETED_USER' => 'Deleted User',
        'CREATED_INCIDENT_REPORT' => 'Created Incident Report',
        'ACCEPTED_INCIDENT_REPORT' => 'Accepted Incident Report',
        'REJECTED_INCIDENT_REPORT' => 'Rejected Incident Report',
        'EXPORTED_CSV' => 'Exported CSV',
        'EXPORTED_PDF' => 'Exported PDF',
        'SYSTEM_ERROR' => 'System Error'
    ];
    
    return $action_names[$action] ?? $action;
}

// Helper function to get action color
function getActionColor($action) {
    $colors = [
        'USER_LOGIN' => 'bg-green-100 text-green-800',
        'USER_LOGOUT' => 'bg-gray-100 text-gray-800',
        'CREATED_BLOTTER_ENTRY' => 'bg-blue-100 text-blue-800',
        'UPDATED_BLOTTER_ENTRY' => 'bg-yellow-100 text-yellow-800',
        'DELETED_BLOTTER_ENTRY' => 'bg-red-100 text-red-800',
        'ARCHIVED_BLOTTER_ENTRY' => 'bg-orange-100 text-orange-800',
        'UNARCHIVED_BLOTTER_ENTRY' => 'bg-purple-100 text-purple-800',
        'ADDED_USER' => 'bg-green-100 text-green-800',
        'UPDATED_USER' => 'bg-yellow-100 text-yellow-800',
        'DELETED_USER' => 'bg-red-100 text-red-800',
        'CREATED_INCIDENT_REPORT' => 'bg-blue-100 text-blue-800',
        'ACCEPTED_INCIDENT_REPORT' => 'bg-green-100 text-green-800',
        'REJECTED_INCIDENT_REPORT' => 'bg-red-100 text-red-800',
        'EXPORTED_CSV' => 'bg-indigo-100 text-indigo-800',
        'EXPORTED_PDF' => 'bg-pink-100 text-pink-800',
        'SYSTEM_ERROR' => 'bg-red-100 text-red-800'
    ];
    
    return $colors[$action] ?? 'bg-gray-100 text-gray-800';
}

require_once 'includes/sidebaradmin.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Logs - Barangay San Miguel</title>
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
            <!-- Top Header -->
            <header class="bg-primary text-white p-4 flex justify-between items-center shadow-md z-10">
                <div class="flex items-center">
                    <button id="sidebarToggle" class="mr-4 text-white hover:text-gray-300">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="text-3xl font-bold">Audit Logs</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <img src="pics/Pasig.png" alt="Pasig Logo" class="h-12 object-contain">
                    <img src="pics/Pasig circle.png" alt="Pasig Circle Logo" class="h-12 object-contain">
                </div>
            </header>

            <!-- Main Content -->
            <main class="p-6 flex-1 overflow-y-auto">
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                    <div class="bg-white p-6 rounded-lg shadow-md">
                        <div class="flex items-center">
                            <div class="p-2 bg-blue-100 rounded-lg">
                                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Total Actions</p>
                                <p class="text-2xl font-semibold text-gray-900"><?= $total_logs ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white p-6 rounded-lg shadow-md">
                        <div class="flex items-center">
                            <div class="p-2 bg-green-100 rounded-lg">
                                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                                </svg>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Unique Users</p>
                                <p class="text-2xl font-semibold text-gray-900"><?= count(array_unique(array_column($audit_logs, 'user_email'))) ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white p-6 rounded-lg shadow-md">
                        <div class="flex items-center">
                            <div class="p-2 bg-yellow-100 rounded-lg">
                                <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Today's Actions</p>
                                <p class="text-2xl font-semibold text-gray-900"><?= count(array_filter($audit_logs, function($log) { return date('Y-m-d', strtotime($log['timestamp'])) === date('Y-m-d'); })) ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white p-6 rounded-lg shadow-md">
                        <div class="flex items-center">
                            <div class="p-2 bg-purple-100 rounded-lg">
                                <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                </svg>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Most Common Action</p>
                                <p class="text-lg font-semibold text-gray-900"><?= !empty($audit_stats) ? formatActionName($audit_stats[0]['action']) : 'N/A' ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="bg-white p-6 rounded-lg shadow-md mb-6">
                    <h2 class="text-xl font-semibold mb-4">Filters</h2>
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                        <div>
                            <label for="user" class="block text-sm font-medium text-gray-700 mb-1">User Email</label>
                            <input type="text" id="user" name="user" value="<?= htmlspecialchars($user_filter) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Filter by user email">
                        </div>
                        <div>
                            <label for="action" class="block text-sm font-medium text-gray-700 mb-1">Action</label>
                            <select id="action" name="action" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Actions</option>
                                <option value="USER_LOGIN" <?= $action_filter === 'USER_LOGIN' ? 'selected' : '' ?>>User Login</option>
                                <option value="USER_LOGOUT" <?= $action_filter === 'USER_LOGOUT' ? 'selected' : '' ?>>User Logout</option>
                                <option value="CREATED_BLOTTER_ENTRY" <?= $action_filter === 'CREATED_BLOTTER_ENTRY' ? 'selected' : '' ?>>Created Blotter Entry</option>
                                <option value="ADDED_USER" <?= $action_filter === 'ADDED_USER' ? 'selected' : '' ?>>Added User</option>
                                <option value="UPDATED_USER" <?= $action_filter === 'UPDATED_USER' ? 'selected' : '' ?>>Updated User</option>
                                <option value="DELETED_USER" <?= $action_filter === 'DELETED_USER' ? 'selected' : '' ?>>Deleted User</option>
                                <option value="EXPORTED_CSV" <?= $action_filter === 'EXPORTED_CSV' ? 'selected' : '' ?>>Exported CSV</option>
                                <option value="EXPORTED_PDF" <?= $action_filter === 'EXPORTED_PDF' ? 'selected' : '' ?>>Exported PDF</option>
                            </select>
                        </div>
                        <div>
                            <label for="date_from" class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                            <input type="date" id="date_from" name="date_from" value="<?= htmlspecialchars($date_from) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label for="date_to" class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                            <input type="date" id="date_to" name="date_to" value="<?= htmlspecialchars($date_to) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full bg-blue-500 text-white px-4 py-2 rounded-md hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500">Apply Filters</button>
                        </div>
                    </form>
                </div>

                <!-- Audit Logs Table -->
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-xl font-semibold">Audit Logs</h2>
                                <p class="text-sm text-gray-600">
                                    <?php if ($total_logs > 0): ?>
                                        Showing records <?= $offset + 1 ?> to <?= $offset + count($audit_logs) ?> of <?= $total_logs ?>
                                    <?php else: ?>
                                        No records found
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Timestamp</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Details</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP Address</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($audit_logs)): ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-4 text-center text-gray-500">No audit logs found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($audit_logs as $log): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?= date('M j, Y g:i A', strtotime($log['timestamp'])) ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <div>
                                                    <div class="font-medium"><?= htmlspecialchars($log['user_name']) ?></div>
                                                    <div class="text-gray-500"><?= htmlspecialchars($log['user_email']) ?></div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= getActionColor($log['action']) ?>">
                                                    <?= formatActionName($log['action']) ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-900 max-w-xs break-words">
                                                <!-- =================== MODIFIED CODE BLOCK START =================== -->
                                                <?php if ($log['details']): ?>
                                                    <?php 
                                                    $details = json_decode($log['details'], true);

                                                    // Special handling for Updated Blotter Entry to show only the case number
                                                    if ($log['action'] === 'UPDATED_BLOTTER_ENTRY' && isset($details['case_no'])) {
                                                        echo '<div><span class="font-medium">Case no:</span> ' . htmlspecialchars($details['case_no']) . '</div>';
                                                    } 
                                                    // Standard handling for other actions with JSON details
                                                    elseif (is_array($details)) {
                                                        echo '<div class="space-y-1">';
                                                        foreach ($details as $key => $value) {
                                                            $display_value = is_scalar($value) ? $value : json_encode($value);
                                                            echo '<div><span class="font-medium">' . htmlspecialchars(ucfirst(str_replace('_', ' ', $key))) . ':</span> ' . htmlspecialchars($display_value) . '</div>';
                                                        }
                                                        echo '</div>';
                                                    } 
                                                    // Fallback for details that are just a simple string
                                                    else {
                                                        echo htmlspecialchars($log['details']);
                                                    }
                                                    ?>
                                                <?php else: ?>
                                                    <span class="text-gray-400">No details</span>
                                                <?php endif; ?>
                                                <!-- =================== MODIFIED CODE BLOCK END =================== -->
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?= htmlspecialchars($log['ip_address']) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination Block -->
                    <?php if ($total_pages > 1): ?>
                        <div class="px-6 py-4 border-t border-gray-200 bg-gray-50">
                            <div class="flex items-center justify-between">
                                <div class="text-sm text-gray-700">
                                    Page <?= $page ?> of <?= $total_pages ?>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <!-- Previous Button -->
                                    <?php if ($page > 1): ?>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500 font-medium transition-colors">Previous</a>
                                    <?php else: ?>
                                        <span class="px-4 py-2 bg-gray-300 text-gray-500 rounded-md cursor-not-allowed font-medium">Previous</span>
                                    <?php endif; ?>
                                    
                                    <!-- Page Numbers -->
                                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="px-3 py-2 <?= $i === $page ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?> rounded-md transition-colors"><?= $i ?></a>
                                    <?php endfor; ?>
                                    
                                    <!-- Next Button -->
                                    <?php if ($page < $total_pages): ?>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500 font-medium transition-colors">Next</a>
                                    <?php else: ?>
                                        <span class="px-4 py-2 bg-gray-300 text-gray-500 rounded-md cursor-not-allowed font-medium">Next</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script src="js/sidebar.js" defer></script>
    <script>
        if (localStorage.getItem('sidebarState') === 'collapsed') {
            document.documentElement.classList.add('sidebar-collapsed');
        }
    </script>

</body>
</html>