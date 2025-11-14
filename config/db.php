<?php
// Database configuration
$host = 'localhost:3307';  
$username = 'root';
$password = '';
$database = 'quizz';

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8
$conn->set_charset("utf8");

// Function to escape string
function escape_string($string) {
    global $conn;
    return mysqli_real_escape_string($conn, $string);
}

// Function to sanitize input
function sanitize_input($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Function to validate email
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Function to hash password
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Function to verify password
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

// Function to generate random token
function generate_token($length = 32) {
    return bin2hex(random_bytes($length / 2));
}
?>