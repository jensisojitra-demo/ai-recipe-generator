CREATE DATABASE IF NOT EXISTS zesty_db;
USE zesty_db;

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS mealplans (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  data JSON,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);


CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `profiles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `gender` varchar(50) DEFAULT NULL,
  `age` int(3) DEFAULT NULL,
  `height_cm` int(3) DEFAULT NULL,
  `weight_kg` decimal(5,1) DEFAULT NULL,
  `goal` varchar(100) DEFAULT NULL,
  `target_weight_kg` decimal(5,1) DEFAULT 1.0,
  `activity_level` varchar(100) DEFAULT NULL,
  `kitchen_tools` text DEFAULT NULL COMMENT 'Stores a JSON array of selected tools',
  `cooking_time_minutes` int(4) DEFAULT NULL,
  `skill_level` varchar(50) DEFAULT NULL,
  `calories` int(5) DEFAULT NULL COMMENT 'Calculated daily calorie goal',
  `protein` int(4) DEFAULT NULL COMMENT 'Calculated daily protein goal (grams)',
  `carbs` int(4) DEFAULT NULL COMMENT 'Calculated daily carbs goal (grams)',
  `fats` int(4) DEFAULT NULL COMMENT 'Calculated daily fats goal (grams)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

