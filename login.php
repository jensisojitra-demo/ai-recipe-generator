<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login - Zesty</title>
  <link rel="stylesheet" href="style.css">
  <style>
form input {

 margin-bottom: 25px; 
}

form label {
  display: block;
  margin-bottom: 15px;   /* space between text and input box */
  font-weight: 500;
}

</style>
</head>
<body>
  <img src="assets/logo.png" alt="Zesty Logo" width="100">

<!-- Video Background -->
<video autoplay muted loop class="bg-video">
  <source src="assets/bg.mp4" type="video/mp4">
</video>

<div class="form-container">
  <div class="form-box">
    <h2>Login</h2>
    <form method="POST" action="login.php">
      <input type="text" name="username" placeholder="Username" required><br><br>
      <input type="password" name="password" placeholder="Password" required><br><br>
      <button type="submit">Login</button>
    </form>
  </div>
</div>

</body>
</html>
