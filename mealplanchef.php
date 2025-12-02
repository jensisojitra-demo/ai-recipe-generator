<?php
require 'config.php';
if(!isset($_SESSION['user_id'])) header('Location: index.php');
$uid = $_SESSION['user_id'];
$err='';
$planData=null;

if($_SERVER['REQUEST_METHOD']==='POST'){
    $gender = $_POST['gender'] ?? '';
    $age = intval($_POST['age'] ?? 0);
    $diet = $_POST['diet'] ?? '';
    // Note: The Spoonacular API for meal plans doesn't use all these parameters directly.
    // The targetCalories is the main driver. This is a simplified example.
    $key = SPOONACULAR_KEY;
    $url = "https://api.spoonacular.com/mealplanner/generate?timeFrame=week&targetCalories=2000&apiKey=$key";
    if($diet) $url .= "&diet=".urlencode($diet);
    
    $ch = curl_init($url);
    curl_setopt($ch,CURLOPT_RETURNTRANSFER,true);
    $resp = curl_exec($ch);
    
    if(curl_errno($ch)){ 
        $err=curl_error($ch);
    } else {
        $planData = json_decode($resp,true);
        if(isset($planData['status']) && $planData['status'] === 'failure') {
            $err = $planData['message'] ?? 'An API error occurred.';
            $planData = null;
        }
        elseif($planData){
            // save into DB
            $db=db_connect();
            $stmt=$db->prepare("INSERT INTO mealplans (user_id, data) VALUES (?,?)");
            $json=json_encode($planData);
            $stmt->bind_param("is",$uid,$json);
            $stmt->execute();
        }
    }
    curl_close($ch);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MealPlanChef - Zesty</title>
    <style>
        /* --- Google Fonts & CSS Reset --- */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        /* --- Video Background --- */
        .video-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            object-fit: cover;
            z-index: -1;
            filter: brightness(0.6);
        }

        /* --- Main Layout Grid --- */
        body {
            font-family: 'Poppins', sans-serif;
            color: #f0f0f0;
            display: grid;
            grid-template-columns: 240px 1fr;
            grid-template-rows: 60px 1fr auto;
            grid-template-areas:
                "topnav topnav"
                "sidebar content"
                "footer footer";
            height: 100vh;
            overflow: hidden;
        }

        .topnav { grid-area: topnav; }
        .sidebar { grid-area: sidebar; }
        .content { grid-area: content; }
        .footer { grid-area: footer; }

        /* --- Navigation Bar --- */
        .topnav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 2rem;
            background: rgba(25, 25, 25, 0.3);
            backdrop-filter: blur(15px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .logo { display: flex; align-items: center; font-size: 1.5rem; font-weight: 700; }
        .logo img { height: 40px; margin-right: 12px; }
        .logo .logo-text { color: #28a745; }
        .nav-right a {
            color: #f0f0f0; text-decoration: none; font-weight: 500;
            padding: 8px 15px; border-radius: 5px; transition: background-color 0.3s ease;
        }
        .nav-right a:hover { background-color: rgba(255, 255, 255, 0.1); }

        /* --- Sidebar --- */
        .sidebar {
            padding: 2rem 0;
            background: rgba(25, 25, 25, 0.3);
            backdrop-filter: blur(15px);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
        }
        .sidebar ul { list-style: none; }
        .sidebar ul li a {
            display: block; color: #ccc; text-decoration: none; padding: 1rem 2rem;
            font-weight: 500; transition: all 0.3s ease; border-left: 3px solid transparent;
        }
        .sidebar ul li a:hover, .sidebar ul li a.active {
            background: rgba(40, 167, 69, 0.2); color: #fff; border-left-color: #28a745;
        }

        /* --- Main Content --- */
        .content {
            padding: 2.5rem;
            overflow-y: auto;
        }
        .content h1 {
            font-size: 2rem; font-weight: 600; margin-bottom: 2rem;
            color: #fff; text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }
        .content h2 {
            margin-top: 2rem; margin-bottom: 1rem; border-bottom: 1px solid #28a745;
            padding-bottom: 0.5rem;
        }

        /* --- Form Styles with BLUR effect --- */
        form { max-width: 600px; }
        form label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: #ccc; }
        form input, form select {
            width: 100%; padding: 12px 15px; margin-bottom: 1.5rem;
            background: rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 5px; color: #fff; font-size: 1rem;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        form input::placeholder { color: #999; }
        form input:focus, form select:focus {
            outline: none; border-color: #28a745;
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.4);
        }
        form button.primary {
            width: 100%; padding: 12px; border: none; border-radius: 5px;
            background-color: #28a745; color: white; font-size: 1.1rem;
            font-weight: 600; cursor: pointer; transition: background-color 0.3s ease, transform 0.2s ease;
        }
        form button.primary:hover { background-color: #218838; transform: translateY(-2px); }
        
        /* --- Meal Plan Card Styles --- */
        .card {
            background: rgba(40, 40, 40, 0.4);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 1.5rem; margin-bottom: 1rem;
        }
        .card h3 { margin-top: 0; color: #fff; }
        .card ul { padding-left: 20px; list-style-type: '🥗'; }
        .card li { margin-bottom: 0.5rem; padding-left: 10px; color: #ddd; }
        .card li a { color: #28a745; text-decoration: none; }
        .card li a:hover { text-decoration: underline; }

        /* --- Error Message --- */
        .error {
            padding: 1rem; background-color: #721c24; color: #f8d7da;
            border: 1px solid #f5c6cb; border-radius: 8px; margin: 1rem 0;
        }

        /* --- Footer --- */
        .footer {
            padding: 1rem; text-align: center; font-size: 0.9rem; color: #aaa;
            background: rgba(25, 25, 25, 0.3); backdrop-filter: blur(15px);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* --- Responsive Design --- */
        @media (max-width: 768px) {
            body {
                grid-template-columns: 1fr;
                grid-template-rows: auto auto 1fr auto;
                grid-template-areas: "topnav" "sidebar" "content" "footer";
                overflow-y: auto;
            }
            .sidebar {
                padding: 0; border-right: none;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            }
            .sidebar ul { display: flex; justify-content: center; width: 100%; }
            .sidebar ul li a { padding: 0.75rem 1rem; border-left: none; border-bottom: 3px solid transparent; }
            .sidebar ul li a:hover, .sidebar ul li a.active { border-left: none; border-bottom-color: #28a745; }
            .content { padding: 1.5rem; }
            .content h1 { font-size: 1.5rem; }
        }
    </style>
</head>
<body>
    <video autoplay muted loop class="video-bg">
        <source src="assets/bg.mp4" type="video/mp4">
    </video>

    <nav class="topnav">
        <div class="logo">
            <img src="assets/logo.png" alt="Zesty Logo">
            
        </div>
        <div class="nav-right">
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <aside class="sidebar">
        <ul>
            <li><a href="pantrychef.php">PantryChef</a></li>
            <li><a href="mealplanchef.php" class="active">MealPlanChef</a></li>
            <li><a href="cookbook.php">Cookbook</a></li>
            <li><a href="calories.php">Calories Plan</a></li>
        </ul>
    </aside>

    <main class="content">
        <h1>MealPlanChef — Generate Your Meal Plan</h1>
        <form method="post">
            <label for="gender">Gender</label>
            <select name="gender" id="gender">
                <option>Male</option>
                <option>Female</option>
                <option>Other</option>
            </select>
            
            <label for="age">Age</label>
            <input type="number" name="age" id="age" required placeholder="e.g., 25">
            
            <label for="diet">Dietary preference (optional)</label>
            <input name="diet" id="diet" placeholder="e.g., vegetarian, vegan, gluten free">
            
            <button class="primary" type="submit">Generate Plan</button>
        </form>

        <?php if($err): ?><div class="error"><strong>Error:</strong> <?=$err?></div><?php endif; ?>

        <?php if($planData && isset($planData['week'])): ?>
            <h2>Generated Meal Plan</h2>
            <?php foreach($planData['week'] as $day => $data): ?>
                <div class="card">
                    <h3><?= htmlspecialchars(ucfirst($day)) ?> — Nutrients: <?= (int)($data['nutrients']['calories'] ?? 0) ?> kcal, <?= (int)($data['nutrients']['protein'] ?? 0) ?>g Protein</h3>
                    <ul>
                    <?php foreach($data['meals'] as $meal): ?>
                        <li>
                            <strong><?= htmlspecialchars($meal['title']) ?></strong> 
                            (Ready in <?= $meal['readyInMinutes'] ?> min) - 
                            <a href="<?= $meal['sourceUrl'] ?>" target="_blank">View Recipe</a>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </main>
    
    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Zesty. All Rights Reserved.</p>
    </footer>

</body>
</html>