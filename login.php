<?php

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "domain" => "",
    "secure" => (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off"),
    "httponly" => true,
    "samesite" => "Lax"
]);

session_start();

require_once "db.php";
require_once "csrf.php";

$error = "";
$setup_required = false;
$ip_address = substr(
    (string)($_SERVER["REMOTE_ADDR"] ?? "unknown"),
    0,
    45
);

$admin_count_result = $conn->query("SELECT COUNT(*) AS total FROM admins");
if ($admin_count_result) {
    $setup_required = (int)$admin_count_result->fetch_assoc()["total"] === 0;
}
$failed_attempt_limit = 5;
$lockout_seconds = 15 * 60;

if (isset($_SESSION["login_lockout_until"]) &&
    (int)$_SESSION["login_lockout_until"] > time()
) {
    $error = "Too many failed attempts. Please wait 15 minutes and try again.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!csrf_verify_post()) {
        http_response_code(403);
        die("Invalid or expired CSRF token.");
    }

    $username = trim($_POST["username"] ?? "");

    $recent_attempts = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM login_attempts
         WHERE attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
         AND (username = ? OR ip_address = ?)"
    );
    $recent_attempts->bind_param("ss", $username, $ip_address);
    $recent_attempts->execute();
    $recent_attempt_count = (int)$recent_attempts
        ->get_result()
        ->fetch_assoc()["total"];
    $recent_attempts->close();

    if (
        $recent_attempt_count >= $failed_attempt_limit ||
        (isset($_SESSION["login_lockout_until"]) &&
        (int)$_SESSION["login_lockout_until"] > time()
        )
    ) {
        $_SESSION["login_lockout_until"] = time() + $lockout_seconds;
        $error = "Too many failed attempts. Please wait 15 minutes and try again.";
    } else {
        if (isset($_SESSION["login_lockout_until"])) {
            unset($_SESSION["login_lockout_until"]);
            unset($_SESSION["failed_login_attempts"]);
        }

        // Get the submitted username and password
        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";

        // Check if the fields are empty
        if ($username == "" || $password == "") {

            $error = "Please enter your username and password.";

        } else {

            // Find the administrator
            $sql = "SELECT admin_id, username, password, role
                    FROM admins
                    WHERE username = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $username);
            $stmt->execute();

            $result = $stmt->get_result();
            $admin = $result->fetch_assoc();

            // Verify the password
            if ($admin && password_verify($password, $admin["password"])) {

                // Create a new session ID
                session_regenerate_id(true);

                // Store admin information in the session
                $_SESSION["admin_id"] = $admin["admin_id"];
                $_SESSION["admin_username"] = $admin["username"];
                $_SESSION["admin_role"] = $admin["role"];
                unset($_SESSION["failed_login_attempts"]);
                unset($_SESSION["login_lockout_until"]);

                $clear_attempts = $conn->prepare(
                    "DELETE FROM login_attempts
                     WHERE username = ? OR ip_address = ?"
                );
                $clear_attempts->bind_param("ss", $username, $ip_address);
                $clear_attempts->execute();
                $clear_attempts->close();

                // Go to the dashboard
                header("Location: dashboard.php");
                exit();

            } else {

                $_SESSION["failed_login_attempts"] =
                    (int)($_SESSION["failed_login_attempts"] ?? 0) + 1;

                $record_attempt = $conn->prepare(
                    "INSERT INTO login_attempts (username, ip_address)
                     VALUES (?, ?)"
                );
                $record_attempt->bind_param("ss", $username, $ip_address);
                $record_attempt->execute();
                $record_attempt->close();

                if ($_SESSION["failed_login_attempts"] >= $failed_attempt_limit) {
                    $_SESSION["login_lockout_until"] = time() + $lockout_seconds;
                    $error = "Too many failed attempts. Please wait 15 minutes and try again.";
                } else {
                    $remaining = $failed_attempt_limit -
                        (int)$_SESSION["failed_login_attempts"];
                    $error = "Invalid username or password. " .
                        $remaining . " attempt(s) remaining.";
                }

            }

            $stmt->close();
        }
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Login</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="auth-page login-page">

    <main class="auth-shell">
        <section class="auth-brand-panel">
            <div class="auth-brand">
                <span class="auth-brand-mark">LS</span>
                <span>Library System</span>
            </div>

            <div class="auth-brand-copy">
                <p class="auth-eyebrow">LIBRARY ADMINISTRATION</p>
                <h1>Your library,<br>all in one place.</h1>
                <p>
                    Manage the collection, support your students, and keep borrowing activity organized.
                </p>
            </div>

            <div class="auth-feature-list">
                <div>
                    <span class="auth-feature-mark">01</span>
                    <span>Book inventory</span>
                </div>
                <div>
                    <span class="auth-feature-mark">02</span>
                    <span>Student records</span>
                </div>
                <div>
                    <span class="auth-feature-mark">03</span>
                    <span>Borrowing activity</span>
                </div>
            </div>

            <p class="auth-brand-footer">A simpler way to keep your library moving.</p>
        </section>

        <section class="auth-content">
            <div class="auth-card">
                <p class="auth-eyebrow auth-eyebrow-light">ADMIN PORTAL</p>
                <h2>Welcome back</h2>
                <p class="auth-subtitle">Sign in with your administrator account to continue.</p>

                <?php if ($error !== ""): ?>
                    <div class="auth-alert" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="auth-form">
                    <?php csrf_field(); ?>

                    <label for="username">Username</label>
                    <input
                        id="username"
                        type="text"
                        name="username"
                        autocomplete="username"
                        placeholder="Enter your username"
                        required
                    >

                    <label for="password">Password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        placeholder="Enter your password"
                        required
                    >

                    <button type="submit" class="auth-submit">Sign In</button>
                </form>

                <?php if ($setup_required): ?>
                    <div class="auth-setup-notice">
                        <strong>First time setting up?</strong>
                        <a href="setup_admin.php">Create the first administrator</a>
                    </div>
                <?php endif; ?>

                <div class="auth-register-prompt">
                    <span>Have an invitation code?</span>
                    <a href="register_admin.php">Register an administrator</a>
                </div>
            </div>

            <p class="auth-content-footer">Authorized administrators only</p>
        </section>
    </main>

</body>
</html>