<?php

require_once "auth_check.php";
require_once "db.php";

// Get the student ID from the URL
$student_id = (int)($_GET["id"] ?? 0);

// Find the student
$student_sql = "SELECT * FROM students WHERE student_id = ?";

$student_stmt = $conn->prepare($student_sql);
$student_stmt->bind_param("i", $student_id);
$student_stmt->execute();

$student_result = $student_stmt->get_result();
$student = $student_result->fetch_assoc();

$student_stmt->close();

// Get the student's borrowing history
$history_sql = "SELECT
                    borrowings.borrowing_id,
                    borrowings.borrow_date,
                    borrowings.due_date,
                    borrowings.return_date,
                    borrowings.borrowing_status,
                    borrowings.fine_amount,
                    GROUP_CONCAT(
                        CONCAT(books.title, ' (Quantity: ', borrowed.quantity, ')')
                        SEPARATOR ', '
                    ) AS books_borrowed
                FROM borrowings
                JOIN borrowed
                    ON borrowings.borrowing_id = borrowed.borrowing_id
                JOIN books
                    ON borrowed.book_id = books.book_id
                WHERE borrowings.student_id = ?
                GROUP BY borrowings.borrowing_id
                ORDER BY borrowings.borrowing_id DESC";

// Prepare and execute the history query
$history_stmt = $conn->prepare($history_sql);
$history_stmt->bind_param("i", $student_id);
$history_stmt->execute();

$history_result = $history_stmt->get_result();

?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Borrowing History</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<h1>Library Management System</h1>

<nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="index.php">Book Inventory</a>
    <a href="students.php">Students</a>
    <a href="borrowings.php">Borrowings</a>
    <a href="logout.php">Logout</a>
</nav>

<?php if (!$student) { ?>

    <h2>Student Not Found</h2>
    <p>The student record does not exist.</p>
    <a href="students.php">Back to Students</a>

<?php } else { ?>

    <h2>Borrowing History</h2>

    <div class="form-card">

        <h3>
            <?php
            echo htmlspecialchars(
                $student["first_name"] . " " . $student["last_name"]
            );
            ?>
        </h3>

        <p>
            Student Number:
            <?php echo htmlspecialchars($student["student_number"]); ?>
        </p>

        <p>
            Course:
            <?php echo htmlspecialchars($student["course"] ?? ""); ?>
        </p>

        <p>
            Year Level:
            <?php echo htmlspecialchars($student["year_level"] ?? ""); ?>
        </p>

    </div>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>Borrowing ID</th>
                    <th>Books Borrowed</th>
                    <th>Borrow Date</th>
                    <th>Due Date</th>
                    <th>Return Date</th>
                    <th>Status</th>
                    <th>Fine</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($history_result->num_rows > 0) { ?>

                    <?php while ($row = $history_result->fetch_assoc()) { ?>

                        <tr>

                            <td>
                                <?php echo $row["borrowing_id"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["books_borrowed"]); ?>
                            </td>

                            <td>
                                <?php echo $row["borrow_date"]; ?>
                            </td>

                            <td>
                                <?php echo $row["due_date"]; ?>
                            </td>

                            <td>
                                <?php echo $row["return_date"] ?? "Not returned"; ?>
                            </td>

                            <td>
                                <span class="status-badge <?php echo strtolower($row["borrowing_status"]); ?>">
                                    <?php echo htmlspecialchars($row["borrowing_status"]); ?>
                                </span>
                            </td>

                            <td>
                                ₱<?php echo number_format($row["fine_amount"], 2); ?>
                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="7">
                            This student has no borrowing history yet.
                        </td>
                    </tr>

                <?php } ?>

            </tbody>

        </table>

    </div>

<?php } ?>

<br>

<a href="students.php">← Back to Students</a>

</body>
</html>

<?php
$history_stmt->close();
?>