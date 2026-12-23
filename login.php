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

require_once __DIR__ . '/includes/config.php';

if (isUserLoggedIn()) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Login';
$users = require __DIR__ . '/data/users.php';

$statusParam = trim((string) filter_input(INPUT_GET, 'status', FILTER_UNSAFE_RAW));
$statusMessage = '';
$statusClass = 'info';

if ($statusParam === 'timeout') {
    $statusMessage = 'Your session has expired after 10 minutes of inactivity. Please sign in again.';
    $statusClass = 'warning';
} elseif ($statusParam === 'loggedout') {
    $statusMessage = 'You have been logged out securely.';
    $statusClass = 'success';
}

if (isset($_SESSION['lockoutUntil']) && time() >= (int) $_SESSION['lockoutUntil']) {
    unset($_SESSION['lockoutUntil']);
    $_SESSION['loginAttempts'] = 0;
}

$isLockedOut = isset($_SESSION['lockoutUntil']) && time() < (int) $_SESSION['lockoutUntil'];
$remainingSeconds = $isLockedOut ? ((int) $_SESSION['lockoutUntil'] - time()) : 0;

$errorMessage = '';
$enteredEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isLockedOut) {
    $submittedToken = filter_input(INPUT_POST, 'csrfToken', FILTER_UNSAFE_RAW);
    $enteredEmail = trim((string) filter_input(INPUT_POST, 'email', FILTER_UNSAFE_RAW));
    $enteredPassword = (string) filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);

    if (!verifyCsrfToken(is_string($submittedToken) ? $submittedToken : null)) {
        $errorMessage = 'Invalid request token. Please refresh the page and try again.';
    } elseif ($enteredEmail === '' || $enteredPassword === '') {
        $errorMessage = 'Please enter both your email address and password.';
    } else {
        $validEmail = filter_var($enteredEmail, FILTER_VALIDATE_EMAIL);
        $matchedUser = null;

        if ($validEmail !== false) {
            foreach ($users as $user) {
                if (strtolower($user['email']) === strtolower((string) $validEmail)) {
                    $matchedUser = $user;
                    break;
                }
            }
        }

        if ($matchedUser !== null && password_verify($enteredPassword, (string) $matchedUser['passwordHash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $matchedUser['id'],
                'name' => $matchedUser['name'],
                'email' => $matchedUser['email'],
            ];
            $_SESSION['lastActivity'] = time();
            unset($_SESSION['loginAttempts'], $_SESSION['lockoutUntil']);

            header('Location: booking_form.php');
            exit;
        }

        $attempts = ((int) ($_SESSION['loginAttempts'] ?? 0)) + 1;
        $_SESSION['loginAttempts'] = $attempts;

        if ($attempts >= MAX_LOGIN_ATTEMPTS) {
            $_SESSION['lockoutUntil'] = time() + LOCKOUT_SECONDS;
            $isLockedOut = true;
            $remainingSeconds = LOCKOUT_SECONDS;
            logError('Login lockout triggered after 3 consecutive failed attempts.');
        } else {
            $attemptsLeft = MAX_LOGIN_ATTEMPTS - $attempts;
            $errorMessage = "Invalid email address or password. ({$attemptsLeft} attempt(s) remaining before temporary lockout.)";
        }
    }
}

$csrfToken = generateCsrfToken();
$remainingMinutes = intdiv($remainingSeconds, 60);
$remainingSecs = $remainingSeconds % 60;

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center align-items-center py-lg-4">
    <div class="col-md-7 col-lg-5 col-xl-4">
        <div class="card border-0 border-top border-4 border-primary shadow-sm rounded-4">
            <div class="card-body p-4 p-lg-5">
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-4 p-3 mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    </div>
                    <h1 class="h4 fw-bold text-dark mb-1">Student Login</h1>
                    <p class="text-muted small mb-0">Sign in to book courts and manage your cart</p>
                </div>

                <?php if ($statusMessage !== ''): ?>
                    <div class="alert alert-<?= escapeOutput($statusClass) ?> border-0 border-start border-4 border-<?= escapeOutput($statusClass) ?> rounded-3 small">
                        <?= escapeOutput($statusMessage) ?>
                    </div>
                <?php endif; ?>

                <?php if ($isLockedOut): ?>
                    <div class="alert alert-danger border-0 border-start border-4 border-danger rounded-3 small" id="lockoutAlert">
                        <div class="fw-bold mb-1">Login Temporarily Blocked</div>
                        <p class="mb-2">Too many consecutive failed login attempts. Please wait before trying again:</p>
                        <div class="bg-white text-danger border border-danger border-opacity-25 rounded-3 text-center py-2 fw-bold fs-6" id="countdownTimer">
                            <?= $remainingMinutes ?> minute(s) <?= $remainingSecs ?> second(s)
                        </div>
                    </div>
                <?php elseif ($errorMessage !== ''): ?>
                    <div class="alert alert-danger border-0 border-start border-4 border-danger rounded-3 small">
                        <?= escapeOutput($errorMessage) ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="login.php" novalidate>
                    <input type="hidden" name="csrfToken" value="<?= escapeOutput($csrfToken) ?>">

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold small">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control form-control-lg rounded-3 fs-6"
                            value="<?= escapeOutput($enteredEmail) ?>"
                            placeholder="student@courtbook.edu.my"
                            autocomplete="email"
                            <?= $isLockedOut ? 'disabled' : 'required' ?>
                        >
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold small">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control form-control-lg rounded-3 fs-6"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            <?= $isLockedOut ? 'disabled' : 'required' ?>
                        >
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg rounded-3 fw-semibold fs-6" <?= $isLockedOut ? 'disabled' : '' ?>>
                            Sign In
                        </button>
                    </div>
                </form>

                <div class="text-center border-top mt-4 pt-3">
                    <span class="text-muted small">Test accounts are documented in <code>README.md</code>.</span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($isLockedOut): ?>
<script>
    (function () {
        let remaining = <?= (int) $remainingSeconds ?>;
        const timerEl = document.getElementById('countdownTimer');
        const interval = setInterval(function () {
            remaining--;
            if (remaining <= 0) {
                clearInterval(interval);
                window.location.href = 'login.php';
                return;
            }
            const mins = Math.floor(remaining / 60);
            const secs = remaining % 60;
            timerEl.textContent = mins + ' minute(s) ' + secs + ' second(s)';
        }, 1000);
    })();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>