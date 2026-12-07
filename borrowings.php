<?php

// Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";

// Get search and filter inputs
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

// Only allow valid borrowing statuses
$allowed_statuses = ['Borrowed', 'Returned', 'Overdue'];

if (!in_array($status, $allowed_statuses, true)) {
    $status = '';
}

// Pagination settings
$allowed_limits = [10, 25, 50];
$per_page = (int)($_GET['limit'] ?? 10);

if (!in_array($per_page, $allowed_limits, true)) {
    $per_page = 10;
}

$page = max(1, (int)($_GET['page'] ?? 1));

$search_term = "%" . $search . "%";

// Count matching borrowing records
$count_sql = "SELECT COUNT(DISTINCT borrowings.borrowing_id) AS total
              FROM borrowings
              JOIN students
                  ON borrowings.student_id = students.student_id
              WHERE
                  (students.first_name LIKE ?
                   OR students.last_name LIKE ?
                   OR ? = '')
                  AND (? = ''
                   OR borrowings.borrowing_status = ?)";

$count_stmt = $conn->prepare($count_sql);

$count_stmt->bind_param(
    "sssss",
    $search_term,
    $search_term,
    $search,
    $status,
    $status
);

$count_stmt->execute();

$count_result = $count_stmt->get_result();
$total_records = (int)$count_result->fetch_assoc()['total'];

$count_stmt->close();

// Calculate pagination
$total_pages = max(1, (int)ceil($total_records / $per_page));

if ($page > $total_pages) {
    $page = $total_pages;
}

$offset = ($page - 1) * $per_page;

// Retrieve borrowing records for the current page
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
            COALESCE(SUM(borrowed.quantity), 0) AS total_books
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
        ORDER BY borrowings.borrowing_id DESC
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "sssssii",
    $search_term,
    $search_term,
    $search,
    $status,
    $status,
    $per_page,
    $offset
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

    <div class="borrowings-page-header">
        <div>
            <p class="page-eyebrow">Circulation</p>
            <h1>Borrowing Records</h1>
            <p class="page-description">Review transactions, returns, due dates, and fine payments.</p>
        </div>

        <a href="create_borrowing.php" class="button-link create-borrowing-button">
            + Create New Borrowing
        </a>
    </div>

    <form method="GET" action="borrowings.php" class="borrowings-filter-card">
        <div class="filter-search-field">
            <label for="borrowing-search">Search student</label>
            <input
                id="borrowing-search"
                type="search"
                name="search"
                placeholder="Name or student..."
                value="<?php echo htmlspecialchars($search); ?>"
            >
        </div>

        <div class="filter-status-field">
            <label for="borrowing-status">Status</label>
            <select id="borrowing-status" name="status">
                <option value="">All statuses</option>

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
        </div>

        <div class="filter-actions">
            <button type="submit" class="filter-submit">Apply Filters</button>
            <a href="borrowings.php" class="filter-clear">Clear</a>
        </div>
    </form>

    <div class="borrowings-results-heading">
        <div>
            <h2>Transactions</h2>
            <p><?php echo $total_records; ?> record<?php echo $total_records == 1 ? "" : "s"; ?> found</p>
        </div>
    </div>

    <div class="table-container borrowing-table-container">

    <table class="borrowings-table">

        <thead>
            <tr>
                <th>Transaction</th>
                <th>Student</th>
                <th>Borrowing Details</th>
                <th>Status</th>
                <th>Fine & Payment</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>

        <?php
        if ($result && $result->num_rows > 0) {

            while ($row = $result->fetch_assoc()) {
        ?>

        <tr>
            <td data-label="Transaction">
                <span class="transaction-id">#<?php echo htmlspecialchars($row['borrowing_id']); ?></span>
            </td>

            <td data-label="Student">
                <strong class="student-name">
                    <?php echo htmlspecialchars(
                        $row['first_name'] . " " . $row['last_name']
                    ); ?>
                </strong>
            </td>

            <td data-label="Details">
                <div class="borrowing-detail-list">
                    <span><strong><?php echo htmlspecialchars($row['total_books']); ?></strong> <?php echo $row['total_books'] == 1 ? "copy" : "copies"; ?></span>
                    <span>Borrowed: <strong><?php echo htmlspecialchars($row['borrow_date']); ?></strong></span>
                    <span>Due: <strong><?php echo htmlspecialchars($row['due_date']); ?></strong></span>
                    <span>Returned: <strong><?php echo $row['return_date'] ?? "Not returned"; ?></strong></span>
                </div>
            </td>

            <td data-label="Status">
                <span class="status-badge <?php echo strtolower($row['borrowing_status']); ?>">
                    <?php echo htmlspecialchars($row['borrowing_status']); ?>
                </span>
            </td>

            <td data-label="Fine & Payment">
                <div class="fine-summary">
                    <span class="fine-amount">₱<?php echo number_format((float)$row['fine_amount'], 2); ?></span>
                    <span class="payment-badge <?php echo strtolower($row['fine_payment_status']); ?>">
                        <?php echo htmlspecialchars($row['fine_payment_status']); ?>
                    </span>
                    <small>
                        <?php if ($row['payment_date']): ?>
                            Paid ₱<?php echo number_format((float)$row['amount_paid'], 2); ?><br>
                            on <?php echo htmlspecialchars($row['payment_date']); ?>
                        <?php else: ?>
                            No payment recorded
                        <?php endif; ?>
                    </small>
                </div>
            </td>

            <td data-label="Actions">
                <div class="borrowing-actions">

    <!-- Return Books Button -->
    <?php if ($row['borrowing_status'] != 'Returned') { ?>

        <form action="return_borrowing.php" method="POST"
              onsubmit="return confirm('Confirm that all books in this transaction have been returned?');">

            <?php csrf_field(); ?>
            <input
                type="hidden"
                name="borrowing_id"
                value="<?php echo $row['borrowing_id']; ?>"
            >

            <button type="submit" class="table-action-button return-button">Return Books</button>

        </form>

    <?php } else { ?>

        <span class="completed-action">Returned</span>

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

            <?php csrf_field(); ?>
            <input
                type="hidden"
                name="borrowing_id"
                value="<?php echo $row['borrowing_id']; ?>"
            >

            <button type="submit" class="table-action-button pay-button">Mark as Paid</button>

        </form>

    <?php } ?>

                </div>
            </td>
        </tr>

        <?php
            }

        } else {
            echo "<tr><td colspan='6'><div class='empty-borrowings'>No borrowing records found.</div></td></tr>";
        }
        ?>

        </tbody>
    </table>
