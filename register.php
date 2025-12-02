<?php
// config.php should start the session. If not, uncomment the next line.
// session_start();

include 'header.php';
require 'config.php';

$errors = [];
$success_message = '';

// Check if a success message is in the session and display it
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    // Unset the session variable so it doesn't show again on refresh
    unset($_SESSION['success_message']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Retrieve and trim all form fields
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // 2. Updated validation using preg_match
    if (strlen($name) < 2) {
        $errors[] = 'Name must be at least 2 characters.';
    }

    // USERNAME: Must be 3-20 chars, letters, numbers, underscore, or hyphen.
    if (!preg_match('/^[a-zA-Z0-9_-]{3,20}$/', $username)) {
        $errors[] = 'Username must be 3-20 characters and contain only letters, numbers, underscores, and hyphens.';
    }

    // EMAIL: Best practice is to use filter_var, it's more robust than regex.
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address.';
    }
    
    // PHONE: No change needed, this was already good.
    if (!preg_match('/^\d{10}$/', $phone)) {
        $errors[] = 'Please enter a valid 10-digit phone number.';
    }

    // PASSWORD: Enforce complexity rules.
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    } else if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter.';
    } else if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter.';
    } else if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number.';
    } else if (!preg_match('/[\W_]/', $password)) { // \W matches any non-word character
        $errors[] = 'Password must contain at least one special character.';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    // 3. If no errors, proceed with database insertion
    if (empty($errors)) {
        $db = db_connect();
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // 4. Update the SQL query and bind parameters
        $stmt = $db->prepare('INSERT INTO users (name, username, email, phone, password) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sssss', $name, $username, $email, $phone, $hashed_password);

        if ($stmt->execute()) {
            // Get the ID of the new user to log them in automatically
            $new_user_id = $db->insert_id;
            $_SESSION['user_id'] = $new_user_id; // Automatically log the user in

            // Redirect to profile setup instead of showing a success message here
            header('Location: profile_setup.php');
            exit;
        } else {
            // Check for duplicate entry errors
            if ($db->errno === 1062) { // 1062 is the MySQL error code for duplicate entry
                 if (strpos($db->error, 'email') !== false) {
                    $errors[] = 'This email is already registered.';
                } else if (strpos($db->error, 'username') !== false) {
                    $errors[] = 'This username is already taken.';
                } else if (strpos($db->error, 'phone') !== false) {
                    $errors[] = 'This phone number is already in use.';
                }
            } else {
                $errors[] = 'Database error: Could not register user.';
            }
        }
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Register</title>
    <style>
        body { background: #121212; color: #fff; font-family: Arial, sans-serif; margin: 0; display: flex; justify-content: center; align-items: center; height: 100vh; overflow: hidden; }
        .bg-video { position: fixed; top: 50%; left: 50%; min-width: 100%; min-height: 100%; width: auto; height: auto; z-index: -1; transform: translateX(-50%) translateY(-50%); object-fit: cover; }
        .center-card { display: flex; justify-content: center; align-items: center; z-index: 1; }
        .card { background: rgba(30, 30, 30, 0.85); backdrop-filter: blur(10px); padding: 2rem; border-radius: 12px; width: 2000px; max-width: 90%; box-shadow: 0 4px 15px rgba(0,0,0,0.4); text-align: center; }
        .card h2 { margin-bottom: 1.5rem; margin-top: 1rem; }
        .card .logo { margin-bottom: 1rem; height:200px; width:200px; }
        .error { background: #ff4d4d; color: #fff; padding: 10px; margin-bottom: 1rem; border-radius: 6px; font-size: 14px; text-align: left; }
        .error br:last-child { display: none; }
        form label { display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px; text-align: left; }
        form input { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid transparent; border-radius: 8px; background: #2c2c2c; color: #fff; font-size: 14px; outline: none; box-sizing: border-box; }
        form input:focus { border: 1px solid #00ff99; background: #333; }
        button.primary { width: 10%; padding: 12px; border: none; border-radius: 8px; background: #00ff99; color: #000; font-weight: bold; font-size: 16px; cursor: pointer; transition: background 0.3s ease; margin-top: 10px; }
        button.primary:hover { background: #00cc7a; }
        .login-link { margin-top: 1.5rem; font-size: 14px; }
        .login-link a { color: #00ff99; text-decoration: none; font-weight: bold; }
        .login-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <video autoplay muted loop class="bg-video">
        <source src="assets/bg.mp4" type="video/mp4">
        Your browser does not support the video tag.
    </video>

    <main class="center-card">
        <div class="card">
            <img src="assets/logo.png" alt="Zesty Logo" width="100" class="logo">
            <h2>Create account</h2>

            <?php if (!empty($errors)): ?>
                <div class="error">
                    <?php foreach ($errors as $error): ?>
                        <?= htmlspecialchars($error) ?><br>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="register.php" novalidate>
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">

                <label for="username">Username</label>
                <input type="text" id="username" name="username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">

                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>

                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>

                <button class="primary" type="submit">Register</button>
            </form>
            <div class="login-link">
                Already registered? <a href="index.php">Login</a>
            </div>
        </div>
    </main>
</body>
</html>