<?php
/**
 * Logout
 * 
 * Destroys the admin session and redirects to the login page.
 */

session_start();

// Clear all session variables
$_SESSION = [];

// Destroy the session
session_destroy();

// Redirect to login page
header('Location: login.php');
exit;
