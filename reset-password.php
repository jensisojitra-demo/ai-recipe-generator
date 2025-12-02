<?php
// session_start(); // Make sure session is started
require 'config.php';

$errors = [];
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (empty($errors)) {
        $db = db_connect();
        
        // Check if the user exists
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // User exists, generate a token
            $token = bin2hex(random_bytes(50)); // Generate a secure random token
            $expires = time() + 3600; // Token expires in 1 hour

            // Store the token in the database (you'll need to create this table)
            $stmt = $db->prepare("INSERT INTO password_resets (email, token, expires) VALUES (?, ?, ?)");
            $hashed_token = hash('sha256', $token); // Hash the token before storing
            $stmt->bind_param('ssi', $email, $hashed_token, $expires);
            $stmt->execute();

            // *** In a real application, you would email this link ***
            // For this example, we will display it on the screen.
            $reset_link = "http://localhost/reset-password.php?token=" . $token;
            $success_message = "A password reset link has been generated. In a real app, this would be emailed. Please click the link below to reset your password:<br><br><a href='{$reset_link}'>{$reset_link}</a>";

        } else {
            // To prevent user enumeration, show a generic message even if the email doesn't exist.
            $success_message = "If an account with that email exists, instructions to reset your password have been sent.";
        }
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Forgot Password</title>
    <!-- Reusing the same styles from register.php -->
    <style>
        body { color: #fff; font-family: Arial, sans-serif; margin: 0; display: flex; justify-content: center; align-items: center; height: 100vh; overflow: hidden; }
        .bg-video { position: fixed; top: 50%; left: 50%; min-width: 100%; min-height: 100%; width: auto; height: auto; z-index: -1; transform: translateX(-50%) translateY(-50%); object-fit: cover; }
        .center-card { display: flex; justify-content: center; align-items: center; z-index: 1; }
        .card { background: rgba(0, 0, 0, 0.6); backdrop-filter: blur(10px); padding: 2rem; border-radius: 12px; width: 360px; box-shadow: 0 4px 20px rgba(0,0,0,0.5); text-align: center; }
        .card h2 { margin-bottom: 1.5rem; }
        .error, .success { padding: 10px; margin-bottom: 1rem; border-radius: 6px; font-size: 14px; text-align: left; }
        .error { background: #ff4d4d; color: #fff; }
        .success { background: #28a745; color: #fff; line-height: 1.5; }
        .success a { color: #fff; font-weight: bold; }
        form label { display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px; text-align: left; }
        form input { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid transparent; border-radius: 8px; background: #2c2c2c; color: #fff; font-size: 14px; outline: none; box-sizing: border-box; }
        button.primary { width: 100%; padding: 12px; border: none; border-radius: 8px; background: #00ff99; color: #000; font-weight: bold; font-size: 16px; cursor: pointer; transition: background 0.3s ease; margin-top: 10px; }
        .login-link { margin-top: 1.5rem; font-size: 14px; }
        .login-link a { color: #00ff99; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
    <video autoplay muted loop class="bg-video">
        <source src="videos/bg.mp4" type="video/mp4">
    </video>
    <main class="center-card">
        <div class="card">
            <h2>Forgot Password</h2>
            <p style="font-size:14px; color: #ccc; margin-top:-1rem; margin-bottom: 1.5rem;">Enter your email to receive a reset link.</p>

            <?php if (!empty($success_message)): ?>
                <div class="success"><?= $success_message ?></div>
            <?php else: ?>
                <?php if (!empty($errors)): ?>
                    <div class="error"><?= implode('<br>', $errors) ?></div>
                <?php endif; ?>
                <form method="post">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                    <button class="primary" type="submit">Send Reset Link</button>
                </form>
            <?php endif; ?>
            <div class="login-link">
                <a href="index.php">Back to Login</a>
            </div>
        </div>
    </main>
</body>
</html>
