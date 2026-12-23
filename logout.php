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

require_once __DIR__ . '/includes/config.php';

// Clears $_SESSION, deletes the session cookie, and calls session_destroy()
destroySessionCompletely();

header('Location: login.php?status=logout');
exit;