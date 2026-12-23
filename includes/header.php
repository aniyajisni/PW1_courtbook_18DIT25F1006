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

$pageTitle = $pageTitle ?? APP_NAME;
$currentPage = basename($_SERVER['PHP_SELF']);
$cartCount = (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) ? count($_SESSION['cart']) : 0;
$loggedInUser = isUserLoggedIn() ? $_SESSION['user'] : null;

$navLinkClass = static function (string $targetPage) use ($currentPage): string {
    if ($currentPage === $targetPage) {
        return 'nav-link px-3 rounded-3 fw-semibold text-white bg-white bg-opacity-10 active';
    }

    return 'nav-link px-3 rounded-3 text-white-50';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeOutput($pageTitle) ?> | <?= escapeOutput(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-body-tertiary d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark border-bottom border-secondary border-opacity-25 sticky-top shadow-sm">
    <div class="container py-1">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="index.php">
            <span class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-3 p-2 shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                    <line x1="12" y1="4" x2="12" y2="20"></line>
                    <circle cx="12" cy="12" r="3"></circle>
                </svg>
            </span>
            <span><?= escapeOutput(APP_NAME) ?></span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto ms-lg-3 gap-1 my-2 my-lg-0">
                <li class="nav-item">
                    <a class="<?= $navLinkClass('index.php') ?>" href="index.php">Courts</a>
                </li>
                <li class="nav-item">
                    <a class="<?= $navLinkClass('booking_form.php') ?>" href="booking_form.php">Book Court</a>
                </li>
                <li class="nav-item">
                    <a class="<?= $navLinkClass('cart.php') ?> d-inline-flex align-items-center gap-2" href="cart.php">
                        <span>Cart</span>
                        <span class="badge rounded-pill <?= $cartCount > 0 ? 'bg-warning text-dark' : 'bg-secondary' ?>">
                            <?= $cartCount ?>
                        </span>
                    </a>
                </li>
            </ul>

            <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                <?php if ($loggedInUser !== null): ?>
                    <li class="nav-item">
                        <span class="d-inline-flex align-items-center gap-2 badge bg-white bg-opacity-10 text-light border border-light border-opacity-10 rounded-pill px-3 py-2 fw-normal">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="8" r="4"></circle>
                                <path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"></path>
                            </svg>
                            <?= escapeOutput((string) $loggedInUser['name']) ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm px-3 rounded-3" href="logout.php">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-primary btn-sm px-3 rounded-3 fw-semibold" href="login.php">Student Login</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container my-4 my-lg-5 flex-grow-1">