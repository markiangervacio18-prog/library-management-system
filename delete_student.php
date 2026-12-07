<?php

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";
csrf_abort_if_invalid();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id = (int)($_POST["student_id"] ?? 0);

    if ($id <= 0) {
        die("Invalid student ID.");
    }

    $check = $conn->prepare(
        "SELECT first_name, last_name FROM students WHERE student_id = ?"
    );
    $check->bind_param("i", $id);
    $check->execute();
    $student = $check->get_result()->fetch_assoc();
    $check->close();

    if (!$student) {
        die("Student not found.");
    }

    $references = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM borrowings
         WHERE student_id = ?"
    );
    $references->bind_param("i", $id);
    $references->execute();
    $borrowing_count = (int)$references->get_result()->fetch_assoc()["total"];
    $references->close();

    if ($borrowing_count > 0) {
        die("Cannot delete " .
            htmlspecialchars($student["first_name"] . " " . $student["last_name"]) .
            " because borrowing records exist for this student.");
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