</div>

<?php

$start_record = $total_records > 0 ? $offset + 1 : 0;
$end_record = min($offset + $per_page, $total_records);

// Preserve search and status filters
$base_params = [
    'limit' => $per_page
];

if ($search !== '') {
    $base_params['search'] = $search;
}

if ($status !== '') {
    $base_params['status'] = $status;
}

?>

<div class="pagination-container">

    <div class="pagination-info">
        Showing <?php echo $start_record; ?>
        to <?php echo $end_record; ?>
        of <?php echo $total_records; ?> borrowing records
    </div>

    <form method="GET" action="borrowings.php">

        <?php if ($search !== '') { ?>
            <input type="hidden" name="search"
                   value="<?php echo htmlspecialchars($search); ?>">
        <?php } ?>

        <?php if ($status !== '') { ?>
            <input type="hidden" name="status"
                   value="<?php echo htmlspecialchars($status); ?>">
        <?php } ?>

        <label for="limit">Show:</label>

        <select name="limit" id="limit"
                onchange="this.form.submit()">

            <option value="10" <?php echo $per_page == 10 ? 'selected' : ''; ?>>
                10
            </option>

            <option value="25" <?php echo $per_page == 25 ? 'selected' : ''; ?>>
                25
            </option>

            <option value="50" <?php echo $per_page == 50 ? 'selected' : ''; ?>>
                50
            </option>

        </select>

        <span>per page</span>

    </form>

    <div class="pagination">

        <?php
        // Previous button
        if ($page > 1) {

            $previous_params = array_merge($base_params, [
                'page' => $page - 1
            ]);

            $previous_url = "borrowings.php?" . http_build_query($previous_params);
        ?>

            <a href="<?php echo htmlspecialchars($previous_url); ?>">
                Previous
            </a>

        <?php } else { ?>

            <span class="disabled">Previous</span>

        <?php }

        // Page numbers
        for ($i = 1; $i <= $total_pages; $i++) {

            $page_params = array_merge($base_params, [
                'page' => $i
            ]);

            $page_url = "borrowings.php?" . http_build_query($page_params);

            if ($i == $page) {
        ?>

                <span class="active"><?php echo $i; ?></span>

            <?php } else { ?>

                <a href="<?php echo htmlspecialchars($page_url); ?>">
                    <?php echo $i; ?>
                </a>

            <?php
            }
        }

        // Next button
        if ($page < $total_pages) {

            $next_params = array_merge($base_params, [
                'page' => $page + 1
            ]);

            $next_url = "borrowings.php?" . http_build_query($next_params);
        ?>

            <a href="<?php echo htmlspecialchars($next_url); ?>">
                Next
            </a>

        <?php } else { ?>

            <span class="disabled">Next</span>

        <?php } ?>

    </div>

</div>

    <br>

    <?php
$stmt->close();
?>

</body>
</html>