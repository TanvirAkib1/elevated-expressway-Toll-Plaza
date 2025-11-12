<?php
$host = 'localhost';
$dbname = 'toll_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Function to hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Function to verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Function to start session if not already started
function startSession() {
    if (session_status() == PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }
}

// Function to check if admin is logged in
function isAdminLoggedIn() {
    startSession();
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

// Function to check if operator is logged in
function isOperatorLoggedIn() {
    startSession();
    return isset($_SESSION['operator_id']) && !empty($_SESSION['operator_id']);
}

// Function to logout
function logout() {
    startSession();
    session_destroy();
    header('Location: ../index.html');
    exit();
}
?>