<?php
// logout.php — Logout and session destroy
require_once 'config.php';

if (isLoggedIn()) {
    session_unset();
    session_destroy();
    // Restart session to set flash message
    session_start();
    flash('auth', 'You have been logged out successfully.');
}

redirect(SITE_URL . '/login.php');
