<?php
/*
 * Full Name: [Your Full Name]
 * Student Reg. Number: [Your Registration Number]
 * Class: [Your Class]
 * Track & Group: [Your Track & Group]
 * Course: DFP40443 - Full Stack Web Development
 * Assessment: Practical Work 1
 * Academic Session: Session II : 2026/2027
 */

require_once __DIR__ . '/config.php';

$currentPage = basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php'));
$isLoggedIn = isset($_SESSION['user']) && is_array($_SESSION['user']);
$userName = $isLoggedIn ? (string) ($_SESSION['user']['name'] ?? 'Student') : '';
$cartItems = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
$cartCount = count($cartItems);
$displayTitle = isset($pageTitle) && is_string($pageTitle) ? $pageTitle : APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($displayTitle . ' - ' . APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link<?= $currentPage === 'index.php' ? ' active' : '' ?>" href="index.php">Courts</a>
                </li>
                <?php if ($isLoggedIn): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $currentPage === 'booking_form.php' ? ' active' : '' ?>" href="booking_form.php">Book a Court</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= $currentPage === 'cart.php' ? ' active' : '' ?>" href="cart.php">
                            Cart
                            <span class="badge bg-warning text-dark ms-1"><?= $cartCount ?></span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if ($isLoggedIn): ?>
                    <span class="navbar-text text-white small me-2">
                        Signed in as <strong><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></strong>
                    </span>
                    <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
                <?php else: ?>
                    <a class="btn btn-light btn-sm fw-semibold" href="login.php">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="container my-4 flex-grow-1">