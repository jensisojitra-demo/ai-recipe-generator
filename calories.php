<?php
require 'config.php';
if(!isset($_SESSION['user_id'])) header('Location: index.php');
$uid = $_SESSION['user_id'];

$err = '';
$caloriesPlan = null;

if($_SERVER['REQUEST_METHOD']==='POST'){
    $gender = $_POST['gender'] ?? '';
    $age = intval($_POST['age'] ?? 0);
    $weight = floatval($_POST['weight'] ?? 0); // kg
    $height = floatval($_POST['height'] ?? 0); // cm
    $activity = $_POST['activity'] ?? 'sedentary';
    $goal = $_POST['goal'] ?? 'maintain';

    if($age <=0 || $weight <=0 || $height <=0) {
        $err = "Please enter valid age, weight, and height.";
    } else {
        // Calculate BMR (Mifflin-St Jeor Equation)
        if($gender==='Male') $bmr = 10*$weight + 6.25*$height - 5*$age + 5;
        elseif($gender==='Female') $bmr = 10*$weight + 6.25*$height - 5*$age - 161;
        else $bmr = 10*$weight + 6.25*$height - 5*$age; // Neutral calculation

        // Activity multiplier
        $activityLevels = [
            'sedentary'=>1.2,
            'light'=>1.375,
            'moderate'=>1.55,
            'active'=>1.725,
            'very_active'=>1.9
        ];
        $tdee = $bmr * ($activityLevels[$activity] ?? 1.2);

        // Adjust for goal
        if($goal==='lose') $tdee -= 500;
        elseif($goal==='gain') $tdee += 500;

        // Macronutrients (approximate 30% Protein, 25% Fat, 45% Carbs)
        $protein = round(0.3 * $tdee / 4); // grams
        $fat = round(0.25 * $tdee / 9);     // grams
        $carbs = round(0.45 * $tdee / 4);   // grams

        $caloriesPlan = [
            'Daily Calories' => round($tdee),
            'Protein (grams)' => $protein,
            'Fats (grams)' => $fat,
            'Carbs (grams)' => $carbs
        ];
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calories Plan - Zesty</title>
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
            display: flex; /* Use flexbox for layout */
            gap: 2rem;
        }
        .content h1 {
            font-size: 2rem; font-weight: 600; margin-bottom: 2rem; width:100%;
            color: #fff; text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }
        
        .calculator-container {
            flex: 1; /* Takes up half the space */
            max-width: 500px;
        }
        .results-container {
            flex: 1; /* Takes up the other half */
        }

        /* --- Form Styles with BLUR effect --- */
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
        form button {
            width: 100%; padding: 12px; border: none; border-radius: 5px;
            background-color: #28a745; color: white; font-size: 1.1rem;
            font-weight: 600; cursor: pointer; transition: background-color 0.3s ease, transform 0.2s ease;
        }
        form button:hover { background-color: #218838; transform: translateY(-2px); }
        
        /* --- NEW Calories Plan Card Style --- */
        .plan-card {
            background: rgba(40, 40, 40, 0.4);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 1.5rem 2rem;
            margin-top: 4.5rem; /* Align with top of form inputs */
        }
        .plan-card h3 { 
            margin-top: 0; margin-bottom: 1rem;
            color: #28a745; border-bottom: 1px solid rgba(255,255,255,0.2);
            padding-bottom: 0.75rem;
        }
        .plan-card ul { list-style: none; padding: 0; }
        .plan-card li { 
            display: flex; justify-content: space-between;
            margin-bottom: 0.75rem; font-size: 1.1rem;
        }
        .plan-card li strong { color: #ddd; font-weight: 500;}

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
        @media (max-width: 1024px) {
            .content {
                flex-direction: column; /* Stack form and results vertically */
            }
            .plan-card {
                margin-top: 2rem;
            }
        }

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
            <li><a href="mealplanchef.php">MealPlanChef</a></li>
            <li><a href="cookbook.php">Cookbook</a></li>
            <li><a href="calories.php" class="active">Calories Plan</a></li>
        </ul>
    </aside>

    <main class="content">
        <div class="calculator-container">
            <h1>Calories Plan Calculator</h1>
            <form method="post">
                <label for="gender">Gender</label>
                <select name="gender" id="gender">
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>

                <label for="age">Age (years)</label>
                <input type="number" name="age" id="age" required placeholder="e.g., 25">

                <label for="weight">Weight (kg)</label>
                <input type="number" step="0.1" name="weight" id="weight" required placeholder="e.g., 70">

                <label for="height">Height (cm)</label>
                <input type="number" name="height" id="height" required placeholder="e.g., 180">

                <label for="activity">Activity Level</label>
                <select name="activity" id="activity">
                    <option value="sedentary">Sedentary (little or no exercise)</option>
                    <option value="light">Lightly active (1-3 days/week)</option>
                    <option value="moderate">Moderately active (3-5 days/week)</option>
                    <option value="active">Active (6-7 days/week)</option>
                    <option value="very_active">Very active (hard exercise & physical job)</option>
                </select>

                <label for="goal">Goal</label>
                <select name="goal" id="goal">
                    <option value="maintain">Maintain weight</option>
                    <option value="lose">Lose weight</option>
                    <option value="gain">Gain weight</option>
                </select>

                <button type="submit">Calculate Plan</button>
            </form>
        </div>

        <div class="results-container">
            <?php if($err): ?><div class="error"><?=$err?></div><?php endif; ?>

            <?php if($caloriesPlan): ?>
            <div class="plan-card">
                <h3>Your Daily Plan</h3>
                <ul>
                <?php foreach($caloriesPlan as $key=>$val): ?>
                    <li><strong><?=htmlspecialchars($key)?>:</strong> <span><?=htmlspecialchars($val)?></span></li>
                <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Zesty. All Rights Reserved.</p>
    </footer>

</body>
</html>