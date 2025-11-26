<?php
// 1. Start the session
// This is necessary to access and manipulate the current session.
session_start();

// 2. Unset all session variables
// This clears all data stored in the $_SESSION superglobal array,
// such as user_email, user_name, etc.
$_SESSION = array();

// 3. Destroy the session
// This removes the session data from the server and invalidates the session ID
// stored in the user's browser cookie.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// 4. Redirect to the login page
// After the session is destroyed, send the user back to your main login page.
header("Location: index.php");

// 5. Exit
// It's a good practice to call exit() after a header redirect to ensure
// no further code is executed.
exit();
?>