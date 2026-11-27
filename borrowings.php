<?php

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";
$sql = "UPDATE borrowings
        SET borrowing_status = 'Overdue',
            fine_amount = DATEDIFF(CURDATE(), due_date) * 5, fine_payment_status = 'Unpaid'
        WHERE due_date < CURDATE()
        AND return_date IS NULL";

$conn->query($sql);

// Get search and filter inputs
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

// Only allow these borrowing statuses
$allowed_statuses = ['Borrowed', 'Returned', 'Overdue'];

if (!in_array($status, $allowed_statuses)) {
    $status = '';
}

// Prepare the search query
$sql = "SELECT
            borrowings.borrowing_id,
            students.first_name,
            students.last_name,
            borrowings.borrow_date,
            borrowings.due_date,
            borrowings.return_date,
            borrowings.borrowing_status,
            borrowings.fine_amount,
            borrowings.fine_payment_status,
            borrowings.amount_paid,
            borrowings.payment_date,
            COUNT(borrowed.borrowed_id) AS total_books
        FROM borrowings
        JOIN students
            ON borrowings.student_id = students.student_id
        LEFT JOIN borrowed
            ON borrowings.borrowing_id = borrowed.borrowing_id
        WHERE
            (students.first_name LIKE ?
             OR students.last_name LIKE ?
             OR ? = '')
            AND (? = ''
             OR borrowings.borrowing_status = ?)
        GROUP BY borrowings.borrowing_id
        ORDER BY borrowings.borrowing_id DESC";

$stmt = $conn->prepare($sql);

$search_term = "%" . $search . "%";

$stmt->bind_param(
    "sssss",
    $search_term,
    $search_term,
    $search,
    $status,
    $status
);

$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Borrowing Records</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h1>Borrowing Management</h1>

    <form method="GET" action="borrowings.php">

    <input
        type="text"
        name="search"
        placeholder="Search student name..."
        value="<?php echo htmlspecialchars($search); ?>"
    >

    <select name="status">
        <option value="">All Statuses</option>

        <option value="Borrowed"
            <?php echo $status == 'Borrowed' ? 'selected' : ''; ?>>
            Borrowed
        </option>

        <option value="Returned"
            <?php echo $status == 'Returned' ? 'selected' : ''; ?>>
            Returned
        </option>

        <option value="Overdue"
            <?php echo $status == 'Overdue' ? 'selected' : ''; ?>>
            Overdue
        </option>
    </select>

    <button type="submit">Apply Filters</button>

    <a href="borrowings.php">Clear Filters</a>

</form>

<br>

    <nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="index.php">Book Inventory</a>
    <a href="students.php">Students</a>
    <a href="borrowings.php">Borrowings</a>
</nav>

    <a href="create_borrowing.php">Create New Borrowing</a>
<br><br>

    <div class="table-container">

    <table border="1" cellpadding="10">

        <tr>
            <th>Borrowing ID</th>
            <th>Student</th>
            <th>Borrow Date</th>
            <th>Due Date</th>
            <th>Return Date</th>
            <th>Total Books</th>
            <th>Status</th>
            <th>Fine</th>
            <th>Payment Status</th>
            <th>Amount Paid</th>
            <th>Payment Date</th>
            <th>Action</th>
        </tr>

        <?php
        if ($result && $result->num_rows > 0) {

            while ($row = $result->fetch_assoc()) {
        ?>

        <tr>
    <td><?php echo $row['borrowing_id']; ?></td>

    <td>
        <?php echo htmlspecialchars(
            $row['first_name'] . " " . $row['last_name']
        ); ?>
    </td>

    <td><?php echo $row['borrow_date']; ?></td>
    <td><?php echo $row['due_date']; ?></td>
    <td><?php echo $row['return_date'] ?? 'Not returned'; ?></td>
    <td><?php echo $row['total_books']; ?></td>
    <td>
    <span class="status-badge <?php echo strtolower($row['borrowing_status']); ?>">
        <?php echo htmlspecialchars($row['borrowing_status']); ?>
    </span>
</td>
    <td><?php echo $row['fine_amount']; ?></td>

    <td>
    <?php echo htmlspecialchars($row['fine_payment_status']); ?>
</td>

<td>
    ₱<?php echo number_format($row['amount_paid'], 2); ?>
</td>

<td>
    <?php echo $row['payment_date'] ?? 'Not Paid'; ?>
</td>

<td>

    <!-- Return Books Button -->
    <?php if ($row['borrowing_status'] != 'Returned') { ?>

        <form action="return_borrowing.php" method="POST"
              onsubmit="return confirm('Confirm that all books in this transaction have been returned?');">

            <input
                type="hidden"
                name="borrowing_id"
                value="<?php echo $row['borrowing_id']; ?>"
            >

            <button type="submit">Return Books</button>

        </form>

    <?php } else { ?>

        Already Returned

    <?php } ?>


    <!-- Mark as Paid Button -->
    <?php
    if (
        $row['return_date'] !== null &&
        $row['fine_amount'] > 0 &&
        $row['fine_payment_status'] == 'Unpaid'
    ) {
    ?>

        <form action="pay_fine.php" method="POST"
              onsubmit="return confirm('Confirm that this fine has been paid?');">

            <input
                type="hidden"
                name="borrowing_id"
                value="<?php echo $row['borrowing_id']; ?>"
            >

            <button type="submit">Mark as Paid</button>

        </form>

    <?php } ?>

</td>

</tr>

       </td>

        <?php
            }

        } else {
            echo "<tr><td colspan='12'>No borrowing records found.</td></tr>";
        }
        ?>

    </table>
</div>

    <br>

</body>
</html>