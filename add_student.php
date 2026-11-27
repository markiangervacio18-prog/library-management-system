<?php

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $first_name = trim($_POST["first_name"]);
    $last_name = trim($_POST["last_name"]);
    $student_number = trim($_POST["student_number"]);
    $course = trim($_POST["course"]);
    $year_level = trim($_POST["year_level"]);
    $contact_number = trim($_POST["contact_number"]);

    if ($first_name == "" || $last_name == "" || $student_number == "") {

        $message = "Please fill in all required fields.";

    } else {

        $sql = "INSERT INTO students
                (first_name, last_name, student_number,
                 course, year_level, contact_number)
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "ssssss",
            $first_name,
            $last_name,
            $student_number,
            $course,
            $year_level,
            $contact_number
        );

        if ($stmt->execute()) {
            $message = "Student registered successfully!";
        } else {
            $message = "Registration failed. Student number may already exist.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register Student</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h1>Student Registration</h1>

    <p><?php echo htmlspecialchars($message); ?></p>

    <form method="POST">

        <label>First Name:</label><br>
        <input type="text" name="first_name" required>
        <br><br>

        <label>Last Name:</label><br>
        <input type="text" name="last_name" required>
        <br><br>

        <label>Student Number:</label><br>
        <input type="text" name="student_number" required>
        <br><br>

        <label>Course:</label><br>
        <input type="text" name="course">
        <br><br>

        <label>Year Level:</label><br>
        <input type="number" name="year_level" min="1" max="6">
        <br><br>

        <label>Contact Number:</label><br>
        <input type="text" name="contact_number">
        <br><br>

        <button type="submit">Register Student</button>

    </form>

    <br>
    <a href="students.php">Back to Student List</a>

</body>
</html>