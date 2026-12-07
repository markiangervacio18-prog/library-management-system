<?php

error_reporting(E_ALL);

$projectRoot = dirname(__DIR__);
$passed = 0;
$failed = 0;

session_start();
require_once $projectRoot . "/csrf.php";

function test($name, callable $callback)
{
    global $passed, $failed;

    try {
        if ($callback()) {
            echo "PASS: " . $name . PHP_EOL;
            $passed++;
        } else {
            echo "FAIL: " . $name . PHP_EOL;
            $failed++;
        }
    } catch (Throwable $e) {
        echo "FAIL: " . $name . " - " . $e->getMessage() . PHP_EOL;
        $failed++;
    }
}

test("Project database connection file exists", function () use ($projectRoot) {
    return file_exists($projectRoot . "/db.php");
});

test("Fresh database schema exists", function () use ($projectRoot) {
    return file_exists($projectRoot . "/database/schema.sql");
});

test("Schema declares the core tables", function () use ($projectRoot) {
    $schema = file_get_contents($projectRoot . "/database/schema.sql");

    foreach ([
        "admins",
        "admin_invites",
        "login_attempts",
        "books",
        "students",
        "borrowings",
        "borrowed"
    ] as $table) {
        if (!preg_match('/CREATE TABLE IF NOT EXISTS ' . preg_quote($table, '/') . '\b/i', $schema)) {
            return false;
        }
    }

    return true;
});

test("Schema declares inventory and borrowed quantity constraints", function () use ($projectRoot) {
    $schema = file_get_contents($projectRoot . "/database/schema.sql");

    return strpos($schema, "ck_books_available_range") !== false &&
        strpos($schema, "ck_borrowed_quantity_positive") !== false;
});

test("Administrator roles default to managers and support a super admin", function () use ($projectRoot) {
    $schema = file_get_contents($projectRoot . "/database/schema.sql");
    $migration = file_get_contents($projectRoot . "/database/update_admin_roles.sql");

    return strpos($schema, "role ENUM('super_admin', 'manager') NOT NULL DEFAULT 'manager'") !== false &&
        strpos($migration, "WHERE username = 'Mark Ian'") !== false &&
        strpos($migration, "SET role = 'super_admin'") !== false;
});

test("Every PHP file passes php -l", function () use ($projectRoot) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($projectRoot)
    );

    foreach ($iterator as $file) {
        if (!$file->isFile() || strtolower($file->getExtension()) !== "php") {
            continue;
        }

        $relativePath = substr($file->getPathname(), strlen($projectRoot) + 1);

        $command = escapeshellarg(PHP_BINARY) .
            " -l " .
            escapeshellarg($file->getPathname()) .
            " 2>&1";

        exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new RuntimeException(
                $relativePath . ": " . implode("\n", $output)
            );
        }

        $output = [];
    }

    return true;
});

test("CSRF token is generated", function () {
    return is_string(csrf_token()) && strlen(csrf_token()) === 64;
});

test("CSRF verification accepts the matching token", function () {
    $_SERVER["REQUEST_METHOD"] = "POST";
    $_POST["csrf_token"] = csrf_token();

    return csrf_verify_post();
});

test("CSRF verification rejects a missing token", function () {
    $_SERVER["REQUEST_METHOD"] = "POST";
    unset($_POST["csrf_token"]);

    return !csrf_verify_post();
});

echo PHP_EOL;
echo "Results: " . $passed . " passed, " . $failed . " failed." . PHP_EOL;

exit($failed === 0 ? 0 : 1);
