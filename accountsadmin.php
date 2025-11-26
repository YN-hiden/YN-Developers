<?php
    require_once 'includes/auth_checkadmin.php';
    require_once 'includes/header.php';
    require_once 'includes/AuditLogger.php';

    // Retrieve session variables
    $google_loggedin = $_SESSION['google_loggedin'];
    $google_email = $_SESSION['google_email'];
    $google_name = $_SESSION['google_name'];
    $google_picture = $_SESSION['google_picture'];

    // --- START: DATABASE CONNECTION AND STATS FETCHING ---
    $db_server = "localhost";
    $db_user = "root";
    $db_pass = "";
    $db_name = "p2";
    $conn = "";

    try {
        $conn = mysqli_connect($db_server, $db_user, $db_pass, $db_name);
        // Set charset for proper handling of characters
        mysqli_set_charset($conn, "utf8");
    } catch (mysqli_sql_exception $e) { // Catch the exception
        die("Database connection failed: " . $e->getMessage()); // Display error
    }

    $message = "";

    // Ensure schema for accounts table is correct
    ensureAccountsSchema($conn);

    // Ensure minimal schema for accounts table (non-destructive)
    function ensureAccountsSchema($conn) {
        // Check for existing columns
        $columns = [];
        if ($resCols = mysqli_query($conn, "SHOW COLUMNS FROM accounts")) {
            while ($c = mysqli_fetch_assoc($resCols)) {
                $columns[strtolower($c['Field'])] = $c;
            }
            mysqli_free_result($resCols);
        }

        // Add missing name columns if they don't exist (placed at end to avoid positional dependencies)
        if (!array_key_exists('first_name', $columns)) {
            mysqli_query($conn, "ALTER TABLE accounts ADD COLUMN first_name VARCHAR(50) NULL");
        }
        if (!array_key_exists('last_name', $columns)) {
            mysqli_query($conn, "ALTER TABLE accounts ADD COLUMN last_name VARCHAR(50) NULL");
        }

        // Ensure email column exists and is sufficiently sized
        if (!array_key_exists('email', $columns)) {
            mysqli_query($conn, "ALTER TABLE accounts ADD COLUMN email VARCHAR(255) NOT NULL");
        } else {
            $emailType = isset($columns['email']['Type']) ? strtolower($columns['email']['Type']) : '';
            if (strpos($emailType, 'varchar(') === 0) {
                $len = (int)preg_replace('/[^0-9]/', '', $emailType);
                if ($len > 0 && $len < 255) {
                    mysqli_query($conn, "ALTER TABLE accounts MODIFY COLUMN email VARCHAR(255) NOT NULL");
                }
            }
        }

    // UPDATE operation
    if (isset($_POST['update_user'])) {
        $old_email = trim($_POST['old_email']);
        $first_name = trim($_POST['first_name_field']);
        $last_name = trim($_POST['last_name_field']);
        $new_email = trim($_POST['email_field']);

        if (!empty($old_email) && !empty($first_name) && !empty($last_name) && !empty($new_email)) {
            // Basic validations similar to CREATE
            if (substr(strtolower($new_email), -10) !== '@gmail.com') {
                $message = "Error: Only emails ending with @gmail.com are allowed.";
            } else if (strlen($new_email) > 50 || strlen($first_name) > 50 || strlen($last_name) > 50) {
                $message = "Error: Fields cannot exceed 50 characters.";
            } else {
                // If changing email, ensure target email not taken by another account
                if (strcasecmp($old_email, $new_email) !== 0) {
                    $check_stmt = mysqli_prepare($conn, "SELECT email FROM accounts WHERE email = ?");
                    if ($check_stmt) {
                        mysqli_stmt_bind_param($check_stmt, "s", $new_email);
                        if (mysqli_stmt_execute($check_stmt)) {
                            mysqli_stmt_store_result($check_stmt);
                            if (mysqli_stmt_num_rows($check_stmt) > 0) {
                                $message = "Error: Another account already uses the new email.";
                            }
                        }
                        mysqli_stmt_close($check_stmt);
                    }
                }

                if (empty($message)) {
                    $stmt = mysqli_prepare($conn, "UPDATE accounts SET first_name = ?, last_name = ?, email = ? WHERE email = ?");
                    if ($stmt === false) {
                        $message = "Database error (prepare update): " . mysqli_error($conn);
                    } else {
                        mysqli_stmt_bind_param($stmt, "ssss", $first_name, $last_name, $new_email, $old_email);
                        if (mysqli_stmt_execute($stmt)) {
                            // Log the user update
                            $auditLogger = new AuditLogger($db_server, $db_user, $db_pass, $db_name);
                            $auditLogger->logUserUpdated($google_email, $google_name, $old_email, $new_email);

                            $message = "User updated successfully!";
                        } else {
                            $message = "Error updating user: " . mysqli_stmt_error($stmt);
                        }
                        mysqli_stmt_close($stmt);
                    }
                }
            }
        } else {
            $message = "Error: All fields are required.";
        }

        // Redirect to avoid form resubmission
        header("Location: accountsadmin.php?message=" . urlencode($message));
        exit;
    }

        // Ensure unique index on email exists
        $hasUniqueEmail = false;
        if ($resIdx = mysqli_query($conn, "SHOW INDEX FROM accounts WHERE Column_name = 'email'")) {
            while ($ri = mysqli_fetch_assoc($resIdx)) {
                if (isset($ri['Non_unique']) && (int)$ri['Non_unique'] === 0) {
                    $hasUniqueEmail = true;
                }
            }
            mysqli_free_result($resIdx);
        }
        if (!$hasUniqueEmail) {
            $chk = mysqli_query($conn, "SHOW INDEX FROM accounts WHERE Column_name = 'email' AND Non_unique = 0");
            $exists = $chk && mysqli_num_rows($chk) > 0;
            if ($chk) { mysqli_free_result($chk); }
            if (!$exists) {
                mysqli_query($conn, "CREATE UNIQUE INDEX idx_accounts_email_unique ON accounts(email)");
            }
        }
    }

    // Helper: detect if id requires manual value on insert
    function accountsIdNeedsManualInsert($conn) {
        $result = mysqli_query($conn, "SHOW COLUMNS FROM accounts LIKE 'id'");
        if ($result && mysqli_num_rows($result) > 0) {
            $col = mysqli_fetch_assoc($result);
            mysqli_free_result($result);
            $extra = isset($col['Extra']) ? strtolower($col['Extra']) : '';
            $default = array_key_exists('Default', $col) ? $col['Default'] : null;
            $isAuto = strpos($extra, 'auto_increment') !== false;
            $isNullable = isset($col['Null']) && strtoupper($col['Null']) === 'YES';
            return !$isAuto && !$isNullable && $default === null; // needs manual id
        }
        return false;
    }

    function getNextAccountsId($conn) {
        $res = mysqli_query($conn, "SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM accounts");
        if ($res) {
            $row = mysqli_fetch_assoc($res);
            mysqli_free_result($res);
            return (int)$row['next_id'];
        }
        return 1;
    }

    // CREATE operation
    if (isset($_POST['add_user'])) {
        $first_name = trim($_POST['first_name_field']); // Trim whitespace
        $last_name = trim($_POST['last_name_field']); // Trim whitespace
        $email = trim($_POST['email_field']); // Trim whitespace
        if (!empty($email) && !empty($first_name) && !empty($last_name)) {
            // VALIDATION: Check if the email ends with @gmail.com (PHP 7+ compatible)
            if (substr(strtolower($email), -10) !== '@gmail.com') {
                $message = "Error: Only emails ending with @gmail.com are allowed.";
            } 
            // VALIDATION: Check for character length (server-side backup)
            else if (strlen($email) > 50 || strlen($first_name) > 50 || strlen($last_name) > 50) {
                $message = "Error: Fields cannot exceed 50 characters.";
            } 
            else {
                // Check if email already exists before attempting to insert
                $check_stmt = mysqli_prepare($conn, "SELECT email FROM accounts WHERE email = ?");
                if ($check_stmt === false) {
                    $message = "Database error (prepare check): " . mysqli_error($conn);
                } else {
                    mysqli_stmt_bind_param($check_stmt, "s", $email);
                    if (!mysqli_stmt_execute($check_stmt)) {
                        $message = "Database error (execute check): " . mysqli_stmt_error($check_stmt);
                    } else {
                        mysqli_stmt_store_result($check_stmt);

                        if (mysqli_stmt_num_rows($check_stmt) > 0) {
                            $message = "Error: Account with this email already exists.";
                        } else {
                            // Prepare statement to prevent SQL injection
                            $needsManualId = accountsIdNeedsManualInsert($conn);
                            if ($needsManualId) {
                                $nextId = getNextAccountsId($conn);
                                $stmt = mysqli_prepare($conn, "INSERT INTO accounts (id, first_name, last_name, email) VALUES (?, ?, ?, ?)");
                                if ($stmt === false) {
                                    $message = "Database error (prepare insert): " . mysqli_error($conn);
                                } else {
                                    mysqli_stmt_bind_param($stmt, "isss", $nextId, $first_name, $last_name, $email);
                                }
                            } else {
                                $stmt = mysqli_prepare($conn, "INSERT INTO accounts (first_name, last_name, email) VALUES (?, ?, ?)");
                                if ($stmt === false) {
                                    $message = "Database error (prepare insert): " . mysqli_error($conn);
                                } else {
                                    mysqli_stmt_bind_param($stmt, "sss", $first_name, $last_name, $email);
                                }
                            }
                            if ($stmt && empty($message)) {
                                if (mysqli_stmt_execute($stmt)) {
                                    // Log the user addition
                                    $auditLogger = new AuditLogger($db_server, $db_user, $db_pass, $db_name);
                                    $auditLogger->logUserAdded($google_email, $google_name, $email);
                                    
                                    $message = "User added successfully!";
                                } else {
                                    // General error during insert, capture MySQL error
                                    $message = "Error adding user: " . mysqli_stmt_error($stmt);
                                }
                                mysqli_stmt_close($stmt);
                            }
                        }
                    }
                    mysqli_stmt_close($check_stmt);
                }
            }
        } else {
            $message = "Error: All fields are required.";
        }
    }

    // DELETE operation
    if (isset($_GET['delete_user'])) {
        $email_to_delete = trim($_GET['delete_user']); // Trim whitespace
        // Prepare statement to prevent SQL injection
        $stmt = mysqli_prepare($conn, "DELETE FROM accounts WHERE email = ?");
        if ($stmt === false) {
            $message = "Database error (prepare delete): " . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($stmt, "s", $email_to_delete);
            if (mysqli_stmt_execute($stmt)) {
            // Log the user deletion
            $auditLogger = new AuditLogger($db_server, $db_user, $db_pass, $db_name);
            $auditLogger->logUserDeleted($google_email, $google_name, $email_to_delete);
            
            $message = "User deleted successfully!";
            } else {
                $message = "Error deleting user: " . mysqli_stmt_error($stmt);
            }
            mysqli_stmt_close($stmt);
        }
        // Redirect to clean up the URL after deletion
        header("Location: accountsadmin.php?message=" . urlencode($message));
        exit;
    }

    // Handle message from redirect after delete
    if (isset($_GET['message'])) {
        $message = htmlspecialchars($_GET['message']);
    }


    // Fetch all users for READ operation
    $users = [];
    // Select the first_name, last_name, and email
    $admin_email_to_exclude = 'brgysanmiguelpasigblotter@gmail.com';
    $stmt_select = mysqli_prepare($conn, "SELECT first_name, last_name, email FROM accounts WHERE email != ? ORDER BY email ASC");
    mysqli_stmt_bind_param($stmt_select, "s", $admin_email_to_exclude);
    mysqli_stmt_execute($stmt_select);
    $result = mysqli_stmt_get_result($stmt_select);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $users[] = $row;
        }
        mysqli_free_result($result); // Free result set
    } else {
        $message = "Error fetching users: " . mysqli_error($conn);
    }

    // Close connection at the end of the script
    mysqli_close($conn);
    
