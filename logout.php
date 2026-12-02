<?php
/**
 Group Members:
 Gabrielle Flash (2110225)
 Sidonie Mason (2103542)
 Danah Webber (2306184)
 Celine Goover (2102504)
 */

/**
 * Logout Script
 * Destroys session and redirects to login page
 */

// Start session
session_start();

// Include auth functions
require_once('includes/auth.php');

// Logout user (destroy session)
logoutUser();

// Redirect to login page
header("Location: login.php");
exit();
?>