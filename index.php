<?php
require 'config.php';
if(isset($_SESSION['user_id'])) header('Location: pantrychef.php');
$err = '';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $email = $_POST['email'] ?? '';
    $pass = $_POST['password'] ?? '';
    $db = db_connect();
    $stmt = $db->prepare('SELECT id, password FROM users WHERE email = ?');
    $stmt->bind_param('s',$email);
    $stmt->execute();
    $res = $stmt->get_result();
    if($res->num_rows===1){
        $row = $res->fetch_assoc();
        if(password_verify($pass, $row['password'])){
            $_SESSION['user_id'] = $row['id'];
            header('Location: pantrychef.php'); exit;
        } else { $err = 'Incorrect password.'; }
    } else { $err = 'No account with that email.'; }
}
?>


<?php
$user_message = "Please enter your username below.";
$show_form = true;

// Check if the 'username' cookie is already set
if (isset($_COOKIE['username'])) {
    $username = htmlspecialchars($_COOKIE['username']);
    $user_message = "Welcome back, " . $username . "!";
    $show_form = false; // Hide the form if we already know the user
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Welcome</title>
</head>
<body>

    <h1><?php echo $user_message; ?></h1>

    <?php if ($show_form): ?>
        <form action="save_user.php" method="post">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>
            <button type="submit">Save Username</button>
        </form>
    <?php else: ?>
        <p><a href="logout.php">Not you? Click here to log out.</a></p>
    <?php endif; ?>

</body>
</html>

<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Zesty - Sign In</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>
form input {

 margin-bottom: 25px; 
}

form label {
  display: block;
  margin-bottom: 15px;   /* space between text and input box */
  font-weight: 500;
}

.logo {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  margin-bottom: 20px;
}
.logo img { width: 90px; height:100px; }

</style>
</head>
<body>
     <video autoplay muted loop class="video-bg">
  <source src="assets/bg.mp4" type="video/mp4">
  <!-- fallback if video fails -->
</video>

<div class="bg-hero"></div>
<main class="center-card">
  <div class="card">
    <div class="logo">
      <img src="assets/logo.png" alt="logo" />
      
    </div>
   
    <?php if($err): ?>
      <div class="error"><?=htmlspecialchars($err)?></div>
    <?php endif; ?>
    <form method="post" class="form">
      <label>Email Address</label><br>
      <input type="email" name="email" placeholder="your@email.com" required><br>
      <label>Password</label><br>
      <input type="password" name="password" placeholder="Password" required><br>
      <div class="small"><a href="reset-password.php">Password forgotten?</a></div><br>
      <button class="primary" type="submit">Login</button><br><br>
    </form>
    <div class="footer-note">Do not have an account yet? <a href="register.php">Register</a></div>
  </div>
</main>
</body>
</html>
