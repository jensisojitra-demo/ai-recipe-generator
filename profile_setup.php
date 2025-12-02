<?php
// Make sure your config file starts the session
require 'config.php';

// Redirect user to login page if they aren't logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$db = db_connect();
$uid = $_SESSION['user_id'];
$step = intval($_GET['step'] ?? 1);

// --- Fetch user's name for the welcome message ---
$user_name = 'User'; // Default name
$name_stmt = $db->prepare("SELECT name FROM users WHERE id = ?");
$name_stmt->bind_param('i', $uid);
if ($name_stmt->execute()) {
    $result = $name_stmt->get_result();
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $user_name = $user['name'];
    }
}
$name_stmt->close();


// --- Handle Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ensure a profile row exists for the user.
    $stmt = $db->prepare("INSERT IGNORE INTO profiles (user_id) VALUES (?)");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $stmt->close();

    // --- CHANGE 1: ALIGNED ALL SWITCH CASES TO MATCH THE STEP NUMBER ---
    // Now, case 3 saves data from the step 3 form, case 4 from step 4, etc. This is much clearer.
    switch ($step) {
        // Step 1 & 2 are welcome/privacy, no data to save.
        case 3: // Gender (from step=3 form)
            $gender = $_POST['gender'] ?? '';
            // Use "Prefer not to say" as a default for BMR if gender is not Male/Female
            if (!in_array($gender, ['Male', 'Female'])) {
                $gender = 'Prefer not to say';
            }
            $stmt = $db->prepare("UPDATE profiles SET gender = ? WHERE user_id = ?");
            $stmt->bind_param('si', $gender, $uid);
            $stmt->execute();
            $stmt->close();
            break;
        case 4: // Age, Height, Weight (from step=4 form)
            $age = intval($_POST['age'] ?? 0);
            $height = intval($_POST['height_cm'] ?? 0);
            $weight = floatval($_POST['weight_kg'] ?? 0);
            $stmt = $db->prepare("UPDATE profiles SET age = ?, height_cm = ?, weight_kg = ? WHERE user_id = ?");
            $stmt->bind_param('iddi', $age, $height, $weight, $uid);
            $stmt->execute();
            $stmt->close();
            break;
        case 5: // Main Goal (from step=5 form)
            $goal = $_POST['goal'] ?? '';
            $stmt = $db->prepare("UPDATE profiles SET goal = ? WHERE user_id = ?");
            $stmt->bind_param('si', $goal, $uid);
            $stmt->execute();
            $stmt->close();
            break;
        case 6: // Target Weight (from step=6 form)
            $target_weight = floatval($_POST['target_weight_kg'] ?? 1.0);
            $stmt = $db->prepare("UPDATE profiles SET target_weight_kg = ? WHERE user_id = ?");
            $stmt->bind_param('di', $target_weight, $uid);
            $stmt->execute();
            $stmt->close();
            break;
        case 7: // Activity Level (from step=7 form)
            $activity = $_POST['activity_level'] ?? '';
            $stmt = $db->prepare("UPDATE profiles SET activity_level = ? WHERE user_id = ?");
            $stmt->bind_param('si', $activity, $uid);
            $stmt->execute();
            $stmt->close();
            break;
        case 8: // Kitchen Tools (from step=8 form)
            $tools = $_POST['tools'] ?? [];
            $tools_json = json_encode($tools);
            $stmt = $db->prepare("UPDATE profiles SET kitchen_tools = ? WHERE user_id = ?");
            $stmt->bind_param('si', $tools_json, $uid);
            $stmt->execute();
            $stmt->close();
            break;
        case 9: // Cooking Time (from step=9 form)
            $time = intval($_POST['cooking_time_minutes'] ?? 30);
            $stmt = $db->prepare("UPDATE profiles SET cooking_time_minutes = ? WHERE user_id = ?");
            $stmt->bind_param('ii', $time, $uid);
            $stmt->execute();
            $stmt->close();
            break;
        case 10: // Skill Level & Calculation Trigger (from step=10 form)
            $skill = $_POST['skill_level'] ?? '';
            $stmt = $db->prepare("UPDATE profiles SET skill_level = ? WHERE user_id = ?");
            $stmt->bind_param('si', $skill, $uid);
            $stmt->execute();
            $stmt->close();
            
            // --- CALCULATION LOGIC MOVED HERE ---
            $calc_stmt = $db->prepare("SELECT gender, age, height_cm, weight_kg, goal, activity_level FROM profiles WHERE user_id = ?");
            $calc_stmt->bind_param('i', $uid);
            $calc_stmt->execute();
            $user_data = $calc_stmt->get_result()->fetch_assoc();
            $calc_stmt->close();

            if (!empty($user_data['weight_kg']) && !empty($user_data['height_cm']) && !empty($user_data['age'])) {
                // Use a default gender assumption for calculation if user selected "Prefer not to say"
                $gender_for_calc = $user_data['gender'] === 'Male' ? 'Male' : 'Female';
                $bmr = (10 * $user_data['weight_kg']) + (6.25 * $user_data['height_cm']) - (5 * $user_data['age']) + ($gender_for_calc === 'Male' ? 5 : -161);
                
                $activity_multipliers = [
                    'Sedentary' => 1.2, 'Light Active' => 1.375, 'Moderately Active' => 1.55,
                    'Very Active' => 1.725, 'Extremely Active' => 1.9
                ];
                $multiplier = $activity_multipliers[$user_data['activity_level']] ?? 1.375;
                $tdee = $bmr * $multiplier;

                $calories = round($tdee);
                if ($user_data['goal'] === 'Lose Weight') $calories -= 500;
                if ($user_data['goal'] === 'Gain Muscle') $calories += 400;

                $protein = round(($calories * 0.30) / 4);
                $carbs = round(($calories * 0.40) / 4);
                $fats = round(($calories * 0.30) / 9);

                $final_stmt = $db->prepare("UPDATE profiles SET calories=?, protein=?, carbs=?, fats=? WHERE user_id=?");
                $final_stmt->bind_param('iiiii', $calories, $protein, $carbs, $fats, $uid);
                $final_stmt->execute();
                $final_stmt->close();
            }
            break;
    }
    
    // --- CHANGE 2: DYNAMIC STEP NAVIGATION TO HANDLE SKIPPING ---
    $next_step = $step + 1; // Default next step

    // Special logic: If on the goal selection step (5) and the goal is to maintain, skip the target weight step (6).
    if ($step == 5 && ($_POST['goal'] ?? '') === 'Maintain Health') {
        $next_step = 7; // Go directly to step 7
    }

    header('Location: profile_setup.php?step=' . $next_step);
    exit;
}

