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
$success = "";
$username = "";

$admin_count_result = $conn->query("SELECT COUNT(*) AS total FROM admins");
$admin_count = $admin_count_result
    ? (int)$admin_count_result->fetch_assoc()["total"]
    : 0;

if ($admin_count > 0) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_verify_post()) {
        http_response_code(403);
        die("Invalid or expired CSRF token.");
    }

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    if ($username === "" || $password === "" || $confirm_password === "") {
        $error = "Please complete all fields.";
    } elseif (strlen($username) > 50) {
        $error = "Username must not exceed 50 characters.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        $check = $conn->prepare("SELECT admin_id FROM admins WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        $existing = $check->get_result()->fetch_assoc();
        $check->close();

        if ($existing) {
            $error = "That username is already taken.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $conn->prepare(
                "INSERT INTO admins (username, password, role)
                 VALUES (?, ?, 'super_admin')"
            );
            $insert->bind_param("ss", $username, $password_hash);

            if ($insert->execute()) {
                $insert->close();
                $success = "First administrator account created successfully!";
                $username = "";
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                header("Location: login.php");
                exit();
            } else {
                $insert->close();
                $error = "Unable to create the administrator account.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Setup First Administrator</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Library Management System</h1>
    <h2>Create the First Administrator</h2>

    <form method="POST" class="form-card">
        <?php csrf_field(); ?>

        <label>Username:</label>
        <input
            type="text"
            name="username"
            value="<?php echo htmlspecialchars($username); ?>"
            maxlength="50"
            required
        >

        <label>Password:</label>
        <input type="password" name="password" minlength="8" required>

        <label>Confirm Password:</label>
        <input type="password" name="confirm_password" minlength="8" required>

        <button type="submit">Create First Administrator</button>

        <?php if ($error !== ""): ?>
            <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <?php if ($success !== ""): ?>
            <p style="color: green;"><?php echo htmlspecialchars($success); ?></p>
        <?php endif; ?>
    </form>
</body>
</html>
