<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";

$id = (int)($_GET["id"] ?? 0);
require_once "db.php";

$id = (int)($_GET["id"] ?? 0);

if ($id <= 0) {
    die("Invalid student ID.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id = (int)$_POST["student_id"];

    $first_name = trim($_POST["first_name"]);
    $last_name = trim($_POST["last_name"]);
    $student_number = trim($_POST["student_number"]);
    $course = trim($_POST["course"]);
    $year_level = trim($_POST["year_level"]);
    $contact_number = trim($_POST["contact_number"]);

    if ($first_name == "" || $last_name == "" || $student_number == "") {
        die("Please fill in all required fields.");
    }

    $year_level = ($year_level == "") ? null : (int)$year_level;

    $sql = "UPDATE students
            SET first_name = ?, last_name = ?,
                student_number = ?, course = ?,
                year_level = ?, contact_number = ?
            WHERE student_id = ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ssssisi",
        $first_name,
        $last_name,
        $student_number,
        $course,
        $year_level,
        $contact_number,
        $id
    );

    if ($stmt->execute()) {
        header("Location: students.php");
        exit();
    } else {
        echo "Unable to update student. Check if the student number already exists.";
    }

    $stmt->close();
}

$sql = "SELECT * FROM students WHERE student_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$student = $result->fetch_assoc();

if (!$student) {
    die("Student not found.");
}

$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Student</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h1>Edit Student Information</h1>

    <form method="POST">

        <input type="hidden" name="student_id"
               value="<?php echo $student['student_id']; ?>">

        <label>First Name:</label><br>
        <input type="text" name="first_name"
        value="<?php echo htmlspecialchars($student['first_name']); ?>" required>
        <br><br>

        <label>Last Name:</label><br>
        <input type="text" name="last_name"
        value="<?php echo htmlspecialchars($student['last_name']); ?>" required>
        <br><br>

        <label>Student Number:</label><br>
        <input type="text" name="student_number"
        value="<?php echo htmlspecialchars($student['student_number']); ?>" required>
        <br><br>

        <label>Course:</label><br>
        <input type="text" name="course"
        value="<?php echo htmlspecialchars($student['course'] ?? ''); ?>">
        <br><br>

        <label>Year Level:</label><br>
        <input type="number" name="year_level"
        value="<?php echo htmlspecialchars($student['year_level'] ?? ''); ?>">
        <br><br>

        <label>Contact Number:</label><br>
        <input type="text" name="contact_number"
        value="<?php echo htmlspecialchars($student['contact_number'] ?? ''); ?>">
        <br><br>

        <button type="submit">Save Changes</button>

    </form>

    <br>
    <a href="students.php">Cancel</a>

</body>
</html>