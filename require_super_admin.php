<?php

require_once __DIR__ . "/auth_check.php";

if (($_SESSION["admin_role"] ?? "") !== "super_admin") {
    http_response_code(403);
    exit("You do not have permission to manage administrator accounts.");
}

?>
