<?php
require 'config.php';
if(!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo 'Unauthorized';
    exit;
}
if($_SERVER['REQUEST_METHOD']!=='POST') {
    header('Location: pantrychef.php');
    exit;
}

// --- INPUT HANDLING ---
$uid = $_SESSION['user_id'];
$ingredientsRaw = trim($_POST['ingredients'] ?? '');
$mealType = trim($_POST['mealType'] ?? '');
$maxTime = intval($_POST['maxReadyTime'] ?? 0);

// --- VALIDATION ---
if(empty($ingredientsRaw)) {
    die("<div class='error'>⚠ Please enter at least one ingredient.</div>");
}
if(SPOONACULAR_KEY === 'YOUR_SPOONACULAR_KEY' || empty(SPOONACULAR_KEY)) {
    die("<div class='error'>⚠ API Key missing. Please update config.php.</div>");
}

// --- API CALL SETUP ---
$ingredients = urlencode($ingredientsRaw);
$key = SPOONACULAR_KEY;
$url = "https://api.spoonacular.com/recipes/complexSearch?includeIngredients=$ingredients&number=9&addRecipeInformation=true&apiKey=$key";
if(!empty($mealType)) $url .= "&type=" . urlencode($mealType);
if($maxTime > 0) $url .= "&maxReadyTime=" . $maxTime;

// --- cURL REQUEST ---
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$resp = curl_exec($ch);
if(curl_errno($ch)) {
    die("<div class='error'>Curl Error: " . curl_error($ch) . "</div>");
}
curl_close($ch);

$data = json_decode($resp, true);

// --- DATABASE INSERTION (if recipes found) ---
if($data && isset($data['results'])){
    $db=db_connect();
    foreach($data['results'] as $rec){
        $title=$rec['title'];
        $sid=$rec['id'];
        $json=json_encode($rec);
        $stmt=$db->prepare("INSERT INTO recipes (user_id,title,spoonacular_id,data) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title), data=VALUES(data)");
        $stmt->bind_param("isis",$uid,$title,$sid,$json);
        $stmt->execute();
    }
}

