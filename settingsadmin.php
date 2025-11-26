<?php
    require_once 'includes/auth_checkadmin.php';
    require_once 'includes/header.php';

// Direct MySQL connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "p2";
$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Retrieve session variables
$google_loggedin = $_SESSION['google_loggedin'];
$google_email = $_SESSION['google_email'];
$google_name = $_SESSION['google_name']; // Keep as a fallback
$google_picture = $_SESSION['google_picture'];
$user_role = $_SESSION['user_role'];


// --- START: MODIFIED BLOCK ---
// Fetch the user's first and last name from the `accounts` table.
$user_full_name = $google_name; // Default to the name from Google session

// Prepare and execute the query to get names from the local database
if ($stmt = $conn->prepare("SELECT first_name, last_name FROM accounts WHERE email = ?")) {
    $stmt->bind_param("s", $google_email);
    $stmt->execute();
    $result_user = $stmt->get_result();
    
    // Check if a user was found
    if ($user_row = $result_user->fetch_assoc()) {
        $db_first_name = $user_row['first_name'];
        $db_last_name = $user_row['last_name'];
        
        // If both names exist in the database, construct the full name
        if (!empty($db_first_name) && !empty($db_last_name)) {
            $user_full_name = $db_first_name . ' ' . $db_last_name;
        }
    }
    $stmt->close();
}
// --- END: MODIFIED BLOCK ---


require_once 'includes/sidebaradmin.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Barangay San Miguel</title>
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
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-light-gray">

    <?php
    // Read the sidebar state from localStorage via a small script
    // This must run before any HTML for the sidebar is rendered to prevent flicker
    echo '<script>';
    echo 'if (localStorage.getItem(\'sidebarState\') === \'collapsed\') {';
    echo ' document.documentElement.classList.add(\'js-sidebar-initial-collapsed\');';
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
                    <!-- Hamburger Toggle Button -->
                    <button id="sidebarToggle" class="mr-4 text-white hover:text-gray-300">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="text-3xl font-bold">Settings</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <img src="pics/Pasig.png" alt="Pasig Logo" class="h-12 object-contain">
                    <img src="pics/Pasig circle.png" alt="Pasig Circle Logo" class="h-12 object-contain">
                </div>
            </header>

            <!-- Settings Content -->
            <main class="p-6 flex-1 overflow-y-auto">
                <div class="max-w-4xl mx-auto">

                    <!-- Profile Settings Card -->
                    <div class="bg-white p-8 rounded-xl shadow-md mb-8">
                        <h2 class="text-2xl font-bold text-gray-800 border-b pb-4 mb-6">Profile Settings</h2>
                        
                        <!-- Profile Info Section -->
                            <div>
                            <div class="mb-6"> <!-- Added margin-bottom for spacing -->
                                <label class="block text-sm font-medium text-gray-500">Full Name</label>
                                <p class="mt-1 text-lg font-semibold text-gray-800"><?= htmlspecialchars($user_full_name ?? 'N/A') ?></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-500">Email Address</label>
                                <p class="mt-1 text-lg font-semibold text-gray-800"><?= htmlspecialchars($google_email ?? 'N/A') ?></p>
                            </div>
                        </div>

                        <!-- Profile Picture Section -->
                        <div class="mt-8"> <!-- Increased margin-top -->
                            <label class="block text-sm font-medium text-gray-500">Profile Picture</label>
                            <div class="mt-2 flex items-center space-x-4">
                                <img class="h-16 w-16 rounded-full" src="<?= htmlspecialchars($google_picture ?? 'pics/default-avatar.png') ?>" alt="Current profile photo">
                            </div>
                        </div>
                        <br>
                        
                        <!-- Data Export Section -->
                        <div class="mt-8 pt-6 border-t">
                            <h3 class="text-lg font-semibold text-gray-700 mb-4">Data Export</h3>
                            
                            <!-- Export Blotter Data -->
                            <div class="mb-6">
                                <p class="text-sm text-gray-500 mb-4">
                                    Click the button below to export all blotter data to a CSV file.
                                </p>
                                <a href="actions/export_blotter.php" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    Export Blotter to CSV
                                </a>
                            </div>

                            <!-- NEW: Export Incident Report Data Button-->
                            <div>
                                <p class="text-sm text-gray-500 mb-4">
                                    Click the button below to export all incident report data to a CSV file.
                                </p>
                                <a href="actions/export_incident_report.php" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    Export Incident Report to CSV
                                </a>
                            </div>
                            <!-- END NEW: Export Incident Report Data Button -->

                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="js/sidebar.js" defer></script>
    <script>
        // This script runs before the page is rendered
        if (localStorage.getItem('sidebarState') === 'collapsed') {
            document.documentElement.classList.add('sidebar-collapsed');
        }
    </script>
</body>
</html>