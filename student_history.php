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
                    SUM(borrowed.quantity) AS total_copies,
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
$history_records = [];
$total_copies = 0;
$active_borrowings = 0;
$total_fines = 0;

while ($history_row = $history_result->fetch_assoc()) {
    $history_records[] = $history_row;
    $total_copies += (int)$history_row["total_copies"];
    $total_fines += (float)$history_row["fine_amount"];

    if ($history_row["borrowing_status"] !== "Returned") {
        $active_borrowings++;
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Borrowing History</title>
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

<?php if (!$student) { ?>

    <div class="history-not-found">
        <span class="history-not-found-icon">?</span>
        <p class="page-eyebrow">Student Directory</p>
        <h1>Student not found</h1>
        <p>The student record may have been removed or the link may be incorrect.</p>
        <a href="students.php" class="button-link">Back to Students</a>
    </div>

<?php } else { ?>

    <div class="history-page-header">
        <div>
            <p class="page-eyebrow">Student Directory</p>
            <h1>Borrowing History</h1>
            <p class="page-description">Review this student's library transactions and return history.</p>
        </div>
        <a href="students.php" class="history-back-link">← Back to Students</a>
    </div>

    <section class="history-student-card">
        <span class="history-student-avatar">
            <?php echo htmlspecialchars(
                strtoupper(substr($student["first_name"], 0, 1) . substr($student["last_name"], 0, 1))
            ); ?>
        </span>
        <div class="history-student-details">
            <h2><?php echo htmlspecialchars($student["first_name"] . " " . $student["last_name"]); ?></h2>
            <span class="history-student-number">
                Student No. <?php echo htmlspecialchars($student["student_number"]); ?>
            </span>
            <div class="history-student-meta">
                <span><?php echo htmlspecialchars($student["course"] ?: "Course not specified"); ?></span>
                <span>
                    <?php echo $student["year_level"] !== null
                        ? "Year " . htmlspecialchars($student["year_level"])
                        : "Year not specified"; ?>
                </span>
                <?php if (!empty($student["contact_number"])): ?>
                    <span><?php echo htmlspecialchars($student["contact_number"]); ?></span>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="history-stats">
        <div class="history-stat-card">
            <span class="history-stat-label">Transactions</span>
            <strong><?php echo count($history_records); ?></strong>
            <span>recorded borrowings</span>
        </div>
        <div class="history-stat-card">
            <span class="history-stat-label">Copies Borrowed</span>
            <strong><?php echo $total_copies; ?></strong>
            <span>across all transactions</span>
        </div>
        <div class="history-stat-card">
            <span class="history-stat-label">Active Loans</span>
            <strong><?php echo $active_borrowings; ?></strong>
            <span>not yet returned</span>
        </div>
        <div class="history-stat-card">
            <span class="history-stat-label">Recorded Fines</span>
            <strong>₱<?php echo number_format($total_fines, 2); ?></strong>
            <span>across all transactions</span>
        </div>
    </section>

    <div class="history-results-heading">
        <div>
            <h2>Transaction History</h2>
            <p>Most recent borrowings are listed first.</p>
        </div>
    </div>

    <div class="table-container history-table-container">

        <table class="student-history-table">

            <thead>
                <tr>
                    <th>Transaction</th>
                    <th>Books</th>
                    <th>Borrowed</th>
                    <th>Due</th>
                    <th>Returned</th>
                    <th>Status</th>
                    <th>Fine</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($history_records) > 0) { ?>

                    <?php foreach ($history_records as $row) { ?>

                        <tr>

                            <td data-label="Transaction">
                                <span class="transaction-id">#<?php echo htmlspecialchars($row["borrowing_id"]); ?></span>
                            </td>

                            <td data-label="Books">
                                <div class="history-book-list">
                                    <span class="history-copy-count">
                                        <?php echo (int)$row["total_copies"]; ?>
                                        <?php echo (int)$row["total_copies"] === 1 ? "copy" : "copies"; ?>
                                    </span>
                                    <span><?php echo htmlspecialchars($row["books_borrowed"]); ?></span>
                                </div>
                            </td>

                            <td data-label="Borrowed">
                                <?php echo htmlspecialchars($row["borrow_date"]); ?>
                            </td>

                            <td data-label="Due">
                                <?php echo htmlspecialchars($row["due_date"]); ?>
                            </td>

                            <td data-label="Returned">
                                <?php echo $row["return_date"]
                                    ? htmlspecialchars($row["return_date"])
                                    : '<span class="history-not-returned">Not returned</span>'; ?>
                            </td>

                            <td data-label="Status">
                                <span class="status-badge <?php echo strtolower($row["borrowing_status"]); ?>">
                                    <?php echo htmlspecialchars($row["borrowing_status"]); ?>
                                </span>
                            </td>

                            <td data-label="Fine">
                                <strong class="history-fine">
                                    ₱<?php echo number_format((float)$row["fine_amount"], 2); ?>
                                </strong>
                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="7">
                            <div class="history-empty-state">
                                <strong>No borrowing history yet</strong>
                                <p>This student's borrowing transactions will appear here.</p>
                                <a href="create_borrowing.php" class="button-link">Create a Borrowing</a>
                            </div>
                        </td>
                    </tr>

                <?php } ?>

            </tbody>

        </table>

    </div>

<?php } ?>

</body>
</html>

<?php
$history_stmt->close();
?>