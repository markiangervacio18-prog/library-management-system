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
require_once "csrf.php";
require_once "db.php";

// Check if an admin is logged in
if (!isset($_SESSION["admin_id"])) {

    // If not logged in, redirect to login page
    header("Location: login.php");
    exit();

}

$admin_id = (int)$_SESSION["admin_id"];
$stmt = $conn->prepare(
    "SELECT username, role FROM admins WHERE admin_id = ?"
);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$admin) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$_SESSION["admin_username"] = $admin["username"];
$_SESSION["admin_role"] = $admin["role"];

?>