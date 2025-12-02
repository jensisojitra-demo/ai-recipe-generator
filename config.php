<?php include 'header.php'; ?>

<?php

define('DB_HOST','localhost');
define('DB_USER','root');
define('DB_PASS','');
define('DB_NAME','zesty_db');
define('SPOONACULAR_KEY','7f79873dab0443e693b5c3c64e657ff9'); 
function db_connect(){
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if($mysqli->connect_errno){
        die('DB Connect Error: '.$mysqli->connect_error);
    }
    $mysqli->set_charset('utf8mb4');
    return $mysqli;
}
session_start();
