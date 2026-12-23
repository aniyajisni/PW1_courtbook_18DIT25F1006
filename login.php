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

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/data/users.php';

function findUserByEmail(string $email, array $users): ?array
{
    $targetEmail = strtolower(trim($email));
    foreach ($users as $user) {
        if (is_array($user) && strtolower((string) ($user['email'] ?? '')) === $targetEmail) {
            return $user;
        }
    }

    return null;
}

function formatRemainingTime(int $remainingSeconds): string
{
    $safeSeconds = max(0, $remainingSeconds);
    $minutes = intdiv($safeSeconds, 60);
    $seconds = $safeSeconds % 60;

    return sprintf('%d minute(s) %02d second(s)', $minutes, $seconds);
}

// Redirect authenticated users (or expire stale session cleanly)
if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
    if (isset($_SESSION['lastActivity']) && (time() - (int) $_SESSION['lastActivity']) > SESSION_TIMEOUT_SECONDS) {
        destroySessionCompletely();
        header('Location: login.php?status=timeout');
        exit;
    }

    header('Location: index.php');
    exit;
}

$pageTitle = 'Login';
$usersList = getUsers();
$status = (string) (filter_input(INPUT_GET, 'status', FILTER_UNSAFE_RAW) ?? '');
$enteredEmail = '';
$errorMessage = '';
$infoMessage = '';

if ($status === 'timeout') {
    $infoMessage = 'Your session expired after 10 minutes of inactivity. Please log in again.';
} elseif ($status === 'logout') {
    $infoMessage = 'You have been logged out securely.';
} elseif ($status === 'auth') {
    $infoMessage = 'Please log in to book a court or view your cart.';
}

$loginAttempts = (int) ($_SESSION['loginAttempts'] ?? 0);
$lockoutUntil = (int) ($_SESSION['lockoutUntil'] ?? 0);

// Clear expired lockout automatically
if ($lockoutUntil > 0 && time() >= $lockoutUntil) {
    $lockoutUntil = 0;
    $loginAttempts = 0;
    $_SESSION['lockoutUntil'] = 0;
    $_SESSION['loginAttempts'] = 0;
}

$isLockedOut = $lockoutUntil > time();
$remainingSeconds = $isLockedOut ? ($lockoutUntil - time()) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawEmail = filter_input(INPUT_POST, 'email', FILTER_UNSAFE_RAW);
    $rawPassword = filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);
    $enteredEmail = is_string($rawEmail) ? trim($rawEmail) : '';
    $password = is_string($rawPassword) ? $rawPassword : '';

    if ($isLockedOut) {
        $errorMessage = 'Too many failed login attempts. Please wait '
            . formatRemainingTime($remainingSeconds)
            . ' before trying again.';
    } elseif (filter_var($enteredEmail, FILTER_VALIDATE_EMAIL) === false || $password === '') {
        $errorMessage = 'Please enter a valid email address and password.';
    } else {
        $matchedUser = findUserByEmail($enteredEmail, $usersList);
        $isValidPassword = false;

        if ($matchedUser !== null) {
            $isValidPassword = password_verify($password, (string) ($matchedUser['passwordHash'] ?? ''));
        }

        if ($matchedUser !== null && $isValidPassword) {
            // Reset lockout counters and regenerate session ID against session fixation
            $_SESSION['loginAttempts'] = 0;
            $_SESSION['lockoutUntil'] = 0;

            session_regenerate_id(true);

            $_SESSION['user'] = [
                'name'  => (string) $matchedUser['name'],
                'regNo' => (string) $matchedUser['regNo'],
                'email' => (string) $matchedUser['email'],
            ];
            $_SESSION['lastActivity'] = time();

            if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }

            header('Location: index.php');
            exit;
        }

        $loginAttempts++;
        $_SESSION['loginAttempts'] = $loginAttempts;

        if ($loginAttempts >= LOGIN_MAX_ATTEMPTS) {
            $lockoutUntil = time() + LOGIN_LOCKOUT_SECONDS;
            $_SESSION['lockoutUntil'] = $lockoutUntil;
            $isLockedOut = true;
            $remainingSeconds = $lockoutUntil - time();

            logAppError(
                'Account login locked for 5 minutes after 3 consecutive failed attempts.',
                'LOGIN_LOCKOUT'
            );

            $errorMessage = 'Invalid email or password. Too many failed attempts. Login is blocked for '
                . formatRemainingTime($remainingSeconds)
                . '.';
        } else {
            $remainingAttempts = LOGIN_MAX_ATTEMPTS - $loginAttempts;
            // Generic message avoids revealing whether the email exists
            $errorMessage = 'Invalid email or password. '
                . $remainingAttempts
                . ' attempt(s) remaining before a 5-minute lockout.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 fw-bold mb-3 text-center">Student Login</h1>

                <?php if ($infoMessage !== ''): ?>
                    <div class="alert <?= $status === 'logout' ? 'alert-success' : 'alert-warning' ?>" role="alert">
                        <?= htmlspecialchars($infoMessage, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <?php if ($isLockedOut): ?>
                    <div class="alert alert-danger" role="alert">
                        <strong>Login Blocked:</strong> Too many consecutive failed attempts.<br>
                        Please wait <span id="lockoutTimer" data-remaining="<?= $remainingSeconds ?>" class="fw-bold"><?= htmlspecialchars(formatRemainingTime($remainingSeconds), ENT_QUOTES, 'UTF-8') ?></span> before trying again.
                    </div>
                <?php elseif ($errorMessage !== ''): ?>
                    <div class="alert alert-danger" role="alert">
                        <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="login.php" novalidate>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            value="<?= htmlspecialchars($enteredEmail, ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="student1@courtbook.test"
                            autocomplete="username"
                            <?= $isLockedOut ? 'disabled' : '' ?>
                        >
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input
                            type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            autocomplete="current-password"
                            <?= $isLockedOut ? 'disabled' : '' ?>
                        >
                    </div>
                    <button type="submit" class="btn btn-primary w-100" <?= $isLockedOut ? 'disabled' : '' ?>>
                        Sign In
                    </button>
                </form>

                <p class="text-muted small text-center mt-3 mb-0">
                    Test accounts are listed in <code>README.md</code>.
                </p>
            </div>
        </div>
    </div>
</div>

<?php if ($isLockedOut && $remainingSeconds > 0): ?>
<script>
(() => {
    const timerEl = document.getElementById('lockoutTimer');
    if (!timerEl) return;
    let remaining = parseInt(timerEl.dataset.remaining || '0', 10);
    const interval = setInterval(() => {
        remaining -= 1;
        if (remaining <= 0) {
            clearInterval(interval);
            window.location.href = 'login.php';
            return;
        }
        const mins = Math.floor(remaining / 60);
        const secs = String(remaining % 60).padStart(2, '0');
        timerEl.textContent = `${mins} minute(s) ${secs} second(s)`;
    }, 1000);
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>