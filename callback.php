<?php
require_once 'vendor/autoload.php';

// It's good practice to start the session at the beginning.
session_start();

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Init configuration
$clientID = $_ENV['GOOGLE_OAUTH_CLIENT_ID_INCIDENT'];
$clientSecret = $_ENV['GOOGLE_OAUTH_CLIENT_SECRET_INCIDENT'];
$redirectUri = 'http://localhost/p2-local/callback.php';
//$redirectUri = 'https://sanmiguelpasigblotter.com/callback.php';

$client = new Google_Client();
$client->setClientId($clientID);
$client->setClientSecret($clientSecret);
$client->setRedirectUri($redirectUri);
$client->addScope('email');
$client->addScope('profile');

if (isset($_GET['code'])) {
    try {
        // Exchange the authorization code for an access token
        $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

        // **Debugging Step:** Dump the token to see what Google is returning
        // var_dump($token);
        // exit(); // Use exit to prevent further execution while debugging

        // Check if there was an error fetching the token
        if (isset($token['error'])) {
            // If there is an error, you can log it or display a generic error message.
            // For debugging, you can display the error. In production, you would handle this more gracefully.
            throw new Exception('Error fetching access token: ' . $token['error_description']);
        }

        // Ensure the access token exists before trying to use it
        if (!isset($token['access_token'])) {
            throw new Exception('Failed to retrieve access token.');
        }

        $client->setAccessToken($token);

        // Get profile info
        $google_oauth = new Google\Service\Oauth2($client);
        $google_account_info = $google_oauth->userinfo->get();
        $email = $google_account_info->email;
        $name = $google_account_info->name;

        // Store user information in the session
        $_SESSION['user_email'] = $email;
        $_SESSION['user_name'] = $name;
        $_SESSION['oauth_type'] = 'blotter';

        // Redirect to the desired page
        header('Location: incidentform.php');
        exit();

    } catch (Exception $e) {
        // Handle exceptions, such as network errors or invalid grants
        // In a production environment, you would log this error and show a user-friendly message.
        die('An error occurred: ' . $e->getMessage());
    }
} else {
    // If the 'code' is not present, redirect to the login page
    header('Location: index.php');
    exit();
}
?>