require_once 'includes/sidebaradmin.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay San Miguel Dashboard</title>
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

     <!-- START: FIX - THIS SCRIPT IS THE KEY -->
    <?php
    // This script block is identical to the one in your working dashboard.php.
    // It runs before any HTML is rendered to prevent the sidebar from flickering on page load.
    echo '<script>';
    echo 'if (localStorage.getItem(\'sidebarState\') === \'collapsed\') {';
    // This specific class name is likely used by your CSS to apply the initial state without animation.
    echo '    document.documentElement.classList.add(\'js-sidebar-initial-collapsed\');';
    echo '}';
    echo '</script>';
    ?>
    <!-- END: FIX -->
    
    <div class="flex h-screen overflow-hidden">
        <!-- START: FULL SIDEBAR HTML (RESTORED) -->
        <?php
            // Call the function to render the sidebar
            sidepanel($google_picture);
        ?>

        <!-- Main Content -->
        <div id="mainContent" class="flex-1 ml-64 flex flex-col">
            
            <!-- START: Global Message Display -->
            <div id="global-message"class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-[100] transition-all duration-300 ease-out transform opacity-0 scale-95 hidden">
                <div class="px-6 py-3 rounded-lg shadow-lg text-white text-center w-auto max-w-lg bg-gray-800">
                    <span id="global-message-text" class="font-medium"></span>
                </div>
            </div>


            <!-- START: FULL HEADER HTML (RESTORED) -->
            <header class="bg-primary text-white p-4 flex justify-between items-center shadow-md z-10">
                <div class="flex items-center">
                    <!-- Hamburger Toggle Button -->
                    <button id="sidebarToggle" class="mr-4 text-white hover:text-gray-300">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="text-3xl font-bold">Manage Accounts</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <img src="pics/Pasig.png" alt="Pasig Logo" class="h-12 object-contain">
                    <img src="pics/Pasig circle.png" alt="Pasig Circle Logo" class="h-12 object-contain">
                </div>
            </header>
            <!-- END: FULL HEADER HTML (RESTORED) -->

            <main class="flex-1 overflow-y-auto p-4">
                <div class="container mx-auto">

                    <!-- Create User Form -->
                    <div class="bg-white p-6 rounded-lg shadow-md mb-6">
                        <h2 class="text-xl font-semibold mb-4">Add New Account</h2>
                        <form action="" method="POST" class="space-y-4">
                            <div>
                                <label for="add_first_name_field" class="block text-sm font-medium text-gray-700 mb-1">First Name:</label>
                                <div class="relative">
                                    <input type="text" id="add_first_name_field" name="first_name_field" class="block w-full border border-gray-300 rounded-md shadow-sm p-2 pr-16" placeholder="Enter first name" maxlength="50">
                                    <span id="char-counter-first-name" class="absolute inset-y-0 right-0 flex items-center pr-3 text-sm text-gray-500 pointer-events-none">0 / 50</span>
                                </div>
                            </div>
                            <div>
                                <label for="add_last_name_field" class="block text-sm font-medium text-gray-700 mb-1">Last Name:</label>
                                <div class="relative">
                                    <input type="text" id="add_last_name_field" name="last_name_field" class="block w-full border border-gray-300 rounded-md shadow-sm p-2 pr-16" placeholder="Enter last name" maxlength="50">
                                    <span id="char-counter-last-name" class="absolute inset-y-0 right-0 flex items-center pr-3 text-sm text-gray-500 pointer-events-none">0 / 50</span>
                                </div>
                            </div>
                            <div>
                                <label for="add_email_field" class="block text-sm font-medium text-gray-700 mb-1">Email:</label>
                                <div class="relative">
                                    <input type="text" id="add_email_field" name="email_field" class="block w-full border border-gray-300 rounded-md shadow-sm p-2 pr-16" placeholder="Enter new email" maxlength="50">
                                    <span id="char-counter-email" class="absolute inset-y-0 right-0 flex items-center pr-3 text-sm text-gray-500 pointer-events-none">0 / 50</span>
                                </div>
                            </div>
                            <button type="submit" name="add_user" class="bg-primary text-white px-4 py-2 rounded-md hover:bg-secondary">Add Account</button>
                        </form>
                    </div>

                    <!-- Read Users -->
                    <div class="bg-white p-6 rounded-lg shadow-md mb-6">
                        <h2 class="text-xl font-semibold mb-4">Existing Accounts</h2>
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">First Name</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Last Name</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">No accounts found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo htmlspecialchars($user['first_name']); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo htmlspecialchars($user['last_name']); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo htmlspecialchars($user['email']); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <form method="POST" class="inline-flex items-center space-x-2">
                                                    <input type="hidden" name="old_email" value="<?php echo htmlspecialchars($user['email']); ?>">
                                                    <input type="text" name="first_name_field" value="<?php echo htmlspecialchars($user['first_name']); ?>" class="border border-gray-300 rounded px-2 py-1 w-28" maxlength="50" placeholder="First">
                                                    <input type="text" name="last_name_field" value="<?php echo htmlspecialchars($user['last_name']); ?>" class="border border-gray-300 rounded px-2 py-1 w-28" maxlength="50" placeholder="Last">
                                                    <input type="text" name="email_field" value="<?php echo htmlspecialchars($user['email']); ?>" class="border border-gray-300 rounded px-2 py-1 w-56" maxlength="50" placeholder="Email">
                                                    <button type="submit" name="update_user" class="text-blue-600 hover:text-blue-900">Save</button>
                                                </form>
                                                <a href="?delete_user=<?php echo urlencode(htmlspecialchars($user['email'])); ?>" class="text-red-600 hover:text-red-900 ml-4" onclick="return confirm('Are you sure you want to delete this account?');">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Recent Audit Logs removed from this page -->
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/sidebar.js" defer></script>

    <script>
    if (localStorage.getItem('sidebarState') === 'collapsed') {
        document.documentElement.classList.add('sidebar-collapsed');
    }
    </script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- START: GLOBAL MESSAGE LOGIC ---
        const globalMessageContainer = document.getElementById('global-message');
        const globalMessageContent = globalMessageContainer.querySelector('div');
        const globalMessageText = document.getElementById('global-message-text');
        
        const serverMessage = "<?php echo !empty($message) ? htmlspecialchars($message) : ''; ?>";

        if (serverMessage) {
            globalMessageText.textContent = serverMessage;
            globalMessageContent.classList.remove('bg-red-500', 'bg-green-500', 'bg-gray-800');

            if (serverMessage.includes('Error')) {
                globalMessageContent.classList.add('bg-red-500');
            } else {
                globalMessageContent.classList.add('bg-green-500');
            }
            globalMessageContent.classList.add('text-white');
            globalMessageContainer.style.pointerEvents = 'none';

            globalMessageContainer.classList.remove('hidden');
            void globalMessageContainer.offsetWidth;
            globalMessageContainer.classList.remove('opacity-0', 'scale-95');
            globalMessageContainer.classList.add('opacity-100', 'scale-100');
            globalMessageContainer.style.pointerEvents = 'auto';

            setTimeout(() => {
                globalMessageContainer.classList.remove('opacity-100', 'scale-100');
                globalMessageContainer.classList.add('opacity-0', 'scale-95');
                globalMessageContainer.style.pointerEvents = 'none';
                setTimeout(() => {
                    globalMessageContainer.classList.add('hidden');
                }, 300);
            }, 3000);
        }

        if (window.history.replaceState) {
            const url = new URL(window.location);
            if (url.searchParams.has('message')) {
                url.searchParams.delete('message');
                window.history.replaceState({path: url.href}, '', url.href);
            }
        }
        // --- END: GLOBAL MESSAGE LOGIC ---

        // --- START: REUSABLE CHARACTER COUNTER LOGIC ---
        /**
         * Sets up a character counter for a given text input field.
         * @param {string} inputId The ID of the input element.
         * @param {string} counterId The ID of the span element to display the count.
         */
        function setupCharCounter(inputId, counterId) {
            const inputField = document.getElementById(inputId);
            const charCounter = document.getElementById(counterId);
            const maxLength = inputField.maxLength;

            if (inputField && charCounter) {
                const updateCounter = () => {
                    const currentLength = inputField.value.length;
                    charCounter.textContent = `${currentLength} / ${maxLength}`;

                    // Reset colors
                    charCounter.classList.remove('text-red-500', 'text-yellow-500', 'text-gray-500');

                    // Apply new color based on length
                    if (currentLength === maxLength) {
                        charCounter.classList.add('text-red-500');
                    } else if (currentLength > maxLength - 10) {
                        charCounter.classList.add('text-yellow-500');
                    } else {
                        charCounter.classList.add('text-gray-500');
                    }
                };

                inputField.addEventListener('input', updateCounter);
                // Trigger event on page load in case of pre-filled values
                updateCounter(); 
            }
        }

        // Initialize all character counters
        setupCharCounter('add_first_name_field', 'char-counter-first-name');
        setupCharCounter('add_last_name_field', 'char-counter-last-name');
        setupCharCounter('add_email_field', 'char-counter-email');
        // --- END: REUSABLE CHARACTER COUNTER LOGIC ---
    });
</script>
</body>
</html>