<?php
require 'config.php';
// Redirect to login if the user is not authenticated
if(!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PantryChef - Zesty</title>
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
            grid-template-columns: 240px 1fr; /* Sidebar width and flexible content area */
            grid-template-rows: 60px 1fr auto;    /* Topnav, main area, and footer */
            grid-template-areas:
                "topnav topnav"
                "sidebar content"
                "footer footer";
            height: 100vh;
            overflow: hidden; /* Prevents scrollbars from body */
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

        .logo {
            display: flex;
            align-items: center;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .logo img {
            height: 50px;
            margin-right: 12px;
        }

        

        .nav-right a {
            color: #f0f0f0;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 15px;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }

        .nav-right a:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        /* --- Sidebar --- */
        .sidebar {
            padding: 2rem 0;
            background: rgba(25, 25, 25, 0.3);
            backdrop-filter: blur(15px);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar ul {
            list-style: none;
        }

        .sidebar ul li a {
            display: block;
            color: #ccc;
            text-decoration: none;
            padding: 1rem 2rem;
            font-weight: 500;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .sidebar ul li a:hover, .sidebar ul li a.active {
            background: rgba(40, 167, 69, 0.2);
            color: #fff;
            border-left-color: #28a745;
        }

        /* --- Main Content --- */
        .content {
            padding: 2.5rem;
            overflow-y: auto; /* Allow scrolling only in the main content */
        }

        .content h1 {
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 2rem;
            color: #fff;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }

        /* --- Form Styles --- */
        #pantry-form {
            max-width: 600px;
        }

        form label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #ccc;
        }

        /* --- UPDATED TEXT BOX STYLE WITH BLUR --- */
        form input {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 1.5rem;
            background: rgba(0, 0, 0, 0.2); /* Semi-transparent background */
            backdrop-filter: blur(5px); /* The requested blur effect */
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 5px;
            color: #fff;
            font-size: 1rem;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        form input::placeholder {
            color: #999;
        }

        form input:focus {
            outline: none;
            border-color: #28a745;
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.4);
        }

        form button.primary {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 5px;
            background-color: #28a745;
            color: white;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        form button.primary:hover {
            background-color: #218838;
            transform: translateY(-2px);
        }
        
        /* --- NEW FOOTER STYLE --- */
        .footer {
            padding: 1rem;
            text-align: center;
            font-size: 0.9rem;
            color: #aaa;
            background: rgba(25, 25, 25, 0.3);
            backdrop-filter: blur(15px);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* --- Responsive Design --- */
        @media (max-width: 768px) {
            body {
                grid-template-columns: 1fr; /* Single column */
                grid-template-rows: auto auto 1fr auto; /* Topnav, Sidebar, Content, Footer */
                grid-template-areas:
                    "topnav"
                    "sidebar"
                    "content"
                    "footer";
                overflow-y: auto; /* Allow body to scroll on mobile */
            }

            .sidebar {
                padding: 0;
                border-right: none;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            }
            .sidebar ul {
                display: flex;
                justify-content: center;
                width: 100%;
            }
            .sidebar ul li a {
                padding: 0.75rem 1rem;
                border-left: none;
                border-bottom: 3px solid transparent;
            }
             .sidebar ul li a:hover, .sidebar ul li a.active {
                border-left: none;
                border-bottom-color: #28a745;
            }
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
            <li><a href="pantrychef.php" class="active">PantryChef</a></li>
            <li><a href="mealplanchef.php">MealPlanChef</a></li>
            <li><a href="cookbook.php">Cookbook</a></li>
            <li><a href="calories.php">Calories Plan</a></li>
        </ul>
    </aside>

    <main class="content">
        <h1>PantryChef — What ingredients do you have?</h1>
        <form id="pantry-form" method="post" action="generate_recipe.php">
            <label for="ingredients">Ingredients (comma separated)</label>
            <input id="ingredients" name="ingredients" placeholder="e.g., tomato, pasta, garlic" required>
            
            <label for="mealType">Meal type (optional)</label>
            <input id="mealType" name="mealType" placeholder="e.g., breakfast, main course, dessert">
            
            <label for="maxReadyTime">Max ready time in minutes (optional)</label>
            <input id="maxReadyTime" name="maxReadyTime" type="number" placeholder="e.g., 30">
            
            <button class="primary" type="submit">Generate Recipes</button>
        </form>
    </main>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Zesty. All Rights Reserved.</p>
    </footer>

</body>
</html>