// --- Fetch Existing Profile Data to Pre-fill Form ---
$profile = [];
$stmt = $db->prepare("SELECT * FROM profiles WHERE user_id = ?");
$stmt->bind_param('i', $uid);
if ($stmt->execute()) {
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $profile = $result->fetch_assoc();
    }
}
$stmt->close();
$kitchen_tools = isset($profile['kitchen_tools']) ? json_decode($profile['kitchen_tools'], true) : [];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profile Setup</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* CSS is unchanged, so it's omitted for brevity */
        :root {
            --background: #121212; --surface: #1e1e1e; --primary: #00ff99; --primary-dark: #00cc7a;
            --text-primary: #ffffff; --text-secondary: #b3b3b3; --border-color: #333;
        }
        body { background-color: var(--background); color: var(--text-primary); font-family: 'Inter', sans-serif; margin: 0; display: flex; justify-content: center; align-items: center; min-height: 100vh; overflow: hidden; }
        .video-bg { position: fixed; top: 50%; left: 50%; min-width: 100%; min-height: 100%; width: auto; height: auto; z-index: -1; transform: translateX(-50%) translateY(-50%); object-fit: cover; filter: brightness(0.4); }
        .setup-container { width: 100%; max-width: 600px; padding: 2rem; box-sizing: border-box; text-align: center; }
        .logo { display: block; margin: 0 auto 2rem; }
        h1 { font-size: 2rem; font-weight: 600; margin-bottom: 0.5rem; }
        h2 { font-size: 1.2rem; font-weight: 400; color: var(--text-secondary); margin-bottom: 3rem; }
        .form-group { margin-bottom: 1.5rem; text-align: left;}
        .card { background: rgba(18, 18, 18, 0.7); backdrop-filter: blur(15px); border-radius: 16px; padding: 2rem 3rem; border: 1px solid var(--border-color); }
        .nav-buttons { display: flex; justify-content: space-between; margin-top: 4rem; }
        .btn { padding: 0.8rem 2rem; border: none; border-radius: 8px; font-size: 1rem; font-weight: bold; text-decoration: none; cursor: pointer; transition: all 0.2s ease; }
        .btn-next { background-color: var(--primary); color: var(--background); }
        .btn-next:hover { background-color: var(--primary-dark); }
        .btn-back { background-color: transparent; border: 2px solid var(--border-color); color: var(--text-primary); }
        .btn-back:hover { border-color: var(--text-secondary); }
        .radio-group input[type="radio"] { opacity: 0; position: fixed; width: 0; }
        .radio-group label { display: block; background-color: var(--surface); border: 2px solid var(--border-color); border-radius: 8px; padding: 1rem 1.5rem; margin-bottom: 1rem; cursor: pointer; transition: all 0.2s ease-in-out; font-weight: 500; }
        .radio-group label:hover { border-color: var(--primary); }
        .radio-group input[type="radio"]:checked+label { border-color: var(--primary); background-color: #2a3a33; }
        .radio-group label span { display: block; font-size: 0.9rem; color: var(--text-secondary); margin-top: 4px; }
        .slider-container { text-align: center; }
        .slider-value { font-size: 3rem; font-weight: bold; margin-bottom: 2rem; }
        .slider-value span { font-size: 1.5rem; font-weight: normal; color: var(--text-secondary); }
        .slider-wrapper { display: flex; align-items: center; gap: 1rem; font-size: 2rem; }
        input[type="range"] { -webkit-appearance: none; appearance: none; width: 100%; height: 8px; background: var(--surface); border-radius: 5px; outline: none; }
        input[type="range"]::-webkit-slider-thumb { -webkit-appearance: none; appearance: none; width: 24px; height: 24px; background: var(--primary); border-radius: 50%; cursor: pointer; }
        input[type="range"]::-moz-range-thumb { width: 24px; height: 24px; background: var(--primary); border-radius: 50%; cursor: pointer; }
        .toggle-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .toggle-switch { display: flex; align-items: center; justify-content: space-between; background-color: var(--surface); padding: 1rem; border-radius: 8px; border: 2px solid var(--border-color); }
        .toggle-switch input { height: 0; width: 0; visibility: hidden; }
        .toggle-switch label { cursor: pointer; text-indent: -9999px; width: 50px; height: 28px; background: #333; display: block; border-radius: 100px; position: relative; }
        .toggle-switch label:after { content: ''; position: absolute; top: 3px; left: 3px; width: 22px; height: 22px; background: #fff; border-radius: 90px; transition: 0.2s; }
        .toggle-switch input:checked + label { background: var(--primary); }
        .toggle-switch input:checked + label:after { left: calc(100% - 3px); transform: translateX(-100%); }
        select { -webkit-appearance: none; appearance: none; width: 100%; background-color: var(--surface); border: 2px solid var(--border-color); border-radius: 8px; padding: 1rem; color: var(--text-primary); font-size: 1rem; cursor: pointer; background-image: url('data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%2300FF99%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13-5.4H18.4c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8%200-5-1.9-9.2-5.5-12.8z%22%2F%3E%3C%2Fsvg%3E'); background-repeat: no-repeat; background-position: right 1rem center; background-size: .8em; }
        .calorie-card { background: var(--surface); border-radius: 16px; padding: 2rem; }
        .calorie-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; }
        .macro-item { text-align: center; }
        .macro-value { font-size: 1.8rem; font-weight: bold; margin-bottom: 0.5rem; }
        .macro-label { color: var(--text-secondary); }
        .text-input-group { display: flex; flex-direction: column; gap: 1.5rem; }
        .text-input-group .input-wrapper { display: flex; flex-direction: column; text-align: left;}
        .text-input-group label { margin-bottom: 0.5rem; color: var(--text-secondary); }
        .text-input-group input { background: var(--surface); border: 2px solid var(--border-color); color: var(--text-primary); border-radius: 8px; padding: 1rem; font-size: 1rem; }
        .text-input-group input:focus { border-color: var(--primary); outline: none; }
    </style>
</head>
<body>

    <video autoplay muted loop class="video-bg">
      <source src="assets/bg.mp4" type="video/mp4">
    </video>

    <div class="setup-container">
        <img src="assets/logo.png" alt="Zesty Logo" width="100" class="logo">

        <form method="post" action="profile_setup.php?step=<?= $step ?>">
        
        <?php if ($step == 1): // Welcome Step ?>
            <h1>Welcome, <?= htmlspecialchars(explode(' ', $user_name)[0]) ?>!</h1>
            <h2>Let's set up your profile to personalize your culinary journey.</h2>
            <div class="nav-buttons" style="justify-content: center; margin-top: 8rem;">
                <button type="submit" class="btn btn-next">Let's Get Started &rarr;</button>
            </div>

        <?php elseif ($step == 2): // Privacy ?>
            <h1>First, a quick note on privacy.</h1>
            <div class="card" style="margin-top: 3rem;">
                <h3 style="margin: 0; font-size: 1.2rem;">Your privacy and security matter to us.</h3>
                <p style="color: var(--text-secondary);">We promise to always keep your personal information private and secure.</p>
            </div>
            <div class="nav-buttons">
                <a href="?step=<?= $step - 1 ?>" class="btn btn-back">&larr; Back</a>
                <button type="submit" class="btn btn-next">Next &rarr;</button>
            </div>

        <?php elseif ($step == 3): // Gender ?>
            <h1>What is your gender?</h1>
            <h2>This helps us calculate your metabolism more accurately.</h2>
            <div class="form-group radio-group">
                <input type="radio" id="male" name="gender" value="Male" <?= ($profile['gender'] ?? '') === 'Male' ? 'checked' : '' ?> required>
                <label for="male">Male</label>
                <input type="radio" id="female" name="gender" value="Female" <?= ($profile['gender'] ?? '') === 'Female' ? 'checked' : '' ?>>
                <label for="female">Female</label>
                <input type="radio" id="pnts" name="gender" value="Prefer not to say" <?= ($profile['gender'] ?? '') === 'Prefer not to say' ? 'checked' : '' ?>>
                <label for="pnts">Prefer not to say</label>
            </div>
            <div class="nav-buttons">
                <a href="?step=<?= $step - 1 ?>" class="btn btn-back">&larr; Back</a>
                <button type="submit" class="btn btn-next">Next &rarr;</button>
            </div>

        <?php elseif ($step == 4): // Age, Height, Weight ?>
            <h1>Tell us about yourself.</h1>
            <h2>This basic information is essential for your personalized plan.</h2>
            <div class="text-input-group">
                <div class="input-wrapper">
                    <label for="age">Age</label>
                    <input type="number" id="age" name="age" placeholder="e.g., 25" required value="<?= htmlspecialchars($profile['age'] ?? '') ?>">
                </div>
                <div class="input-wrapper">
                    <label for="height">Height (cm)</label>
                    <input type="number" id="height" name="height_cm" placeholder="e.g., 175" required value="<?= htmlspecialchars($profile['height_cm'] ?? '') ?>">
                </div>
                <div class="input-wrapper">
                    <label for="weight">Current Weight (kg)</label>
                    <input type="number" step="0.1" id="weight" name="weight_kg" placeholder="e.g., 70.5" required value="<?= htmlspecialchars($profile['weight_kg'] ?? '') ?>">
                </div>
            </div>
            <div class="nav-buttons">
                <a href="?step=<?= $step - 1 ?>" class="btn btn-back">&larr; Back</a>
                <button type="submit" class="btn btn-next">Next &rarr;</button>
            </div>
        
        <?php elseif ($step == 5): // Goal ?>
            <h1>What's your main goal?</h1>
            <h2>This helps us personalize your experience.</h2>
            <div class="form-group radio-group">
                <input type="radio" id="lose_weight" name="goal" value="Lose Weight" <?= ($profile['goal'] ?? '') === 'Lose Weight' ? 'checked' : '' ?> required>
                <label for="lose_weight">Lose Weight</label>
                <input type="radio" id="gain_muscle" name="goal" value="Gain Muscle" <?= ($profile['goal'] ?? '') === 'Gain Muscle' ? 'checked' : '' ?>>
                <label for="gain_muscle">Gain Muscle</label>
                <input type="radio" id="maintain" name="goal" value="Maintain Health" <?= ($profile['goal'] ?? '') === 'Maintain Health' ? 'checked' : '' ?>>
                <label for="maintain">Maintain Health</label>
            </div>
            <div class="nav-buttons">
                <a href="?step=<?= $step - 1 ?>" class="btn btn-back">&larr; Back</a>
                <button type="submit" class="btn btn-next">Next &rarr;</button>
            </div>

        <?php elseif ($step == 6 && (($profile['goal'] ?? '') === 'Gain Muscle' || ($profile['goal'] ?? '') === 'Lose Weight')): // Target Weight (Conditional) ?>
            <h1><?php echo $profile['goal'] === 'Gain Muscle' ? 'How much muscle do you want to gain?' : 'How much weight do you want to lose?'; ?></h1>
            <h2>Set a realistic target.</h2>
            <div class="form-group slider-container">
                <div class="slider-value" id="sliderValueDisplay"><?= htmlspecialchars(number_format($profile['target_weight_kg'] ?? 1.0, 1)) ?> <span>Kg</span></div>
                <div class="slider-wrapper">
                    <span>🍔</span>
                    <input type="range" id="weightSlider" name="target_weight_kg" min="0.5" max="15" step="0.5" value="<?= htmlspecialchars($profile['target_weight_kg'] ?? 1.0) ?>">
                    <span>🍎</span>
                </div>
            </div>
            <div class="nav-buttons">
                <a href="?step=<?= $step - 1 ?>" class="btn btn-back">&larr; Back</a>
                <button type="submit" class="btn btn-next">Next &rarr;</button>
            </div>

        <?php elseif ($step == 7): // Activity Level ?>
            <h1>What is your Daily Activity Level?</h1>
            <div class="form-group radio-group">
                <input type="radio" id="sedentary" name="activity_level" value="Sedentary" <?= ($profile['activity_level'] ?? '') === 'Sedentary' ? 'checked' : '' ?> required>
                <label for="sedentary">Sedentary <span>Little or no exercise and desk job</span></label>
                <input type="radio" id="light" name="activity_level" value="Light Active" <?= ($profile['activity_level'] ?? '') === 'Light Active' ? 'checked' : '' ?>>
                <label for="light">Light Active <span>Light daily activity & some exercise 1-3 days a week</span></label>
                <input type="radio" id="moderate" name="activity_level" value="Moderately Active" <?= ($profile['activity_level'] ?? '') === 'Moderately Active' ? 'checked' : '' ?>>
                <label for="moderate">Moderately Active <span>Moderate daily life & exercise 3-5 days a week</span></label>
                <input type="radio" id="very" name="activity_level" value="Very Active" <?= ($profile['activity_level'] ?? '') === 'Very Active' ? 'checked' : '' ?>>
                <label for="very">Very Active <span>Physically demanding lifestyle & hard exercise or sports 6-7 days a week</span></label>
                <input type="radio" id="extra" name="activity_level" value="Extremely Active" <?= ($profile['activity_level'] ?? '') === 'Extremely Active' ? 'checked' : '' ?>>
                <label for="extra">Extremely Active <span>Hard daily exercise or sports and physical job</span></label>
            </div>
            <div class="nav-buttons">
                <?php // --- CHANGE 3: DYNAMIC BACK BUTTON TO HANDLE SKIPPING ---
                $prev_step = (($profile['goal'] ?? '') === 'Maintain Health') ? 5 : 6;
                ?>
                <a href="?step=<?= $prev_step ?>" class="btn btn-back">&larr; Back</a>
                <button type="submit" class="btn btn-next">Next &rarr;</button>
            </div>

        <?php elseif ($step == 8): // Kitchen Tools ?>
            <h1>What kitchen tools do you have?</h1>
            <h2>Select all that apply.</h2>
            <div class="toggle-grid">
                <?php $tools_list = ['Stove Top', 'Blender', 'Oven', 'Food Processor', 'Microwave', 'BBQ', 'Air Fryer', 'Slow Cooker', 'Sous Vide Machine', 'Pressure Cooker']; ?>
                <?php foreach($tools_list as $tool): ?>
                    <?php $tool_id = str_replace(' ', '_', strtolower($tool)); ?>
                    <div class="toggle-switch">
                        <span><?= htmlspecialchars($tool) ?></span>
                        <input type="checkbox" id="<?= $tool_id ?>" name="tools[]" value="<?= htmlspecialchars($tool) ?>" <?= in_array($tool, $kitchen_tools) ? 'checked' : '' ?>>
                        <label for="<?= $tool_id ?>">Toggle</label>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="nav-buttons">
                <a href="?step=<?= $step - 1 ?>" class="btn btn-back">&larr; Back</a>
                <button type="submit" class="btn btn-next">Next &rarr;</button>
            </div>
        
        <?php elseif ($step == 9): // Cooking Time ?>
            <h1>How much time do you have?</h1>
            <h2>Average time you can spend cooking a meal.</h2>
            <div class="form-group slider-container">
                <div class="slider-value" id="sliderValueDisplay"><?= htmlspecialchars($profile['cooking_time_minutes'] ?? 30) ?> <span>minutes</span></div>
                <div class="slider-wrapper">
                    <span>⏱️</span>
                    <input type="range" id="timeSlider" name="cooking_time_minutes" min="5" max="120" step="5" value="<?= htmlspecialchars($profile['cooking_time_minutes'] ?? 30) ?>">
                </div>
            </div>
            <div class="nav-buttons">
                <a href="?step=<?= $step - 1 ?>" class="btn btn-back">&larr; Back</a>
                <button type="submit" class="btn btn-next">Next &rarr;</button>
            </div>

        <?php elseif ($step == 10): // Skill Level ?>
            <h1>Are you a good chef?</h1>
            <h2>Be honest! This helps us find the right recipes for you.</h2>
            <div class="form-group">
                <select name="skill_level" required>
                    <option value="Novice" <?= ($profile['skill_level'] ?? '') === 'Novice' ? 'selected' : '' ?>>Novice</option>
                    <option value="Intermediate" <?= ($profile['skill_level'] ?? '') === 'Intermediate' ? 'selected' : '' ?>>Intermediate</option>
                    <option value="Advanced" <?= ($profile['skill_level'] ?? '') === 'Advanced' ? 'selected' : '' ?>>Advanced</option>
                </select>
            </div>
            <div class="nav-buttons">
                <a href="?step=<?= $step - 1 ?>" class="btn btn-back">&larr; Back</a>
                <button type="submit" class="btn btn-next">Finish & Calculate &rarr;</button>
            </div>
            
        <?php elseif ($step == 11): // Results ?>
            <h1>Your Calories Plan is Ready!</h1>
            <h2>Based on your goals, we've created a personalized calories plan for you.</h2>
            <div class="calorie-card">
                <div class="calorie-grid">
                    <div class="macro-item">
                        <div class="macro-value" style="color: #ff9800;"><?= htmlspecialchars($profile['calories'] ?? 'N/A') ?></div>
                        <div class="macro-label">🔥 Calories</div>
                    </div>
                    <div class="macro-item">
                        <div class="macro-value" style="color: #ffc107;"><?= htmlspecialchars($profile['carbs'] ?? 'N/A') ?>g</div>
                        <div class="macro-label">🍚 Carbs</div>
                    </div>
                    <div class="macro-item">
                        <div class="macro-value" style="color: #f44336;"><?= htmlspecialchars($profile['protein'] ?? 'N/A') ?>g</div>
                        <div class="macro-label">🥩 Protein</div>
                    </div>
                    <div class="macro-item">
                        <div class="macro-value" style="color: #2196f3;"><?= htmlspecialchars($profile['fats'] ?? 'N/A') ?>g</div>
                        <div class="macro-label">🥑 Fats</div>
                    </div>
                </div>
            </div>
            <div class="nav-buttons" style="justify-content: center;">
                <button type="submit" class="btn btn-next">Continue &rarr;</button>
            </div>

        <?php else: // Final Thank You Step (for step >= 12) ?>
            <h1>Thank you for trusting us!</h1>
            <h2>Your profile is complete and your plan is saved.</h2>
            <div class="nav-buttons" style="justify-content: center; margin-top: 8rem;">
                <a href="pantrychef.php" class="btn btn-next">Go to Dashboard</a>
            </div>
        <?php endif; ?>
        </form>
    </div>

<script>
    // JS for interactive sliders (unchanged)
    const weightSlider = document.getElementById('weightSlider');
    const timeSlider = document.getElementById('timeSlider');
    const sliderValueDisplay = document.getElementById('sliderValueDisplay');

    if (weightSlider && sliderValueDisplay) {
        weightSlider.addEventListener('input', (event) => {
            const value = parseFloat(event.target.value).toFixed(1);
            sliderValueDisplay.innerHTML = `${value} <span>Kg</span>`;
        });
    }

    if (timeSlider && sliderValueDisplay) {
        timeSlider.addEventListener('input', (event) => {
            sliderValueDisplay.innerHTML = `${event.target.value} <span>minutes</span>`;
        });
    }
</script>

</body>
</html>