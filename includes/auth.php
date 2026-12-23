<?php
/*
 * Full Name: NUR ANIYA BT JISNI
 * Student Reg. Number: 18DIT25F1006
 * Class: DIT4B / SW4_G1
 * Track & Group: SW4_G1
 * Course: DFP40443 - Full Stack Web Development
 * Assessment: Practical Work 1
 * Academic Session: Session II : 2026/2027
 */

require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user']) || !is_array($_SESSION['user']) || empty($_SESSION['user']['email'])) {
    header('Location: login.php?status=auth');
    exit;
}

$now = time();
if (isset($_SESSION['lastActivity']) && ($now - (int) $_SESSION['lastActivity']) > SESSION_TIMEOUT_SECONDS) {
    destroySessionCompletely();
    header('Location: login.php?status=timeout');
    exit;
}

$_SESSION['lastActivity'] = $now;