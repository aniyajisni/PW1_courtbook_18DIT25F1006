<?php
/*
 * Full Name: [Your Full Name]
 * Student Reg. Number: 18DIT25F1006
 * Class: DIT2B
 * Track & Group: [Your Track & Group]
 * Course: DFP40443 - Full Stack Web Development
 * Assessment: Practical Work 1
 * Academic Session: Session II : 2026/2027
 */

require_once __DIR__ . '/config.php';

if (!isUserLoggedIn()) {
    header('Location: login.php');
    exit;
}

if (isset($_SESSION['lastActivity']) && (time() - (int) $_SESSION['lastActivity']) > SESSION_TIMEOUT) {
    destroyUserSession();
    header('Location: login.php?status=timeout');
    exit;
}

$_SESSION['lastActivity'] = time();