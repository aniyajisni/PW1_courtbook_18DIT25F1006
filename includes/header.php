<?php
/*
 * Full Name: NUR ANIYA BT JISNI
 * Student Reg. Number: 18DIT25F1006
 * Class: DIT4B 
 * Track & Group: SW4_G1
 * Course: DFP40443 - Full Stack Web Development
 * Assessment: Practical Work 1
 * Academic Session: Session II : 2026/2027
 */

$pageTitle = $pageTitle ?? APP_NAME;
$currentPage = basename($_SERVER['PHP_SELF']);
$cartCount = (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) ? count($_SESSION['cart']) : 0;
$loggedInUser = isUserLoggedIn() ? $_SESSION['user'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeOutput($pageTitle) ?> | <?= escapeOutput(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><?= escapeOutput(APP_NAME) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="index.php">Courts</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'booking_form.php' ? 'active' : '' ?>" href="booking_form.php">Book Court</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'cart.php' ? 'active' : '' ?>" href="cart.php">
                        Cart <span class="badge bg-warning text-dark"><?= $cartCount ?></span>
                    </a>
                </li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <?php if ($loggedInUser !== null): ?>
                    <li class="nav-item me-lg-3 text-white small">
                        Signed in as <strong><?= escapeOutput((string) $loggedInUser['name']) ?></strong>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-light btn-sm" href="login.php">Login</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container my-4 flex-grow-1"></main>