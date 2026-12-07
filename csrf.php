<?php

function csrf_token()
{
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

function csrf_field()
{
    echo '<input type="hidden" name="csrf_token" value="' .
        htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8") .
        '">';
}

function csrf_verify_post()
{
    if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "POST") {
        return true;
    }

    return isset($_POST["csrf_token"], $_SESSION["csrf_token"]) &&
        hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"]);
}

function csrf_abort_if_invalid()
{
    if (!csrf_verify_post()) {
        http_response_code(403);
        die("Invalid or expired CSRF token.");
    }
}