// --- HTML AND CSS OUTPUT ---
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generated Recipes</title>
    <style>
        /* --- Google Fonts (Optional but Recommended) --- */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        /* --- General & Reset Styles --- */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        html {
            scroll-behavior: smooth;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #111; /* Fallback color */
            background-image: url('assets/background.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed; /* Important for blur effect */
            color: #f1f1f1;
            line-height: 1.6;
        }

     /* --- Blurred Background Effect --- */
body::before {
    content: '';
    position: fixed;
    /* Centering the element */
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    /* Setting width and height to 70% */
    width: 100%;
    height: 70%;
    background: inherit; /* Inherits the body's background */
    filter: blur(15px); /* Increased blur slightly for a better look */
    z-index: -1; /* Puts it behind everything */
    border-radius: 24px; /* Softens the edges of the blur area */
}

        /* --- Navigation Bar --- */
        .topnav {
            background: rgba(0, 0, 0, 0.25);
            backdrop-filter: blur(15px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            display: flex; align-items: center; font-size: 1.5rem; font-weight: 700;
        }
        .logo img { height: 40px; margin-right: 10px; }
        .logo .accent { color: #28a745; ; } /* A lighter, more vibrant blue */
        .nav-right a {
            color: #f0f0f0; text-decoration: none; font-weight: 500; margin-left: 20px;
            padding: 5px 10px; border-radius: 5px; transition: background-color 0.3s ease;
        }
        .nav-right a:hover { background-color: rgba(255, 255, 255, 0.1); }

        /* --- Main Content Area with Video BG --- */
        .content {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0; /* Padding will be on the inner wrapper */
            position: relative; /* Needed for video positioning */
            overflow: hidden; /* Hides parts of video that overflow */
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
        }
        #bg-video {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            min-width: 100%;
            min-height: 100%;
            width: auto;
            height: auto;
            z-index: -1; /* Behind the content wrapper */
            filter: brightness(0.7); /* Slightly darken video */
        }
        .main-content-wrapper {
            position: relative;
            z-index: 1; /* In front of the video */
            background: rgba(0, 0, 0, 0.5); /* Semi-transparent overlay */
            padding: 2rem;
        }
        .content h1 {
            text-align: center;
            margin-bottom: 2rem;
            color: #ffffff;
            font-weight: 600;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }

        /* --- "Glass" Recipe Cards Grid Layout --- */
        .recipe-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }
        .recipe-card {
            background: rgba(40, 40, 40, 0.4); /* Dark translucent background */
            backdrop-filter: blur(10px); /* The "glass" effect */
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .recipe-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.3);
        }
        .recipe-card-content { padding: 1.5rem; display: flex; flex-direction: column; flex-grow: 1; }
        .recipe-card img { width: 100%; height: 200px; object-fit: cover; display: block; }
        .recipe-card h3 { font-size: 1.25rem; font-weight: 600; margin-bottom: 0.75rem; color: #ffffff; }
        .recipe-card p { font-size: 0.9rem; color: #cccccc; margin-bottom: 0.5rem; }
        .recipe-card p b { color: #f1f1f1; }
        .recipe-card .primary {
            display: inline-block; background: #28a745; ; color: #111;
            text-decoration: none; text-align: center; padding: 10px 15px; border-radius: 5px;
            font-weight: 600; margin-top: auto; transition: background-color 0.3s ease;
        }
        .recipe-card .primary:hover { background: #28a745; ; }

        /* --- Error & Message Styles --- */
        .error {
            background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;
            padding: 1rem; border-radius: 8px; text-align: center; font-weight: 500;
            margin: 2rem auto; max-width: 800px;
        }
        
        /* --- Responsive Adjustments --- */
        @media (max-width: 768px) {
            .content, .main-content-wrapper { padding: 1rem; }
            .topnav { flex-direction: column; gap: 1rem; }
        }
    </style>
</head>
<body>

<nav class="topnav">
    <div class="logo">
        <img src="assets/logo.png" alt="Zesty Logo">
        <span class="accent">Zesty</span>
    </div>
    <div class="nav-right">
        <a href="pantrychef.php">Back</a> | <a href="logout.php">Logout</a>
    </div>
</nav>

<main class="content">
    
    <video autoplay muted loop playsinline id="bg-video">
        <source src="assets/bg.mp4" type="video/mp4">
        Your browser does not support the video tag.
    </video>

    <div class="main-content-wrapper">
        <h1>Generated Recipes</h1>

        <?php
        if ($data && isset($data['results']) && count($data['results']) > 0) {
            echo "<div class='recipe-grid'>";
            foreach ($data['results'] as $rec) {
                echo "<div class='recipe-card'>";
                
                if (isset($rec['image'])) {
                    echo "<img src='" . htmlspecialchars($rec['image']) . "' alt='Image of " . htmlspecialchars($rec['title']) . "'/>";
                }

                echo "<div class='recipe-card-content'>";
                echo "<h3>" . htmlspecialchars($rec['title']) . "</h3>";
                
                if (isset($rec['readyInMinutes'])) {
                    echo "<p><b>Ready in:</b> " . $rec['readyInMinutes'] . " minutes</p>";
                }
                if (isset($rec['servings'])) {
                    echo "<p><b>Servings:</b> " . $rec['servings'] . "</p>";
                }
                if (isset($rec['sourceUrl'])) {
                    echo "<a class='primary' href='" . htmlspecialchars($rec['sourceUrl']) . "' target='_blank' rel='noopener noreferrer'>View Full Recipe</a>";
                }
                
                echo "</div>"; // end .recipe-card-content
                echo "</div>"; // end .recipe-card
            }
            echo "</div>"; // end .recipe-grid
        } else {
            echo "<div class='error'>⚠ No recipes found. Try other ingredients.</div>";
        }
        ?>
    </div> </main>
</body>
</html>