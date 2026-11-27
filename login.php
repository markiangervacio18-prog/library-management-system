<?php

session_start();

require_once "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Get the submitted username and password
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    // Check if the fields are empty
    if ($username == "" || $password == "") {

        $error = "Please enter your username and password.";

    } else {

        // Find the administrator
        $sql = "SELECT admin_id, username, password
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

            // Go to the dashboard
            header("Location: dashboard.php");
            exit();

        } else {

            $error = "Invalid username or password.";

        }

        $stmt->close();
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Login</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <h1>Library Management System</h1>
    <h2>Administrator Login</h2>

    <form method="POST" class="form-card">

        <label>Username:</label>
        <input
            type="text"
            name="username"
            required
        >

        <label>Password:</label>
        <input
            type="password"
            name="password"
            required
        >

        <button type="submit">Login</button>

        <p style="color: red;">
            <?php echo htmlspecialchars($error); ?>
        </p>

    </form>

</body>
</html>