<?php

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id = (int)($_POST["student_id"] ?? 0);

    if ($id <= 0) {
        die("Invalid student ID.");
    }

    $sql = "DELETE FROM students WHERE student_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: students.php");
        exit();
    } else {
        echo "Unable to delete student.
              This student may have existing borrowing records.";
    }

    $stmt->close();

} else {
    echo "Invalid request.";
}
?>