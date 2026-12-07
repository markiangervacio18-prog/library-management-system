<?php

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";
csrf_abort_if_invalid();

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $first_name = trim($_POST["first_name"]);
    $last_name = trim($_POST["last_name"]);
    $student_number = trim($_POST["student_number"]);
    $course = trim($_POST["course"]);
    $year_level_input = trim($_POST["year_level"] ?? "");
    $contact_number = trim($_POST["contact_number"]);

    if ($first_name == "" || $last_name == "" || $student_number == "") {

        $message = "Please fill in all required fields.";

    } elseif (
        $year_level_input !== "" &&
        (
            filter_var($year_level_input, FILTER_VALIDATE_INT) === false ||
            (int)$year_level_input < 1 ||
            (int)$year_level_input > 4
        )
    ) {

        $message = "Year level must be between 1 and 4.";

    } else {

        $year_level = $year_level_input === "" ? null : (int)$year_level_input;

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
            <h1>Add Student</h1>
            <p class="page-description">Register a student to manage their library borrowing activity.</p>
        </div>
        <a href="students.php" class="history-back-link">← Back to Students</a>
    </div>

    <div class="edit-student-layout">
        <aside class="add-student-guidance">
            <span class="add-student-guidance-icon">+</span>
            <p class="page-eyebrow">New Record</p>
            <h2>Student Registration</h2>
            <p class="guidance-description">
                Add accurate student information so borrowing records can be linked to the right person.
            </p>

            <div class="edit-profile-divider"></div>

            <div class="guidance-tip">
                <strong>Before you save</strong>
                <span>First name, last name, and student number are required.</span>
            </div>
            <div class="guidance-tip">
                <strong>Unique student number</strong>
                <span>Each student must have their own student number.</span>
            </div>
            <div class="guidance-tip">
                <strong>Optional details</strong>
                <span>Course, year level, and contact number can be added if available.</span>
            </div>
        </aside>

        <form method="POST" class="edit-student-form">
            <?php csrf_field(); ?>

            <?php if ($message !== ""): ?>
                <?php $message_is_success = strpos($message, "successfully") !== false; ?>
                <div class="student-form-message <?php echo $message_is_success ? "success" : "error"; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <section class="student-form-section">
                <div class="student-form-section-heading">
                    <span class="student-form-section-icon">01</span>
                    <div>
                        <h2>Personal Information</h2>
                        <p>Enter the student's name and identification number.</p>
                    </div>
                </div>

                <div class="student-form-grid">
                    <div class="student-form-field">
                        <label for="first-name">First name <span>*</span></label>
                        <input
                            id="first-name"
                            type="text"
                            name="first_name"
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
                        <p>These details are optional and can help identify the student.</p>
                    </div>
                </div>

                <div class="student-form-grid">
                    <div class="student-form-field">
                        <label for="course">Course</label>
                        <input
                            id="course"
                            type="text"
                            name="course"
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
                            placeholder="1–4"
                        >
                    </div>

                    <div class="student-form-field student-form-field-full">
                        <label for="contact-number">Contact number</label>
                        <input
                            id="contact-number"
                            type="tel"
                            name="contact_number"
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
                    <button type="submit" class="student-form-save">Register Student</button>
                </div>
            </div>
        </form>
    </div>

</body>
</html>