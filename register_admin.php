
<?php

session_start();

require_once "db.php";
require_once "csrf.php";

$error = "";
$success = "";

$invite_code = "";
$username = "";


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $invite_code = strtoupper(trim($_POST["invite_code"] ?? ""));
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $csrf_token = $_POST["csrf_token"] ?? "";

    // Validate CSRF token
    if (
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {

        $error = "Invalid request. Please refresh the page.";

    } elseif (
        $invite_code === "" ||
        $username === "" ||
        $password === "" ||
        $confirm_password === ""
    ) {

        $error = "Please complete all fields.";

    } elseif (!preg_match('/^LIB-[A-F0-9]{4}-[A-F0-9]{4}$/', $invite_code)) {

        $error = "Invalid invitation code.";

    } elseif (strlen($username) > 50) {

        $error = "Username must not exceed 50 characters.";

    } elseif (strlen($password) < 8) {

        $error = "Password must be at least 8 characters.";

    } elseif ($password !== $confirm_password) {

        $error = "Passwords do not match.";

    } else {

        try {

            $conn->begin_transaction();

            // Check whether username already exists
            $check = $conn->prepare(
                "SELECT admin_id FROM admins WHERE username = ?"
            );

            $check->bind_param("s", $username);
            $check->execute();

            $existing = $check->get_result()->fetch_assoc();
            $check->close();

            if ($existing) {

                $conn->rollback();
                $error = "That username is already taken.";

            } else {

                // Hash the invitation code
                $code_hash = hash("sha256", $invite_code);

                // Lock the invitation record during registration
                $stmt = $conn->prepare(
                    "SELECT invite_id
                     FROM admin_invites
                     WHERE code_hash = ?
                     AND used_at IS NULL
                     AND expires_at > NOW()
                     FOR UPDATE"
                );

                $stmt->bind_param("s", $code_hash);
                $stmt->execute();

                $invite = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$invite) {

                    $conn->rollback();
                    $error = "Invalid, expired, or already used invitation code.";

                } else {

                    // Securely hash the password
                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Create administrator account
                    $insert = $conn->prepare(
                        "INSERT INTO admins (username, password)
                         VALUES (?, ?)"
                    );

                    $insert->bind_param(
                        "ss",
                        $username,
                        $password_hash
                    );

                    $insert->execute();
                    $insert->close();

                    // Mark invitation as used
                    $update = $conn->prepare(
                        "UPDATE admin_invites
                         SET used_at = NOW()
                         WHERE invite_id = ?
                         AND used_at IS NULL"
                    );

                    $invite_id = $invite["invite_id"];

                    $update->bind_param("i", $invite_id);
                    $update->execute();

                    if ($update->affected_rows !== 1) {
                        throw new Exception("Invitation could not be redeemed.");
                    }

                    $update->close();

                    // Commit both operations
                    $conn->commit();

                    $success = "Administrator account created successfully! You can now log in.";

                    // Clear form values
                    $invite_code = "";
                    $username = "";
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                }
            }

        } catch (Throwable $e) {

            $conn->rollback();

            if ($e instanceof mysqli_sql_exception && $e->getCode() == 1062) {
                $error = "That username is already taken.";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html>
<head>

    <title>Register Administrator</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

    <h1>Library Management System</h1>
    <h2>Administrator Registration</h2>

    <form method="POST" class="form-card">

        <label>Invitation Code:</label>

        <input
            type="text"
            name="invite_code"
            value="<?php echo htmlspecialchars($invite_code); ?>"
            placeholder="LIB-XXXX-XXXX"
            maxlength="13"
            required
        >

        <label>Username:</label>

        <input
            type="text"
            name="username"
            value="<?php echo htmlspecialchars($username); ?>"
            maxlength="50"
            required
        >

        <label>Password:</label>

        <input
            type="password"
            name="password"
            minlength="8"
            required
        >

        <label>Confirm Password:</label>

        <input
            type="password"
            name="confirm_password"
            minlength="8"
            required
        >

        <?php csrf_field(); ?>

        <button type="submit">
            Create Administrator Account
        </button>

        <?php if ($error !== ""): ?>

            <p style="color: red;">
                <?php echo htmlspecialchars($error); ?>
            </p>

        <?php endif; ?>

        <?php if ($success !== ""): ?>

            <p style="color: green;">
                <?php echo htmlspecialchars($success); ?>
            </p>

        <?php endif; ?>

        <p>
            Already have an account?
            <a href="login.php">Login here</a>
        </p>

    </form>

</body>
</html>
