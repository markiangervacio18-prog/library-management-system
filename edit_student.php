<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";
csrf_abort_if_invalid();

$id = (int)($_GET["id"] ?? 0);

if ($id <= 0) {
    die("Invalid student ID.");
}

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id = (int)$_POST["student_id"];

    $first_name = trim($_POST["first_name"]);
    $last_name = trim($_POST["last_name"]);
    $student_number = trim($_POST["student_number"]);
    $course = trim($_POST["course"]);
    $year_level_input = trim($_POST["year_level"] ?? "");
    $contact_number = trim($_POST["contact_number"]);

    if ($first_name == "" || $last_name == "" || $student_number == "") {
        $error_message = "Please fill in all required fields.";
    } elseif (
        $year_level_input !== "" &&
        (
            filter_var($year_level_input, FILTER_VALIDATE_INT) === false ||
            (int)$year_level_input < 1 ||
            (int)$year_level_input > 4
        )
    ) {
        $error_message = "Year level must be between 1 and 4.";
    } else {
        $year_level = $year_level_input === "" ? null : (int)$year_level_input;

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
            $error_message = "Unable to update student. Check if the student number already exists.";
        }

        $stmt->close();
    }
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

    <?php include "user_header.php"; ?>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="index.php">Book Inventory</a>
        <a href="students.php">Students</a>
        <a href="borrowings.php">Borrowings</a>
        <?php if (($_SESSION["admin_role"] ?? "") === "super_admin"): ?>
            <a href="manage_admins.php">Manage Admins</a>
        <?php endif; ?>
    </nav>

    <div class="edit-student-page-header">
        <div>
            <p class="page-eyebrow">Student Directory</p>
            <h1>Edit Student</h1>
            <p class="page-description">Update the student's personal and academic information.</p>
        </div>
        <a href="students.php" class="history-back-link">← Back to Students</a>
    </div>

    <div class="edit-student-layout">
        <aside class="edit-student-profile">
            <span class="student-avatar edit-student-avatar">
                <?php echo htmlspecialchars(
                    strtoupper(substr($student["first_name"], 0, 1) . substr($student["last_name"], 0, 1))
                ); ?>
            </span>
            <h2><?php echo htmlspecialchars($student["first_name"] . " " . $student["last_name"]); ?></h2>
            <span class="edit-profile-id">Student ID #<?php echo htmlspecialchars($student["student_id"]); ?></span>
            <div class="edit-profile-divider"></div>
            <p><span>Student number</span><strong><?php echo htmlspecialchars($student["student_number"]); ?></strong></p>
            <p><span>Course</span><strong><?php echo htmlspecialchars($student["course"] ?: "Not specified"); ?></strong></p>
            <p><span>Year level</span><strong><?php echo $student["year_level"] !== null ? "Year " . htmlspecialchars($student["year_level"]) : "Not specified"; ?></strong></p>
        </aside>

        <form method="POST" class="edit-student-form">
            <?php csrf_field(); ?>
            <input type="hidden" name="student_id"
                   value="<?php echo $student['student_id']; ?>">

            <?php if ($error_message !== ""): ?>
                <div class="student-form-error">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <section class="student-form-section">
                <div class="student-form-section-heading">
                    <span class="student-form-section-icon">01</span>
                    <div>
                        <h2>Personal Information</h2>
                        <p>Update the student's name and identification number.</p>
                    </div>
                </div>

                <div class="student-form-grid">
                    <div class="student-form-field">
                        <label for="first-name">First name <span>*</span></label>
                        <input
                            id="first-name"
                            type="text"
                            name="first_name"
                            value="<?php echo htmlspecialchars($student['first_name']); ?>"
                            autocomplete="given-name"
                            required
                        >
                    </div>

                    <div class="student-form-field">
                        <label for="last-name">Last name <span>*</span></label>
                        <input
                            id="last-name"
                            type="text"
                            name="last_name"
                            value="<?php echo htmlspecialchars($student['last_name']); ?>"
                            autocomplete="family-name"
                            required
                        >
                    </div>

                    <div class="student-form-field student-form-field-full">
                        <label for="student-number">Student number <span>*</span></label>
                        <input
                            id="student-number"
                            type="text"
                            name="student_number"
                            value="<?php echo htmlspecialchars($student['student_number']); ?>"
                            required
                        >
                    </div>
                </div>
            </section>

            <section class="student-form-section">
                <div class="student-form-section-heading">
                    <span class="student-form-section-icon">02</span>
                    <div>
                        <h2>Academic & Contact Details</h2>
                        <p>Course, year level, and an optional contact number.</p>
                    </div>
                </div>

                <div class="student-form-grid">
                    <div class="student-form-field">
                        <label for="course">Course</label>
                        <input
                            id="course"
                            type="text"
                            name="course"
                            value="<?php echo htmlspecialchars($student['course'] ?? ''); ?>"
                            placeholder="e.g. Information Technology"
                        >
                    </div>

                    <div class="student-form-field">
                        <label for="year-level">Year level</label>
                        <input
                            id="year-level"
                            type="number"
                            name="year_level"
                            min="1"
                            max="4"
                            value="<?php echo htmlspecialchars($student['year_level'] ?? ''); ?>"
                            placeholder="1–4"
                        >
                    </div>

                    <div class="student-form-field student-form-field-full">
                        <label for="contact-number">Contact number</label>
                        <input
                            id="contact-number"
                            type="tel"
                            name="contact_number"
                            value="<?php echo htmlspecialchars($student['contact_number'] ?? ''); ?>"
                            autocomplete="tel"
                            placeholder="Optional"
                        >
                    </div>
                </div>
            </section>

            <div class="student-form-footer">
                <p><span>*</span> Required fields</p>
                <div>
                    <a href="students.php" class="student-form-cancel">Cancel</a>
                    <button type="submit" class="student-form-save">Save Changes</button>
                </div>
            </div>
        </form>
    </div>

</body>
</html>