<?php

require_once "require_super_admin.php";
require_once "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_verify_post()) {
        http_response_code(403);
        exit("Invalid or expired CSRF token.");
    }

    $action = $_POST["action"] ?? "";

    if ($action === "change_role") {
        $target_admin_id = filter_var(
            $_POST["admin_id"] ?? null,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );
        $new_role = $_POST["role"] ?? "";

        if ($target_admin_id === false ||
            !in_array($new_role, ["super_admin", "manager"], true)
        ) {
            $error = "Please select a valid administrator and role.";
        } else {
            try {
                $conn->begin_transaction();

                $locked_admins = $conn->query(
                    "SELECT admin_id, role FROM admins FOR UPDATE"
                );
                $admins_by_id = [];
                $super_admin_count = 0;

                while ($admin = $locked_admins->fetch_assoc()) {
                    $admins_by_id[(int)$admin["admin_id"]] = $admin;
                    if ($admin["role"] === "super_admin") {
                        $super_admin_count++;
                    }
                }

                if (!isset($admins_by_id[$target_admin_id])) {
                    $conn->rollback();
                    $error = "That administrator account could not be found.";
                } elseif (
                    $admins_by_id[$target_admin_id]["role"] === "super_admin" &&
                    $new_role !== "super_admin" &&
                    $super_admin_count <= 1
                ) {
                    $conn->rollback();
                    $error = "At least one Super Admin must remain active.";
                } else {
                    $update = $conn->prepare(
                        "UPDATE admins SET role = ? WHERE admin_id = ?"
                    );
                    $update->bind_param("si", $new_role, $target_admin_id);
                    $update->execute();
                    $update->close();
                    $conn->commit();

                    if (
                        (int)$_SESSION["admin_id"] === $target_admin_id &&
                        $new_role !== "super_admin"
                    ) {
                        header("Location: dashboard.php");
                    } else {
                        header("Location: manage_admins.php");
                    }
                    exit();
                }
            } catch (Throwable $e) {
                $conn->rollback();
                error_log("Administrator role update failed: " . $e->getMessage());
                $error = "Unable to update the administrator role. Please try again.";
            }
        }
    } elseif ($action === "generate_invite") {
        try {
            $random = strtoupper(bin2hex(random_bytes(4)));
            $code = "LIB-" . substr($random, 0, 4) . "-" . substr($random, 4, 4);
            $code_hash = hash("sha256", $code);
            $expires_at = date("Y-m-d H:i:s", time() + 86400);
            $created_by = (int)$_SESSION["admin_id"];

            $stmt = $conn->prepare(
                "INSERT INTO admin_invites (code_hash, created_by, expires_at)
                 VALUES (?, ?, ?)"
            );
            $stmt->bind_param("sis", $code_hash, $created_by, $expires_at);
            $stmt->execute();
            $stmt->close();

            $_SESSION["new_invite_code"] = $code;
            header("Location: manage_admins.php");
            exit();
        } catch (Throwable $e) {
            error_log("Administrator invitation generation failed: " . $e->getMessage());
            $error = "Unable to generate an invitation code. Please try again.";
        }
    } else {
        $error = "Invalid request. Please try again.";
    }
}

$newInviteCode = $_SESSION["new_invite_code"] ?? "";
unset($_SESSION["new_invite_code"]);

$admins = $conn->query(
    "SELECT admin_id, username, role, created_at
     FROM admins
     ORDER BY admin_id ASC"
);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Administrators</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <?php include "user_header.php"; ?>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="index.php">Book Inventory</a>
        <a href="students.php">Students</a>
        <a href="borrowings.php">Borrowings</a>
        <a href="manage_admins.php">Manage Admins</a>
        <a href="logout.php">Logout</a>
    </nav>

    <h1>Manage Administrators</h1>

    <p>
        Super Admins can manage administrator roles and create invitations.
        New administrator accounts are registered as Regular Managers.
    </p>

    <?php if ($error !== ""): ?>
        <p style="color: red;">
            <?php echo htmlspecialchars($error); ?>
        </p>
    <?php endif; ?>

    <?php if ($newInviteCode !== ""): ?>
        <div class="form-card">
            <h2>Invitation Code Generated</h2>
            <p>Share this code with the new administrator:</p>
            <h2><?php echo htmlspecialchars($newInviteCode); ?></h2>
            <p style="color: red;">
                This code expires after 24 hours and can only be used once.
                Save it now because it will not be shown again.
            </p>
        </div>
    <?php endif; ?>

    <div class="form-card">
        <h2>Generate Invitation Code</h2>
        <form method="POST">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="generate_invite">
            <p>
                Generate a one-time invitation code for a new Regular Manager.
            </p>
            <button type="submit">Generate Invitation Code</button>
        </form>
    </div>

    <h2>Registered Administrators</h2>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Admin ID</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Date Created</th>
                    <th>Update Role</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($admin = $admins->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($admin["admin_id"]); ?></td>
                        <td><?php echo htmlspecialchars($admin["username"]); ?></td>
                        <td>
                            <?php
                            echo $admin["role"] === "super_admin"
                                ? "Super Admin"
                                : "Regular Manager";
                            ?>
                        </td>
                        <td><?php echo htmlspecialchars($admin["created_at"]); ?></td>
                        <td>
                            <form method="POST">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="action" value="change_role">
                                <input
                                    type="hidden"
                                    name="admin_id"
                                    value="<?php echo htmlspecialchars($admin["admin_id"]); ?>"
                                >
                                <select name="role" aria-label="Role for <?php echo htmlspecialchars($admin["username"]); ?>">
                                    <option
                                        value="manager"
                                        <?php echo $admin["role"] === "manager" ? "selected" : ""; ?>
                                    >Regular Manager</option>
                                    <option
                                        value="super_admin"
                                        <?php echo $admin["role"] === "super_admin" ? "selected" : ""; ?>
                                    >Super Admin</option>
                                </select>
                                <button type="submit">Save Role</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <p>
        <a href="dashboard.php">Back to Dashboard</a>
    </p>

</body>
</html>
