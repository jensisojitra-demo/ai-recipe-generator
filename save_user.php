<?php

// Check if the form was submitted using the POST method
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Check if the 'username' field is not empty
    if (!empty($_POST['username'])) {

        // Get the username from the form submission and sanitize it for security
        $username = htmlspecialchars($_POST['username']);

        // Set the cookie to expire in 30 days
        $expiration = time() + (86400 * 30); // 86400 seconds = 1 day
        setcookie("username", $username, $expiration, "/");

    }
}

// Redirect the user back to the main page
header("Location: index.php");
exit(); // Important to stop the script after a redirect

?>