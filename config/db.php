<?php
/**
 * Database Configuration & Connection
 * 
 * This file creates a PDO connection to MySQL.
 * Update the credentials below to match your local environment.
 */

// --- Database Settings ---
$host     = 'localhost';
$dbname   = 'ecommerce_db';
$username = 'root';
$password = '';          // Default WAMP has no password for root

// --- Data Source Name (DSN) ---
$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

// --- PDO Options ---
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Fetch as associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Use real prepared statements
];

try {
    // Create PDO connection
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    // Stop execution and show error message
    die("Database connection failed: " . $e->getMessage());
}
