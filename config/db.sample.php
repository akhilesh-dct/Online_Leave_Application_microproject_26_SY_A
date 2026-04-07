<?php
/**
 * Database Configuration & Connection (SAMPLE)
 * Copy this file to db.php and update the credentials.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Change to your MySQL username
define('DB_PASS', '');           // Change to your MySQL password
define('DB_NAME', 'leave_system');

define('DB_CHARSET', 'utf8mb4');

function getDB(): mysqli {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            error_log('Database connection failed: ' . $conn->connect_error);
            die(json_encode(['error' => 'Database connection failed.']));
        }
        $conn->set_charset(DB_CHARSET);
    }
    return $conn;
}

$conn = getDB();
