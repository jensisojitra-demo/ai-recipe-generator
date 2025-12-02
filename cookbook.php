<?php
require 'config.php';
if(!isset($_SESSION['user_id'])) header('Location: index.php');

$uid = $_SESSION['user_id'];
$db = db_connect();

// SECURE: Using a prepared statement to prevent SQL injection
$stmt = $db->prepare("SELECT * FROM recipes WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $uid);
$stmt->execute();
$recipes = $stmt->get_result();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cookbook - Zesty</title>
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
        
        /* --- NEW Cookbook Recipe Card Styles --- */
        .recipe-card {
            background: rgba(40, 40, 40, 0.4);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            display: grid; /* Use grid for layout */
            grid-template-columns: 200px 1fr; /* Image column and details column */
            grid-template-rows: auto 1fr;
            gap: 1rem 1.5rem;
            grid-template-areas: 
                "image title"
                "image details";
        }
        .recipe-card img {
            grid-area: image;
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
        }
        .recipe-card h3 { 
            grid-area: title;
            margin: 0; 
            font-size: 1.5rem;
            color: #fff;
        }
        .recipe-card .details {
            grid-area: details;
        }
        .recipe-card h4 {
            margin-top: 0;
            margin-bottom: 0.5rem;
            color: #28a745;
        }
        .recipe-card ul {
            padding-left: 20px;
            margin-bottom: 1rem;
            list-style-type: '- ';
        }
        .recipe-card a {
            color: #58a6ff;
            text-decoration: none;
        }
        .recipe-card a:hover {
            text-decoration: underline;
        }

        /* --- Footer --- */
        .footer {
            padding: 1rem; text-align: center; font-size: 0.9rem; color: #aaa;
            background: rgba(25, 25, 25, 0.3); backdrop-filter: blur(15px);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* --- Responsive Design --- */
        @media (max-width: 900px) {
            .recipe-card {
                grid-template-columns: 1fr; /* Stack everything in one column */
                grid-template-areas: 
                    "title"
                    "image"
                    "details";
            }
            .recipe-card img {
                height: 200px; /* Give a fixed height on mobile */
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
            <li><a href="cookbook.php" class="active">Cookbook</a></li>
            <li><a href="calories.php">Calories Plan</a></li>
        </ul>
    </aside>

    <main class="content">
        <h1>Your Cookbook</h1>
        <p style="margin-bottom: 1.5rem; color: #ccc;">All recipes you have generated are saved here.</p>

        <?php if ($recipes->num_rows > 0): ?>
            <?php while($row = $recipes->fetch_assoc()): 
                $data = json_decode($row['data'], true); 
            ?>
                <div class="recipe-card">
                    <?php if(isset($data['image'])): ?>
                        <img src="<?=htmlspecialchars($data['image'])?>" alt="<?=htmlspecialchars($row['title'])?>">
                    <?php endif; ?>

                    <h3><?=htmlspecialchars($row['title'])?></h3>
                    
                    <div class="details">
                        <?php if(!empty($data['extendedIngredients']) && is_array($data['extendedIngredients'])): ?>
                            <h4>Ingredients:</h4>
                            <ul>
                            <?php foreach($data['extendedIngredients'] as $ing): ?>
                                <li><?=htmlspecialchars($ing['original'])?></li>
                            <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <?php if(!empty($data['instructions'])): ?>
                            <h4>Instructions:</h4>
                            <p><?=nl2br(htmlspecialchars($data['instructions']))?></p>
                        <?php endif; ?>

                        <?php if(isset($data['sourceUrl'])): ?>
                            <p><a href="<?=htmlspecialchars($data['sourceUrl'])?>" target="_blank">View original recipe source</a></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>You haven't generated any recipes yet. Go to PantryChef to get started!</p>
        <?php endif; ?>

    </main>
    
    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Zesty. All Rights Reserved.</p>
    </footer>

</body>
</html>