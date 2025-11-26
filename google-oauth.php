<?php
// Initialize the session
session_start();

// Include the Composer autoloader
require_once __DIR__ . '/vendor/autoload.php';

// Include the AuditLogger class
require_once 'includes/AuditLogger.php';

// Load the .env file
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// --- Configuration ---
// Google OAuth Configuration
$google_oauth_client_id = $_ENV['GOOGLE_OAUTH_CLIENT_ID_BLOTTER'];
$google_oauth_client_secret = $_ENV['GOOGLE_OAUTH_CLIENT_SECRET_BLOTTER'];
$google_oauth_redirect_uri = 'http://localhost/p2-local/google-oauth.php';
//$google_oauth_redirect_uri = 'https://sanmiguelpasigblotter.com/google-oauth.php';

// Database Configuration
$db_server = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "p2";

// --- Pre-authentication Checks ---
// Check if user is already logged in and redirect them
if (isset($_SESSION['google_loggedin']) && $_SESSION['google_loggedin'] === TRUE) {
    $redirect_page = ($_SESSION['user_role'] === 'admin') ? 'dashboardadmin.php' : 'dashboard.php';
    header('Location: ' . $redirect_page);
    exit;
}

// --- Database Connection ---
try {
    $pdo = new PDO("mysql:host=$db_server;dbname=$db_name", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    // In a real application, you would log this error, not just display it
    exit('Database connection failed: ' . $e->getMessage());
}

// --- Initialize Google Client (High-Level Library Approach) ---
$client = new Google_Client();
$client->setClientId($google_oauth_client_id);
$client->setClientSecret($google_oauth_client_secret);
$client->setRedirectUri($google_oauth_redirect_uri);
$client->addScope('email');
$client->addScope('profile');
$client->setAccessType('offline'); // Important for getting a refresh token

// --- Main OAuth Logic ---
// 1. Check if we have an authorization code from Google's redirect
if (isset($_GET['code'])) {
    try {
        // Exchange authorization code for an access token
        $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

        // Check for errors in the token response
        if (isset($token['error'])) {
            throw new Exception('Error fetching access token: ' . $token['error_description']);
        }
        
        $client->setAccessToken($token);

        // Store tokens in session for potential future use (e.g., API calls)
        $_SESSION['google_access_token'] = $token['access_token'];
        if (isset($token['refresh_token'])) {
            $_SESSION['google_refresh_token'] = $token['refresh_token'];
        }

        // Get user profile information from Google
        $google_oauth = new Google\Service\Oauth2($client);
        $profile = $google_oauth->userinfo->get();

        if (isset($profile->email)) {
            $user_email = strtolower($profile->email);
            $user_role = null;
            $userFullName = '';

            // 2. User Verification: Check email against the local database
            $stmt = $pdo->prepare("SELECT role, first_name, last_name FROM accounts WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $user_email]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            // 3. Authorization: Check if the user exists and has a valid role
            if ($result) {
                $user_role = strtolower($result['role']);
                $userFullName = trim($result['first_name'] . ' ' . $result['last_name']);
            }

            $allowed_roles = ['admin', 'desk officer'];
            if (!$user_role || !in_array($user_role, $allowed_roles)) {
                // If the user's email is not in the DB or role is not allowed, reject access
                header("Location: indexstaff.php?error=unauthorized_user");
                exit();
            }

            // 4. Session Management: User is authenticated and authorized, create the session
            session_regenerate_id(true); // Security best practice
            $_SESSION['google_loggedin'] = TRUE;
            $_SESSION['google_email'] = $profile->email;
            $_SESSION['google_name'] = $userFullName; // Use the verified name from your database
            $_SESSION['google_picture'] = $profile->picture ?? ''; // Use null coalescing operator
            $_SESSION['login_time'] = time();
            $_SESSION['user_role'] = $user_role;

            // 5. Audit Logging
            $auditLogger = new AuditLogger($db_server, $db_user, $db_pass, $db_name);
            $auditLogger->logUserLogin($profile->email, $userFullName, 'Google OAuth');
            
            // Optional: Set a longer session lifetime
            ini_set('session.gc_maxlifetime', 30 * 24 * 60 * 60);
            session_set_cookie_params(30 * 24 * 60 * 60);

            // 6. Role-Based Redirection
            $redirect_page = ($user_role === 'admin') ? 'dashboardadmin.php' : 'dashboard.php';
            header('Location: ' . $redirect_page);
            exit;

        } else {
            // This would happen if the Google API call failed
            exit('Could not retrieve profile information! Please try again later.');
        }

    } catch (Exception $e) {
        // Handle exceptions from the Google Client library (e.g., invalid code)
        exit('Authentication failed: ' . $e->getMessage());
    }
} else {
    // If no authorization code is present, redirect to Google to start the process
    $authUrl = $client->createAuthUrl();
    header('Location: ' . filter_var($authUrl, FILTER_SANITIZE_URL));
    exit;
}
?>