<?php

// Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";

$search = trim($_GET['search'] ?? '');

// Allowed records per page
$allowed_limits = [10, 25, 50];
$per_page = (int)($_GET['limit'] ?? 10);

if (!in_array($per_page, $allowed_limits, true)) {
    $per_page = 10;
}

// Current page
$page = max(1, (int)($_GET['page'] ?? 1));

$search_term = "%" . $search . "%";

// Count matching students
if ($search !== "") {

    $count_sql = "SELECT COUNT(*) AS total FROM students
                  WHERE first_name LIKE ?
                  OR last_name LIKE ?
                  OR student_number LIKE ?
                  OR course LIKE ?";

    $count_stmt = $conn->prepare($count_sql);

    $count_stmt->bind_param(
        "ssss",
        $search_term,
        $search_term,
        $search_term,
        $search_term
    );

} else {

    $count_sql = "SELECT COUNT(*) AS total FROM students";
    $count_stmt = $conn->prepare($count_sql);

}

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

// Retrieve students for the current page
if ($search !== "") {

    $sql = "SELECT * FROM students
            WHERE first_name LIKE ?
            OR last_name LIKE ?
            OR student_number LIKE ?
            OR course LIKE ?
            ORDER BY last_name ASC
            LIMIT ? OFFSET ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ssssii",
        $search_term,
        $search_term,
        $search_term,
        $search_term,
        $per_page,
        $offset
    );

} else {

    $sql = "SELECT * FROM students
            ORDER BY last_name ASC
            LIMIT ? OFFSET ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $per_page, $offset);

}

$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Management</title>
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

    <div class="students-page-header">
        <div>
            <p class="page-eyebrow">Directory</p>
            <h1>Student Management</h1>
            <p class="page-description">Manage registered students and review their borrowing activity.</p>
        </div>

        <a href="add_student.php" class="button-link add-student-button">
            + Add Student
        </a>
    </div>

    <form method="GET" action="students.php" class="students-search-card">
        <div class="student-search-field">
            <label for="student-search">Search students</label>
            <input
                id="student-search"
                type="search"
                name="search"
                placeholder="Name, student number, or course..."
                value="<?php echo htmlspecialchars($search); ?>"
            >
        </div>

        <div class="student-search-actions">
            <button type="submit" class="filter-submit">Search</button>
            <a href="students.php" class="filter-clear">Clear</a>
        </div>
    </form>

    <div class="students-results-heading">
        <div>
            <h2>Registered Students</h2>
            <p><?php echo $total_records; ?> student<?php echo $total_records == 1 ? "" : "s"; ?> found</p>
        </div>
    </div>

    <div class="table-container students-table-container">

    <table class="students-table">

        <thead>
            <tr>
                <th>Student</th>
                <th>Student Number</th>
                <th>Course & Year</th>
                <th>Contact</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>

        <?php
        if ($result && $result->num_rows > 0) {

            while ($row = $result->fetch_assoc()) {
        ?>

        <tr>
            <td data-label="Student">
                <div class="student-profile">
                    <span class="student-avatar">
                        <?php echo htmlspecialchars(
                            strtoupper(substr($row['first_name'], 0, 1) . substr($row['last_name'], 0, 1))
                        ); ?>
                    </span>
                    <div>
                        <strong class="student-name">
                            <?php echo htmlspecialchars(
                                $row['first_name'] . " " . $row['last_name']
                            ); ?>
                        </strong>
                        <span class="student-id">Student ID #<?php echo htmlspecialchars($row['student_id']); ?></span>
                    </div>
                </div>
            </td>
            <td data-label="Student Number">
                <span class="student-number"><?php echo htmlspecialchars($row['student_number']); ?></span>
            </td>
            <td data-label="Course & Year">
                <div class="student-course">
                    <strong><?php echo htmlspecialchars($row['course'] ?: 'Not specified'); ?></strong>
                    <span>
                        <?php echo $row['year_level'] !== null
                            ? "Year " . htmlspecialchars($row['year_level'])
                            : "Year not specified"; ?>
                    </span>
                </div>
            </td>
            <td data-label="Contact">
                <span class="student-contact">
                    <?php echo htmlspecialchars($row['contact_number'] ?: 'No contact number'); ?>
                </span>
            </td>
            <td data-label="Actions">
                <div class="student-actions">
                    <a class="student-action-button history-button"
                       href="student_history.php?id=<?php echo $row['student_id']; ?>">
                        View History
                    </a>
                    <a class="student-action-button edit-button"
                       href="edit_student.php?id=<?php echo $row['student_id']; ?>">
                        Edit
                    </a>

                    <form action="delete_student.php" method="POST"
                          onsubmit="return confirm('Delete <?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name'], ENT_QUOTES); ?>?');">

                        <?php csrf_field(); ?>
                        <input type="hidden" name="student_id"
                               value="<?php echo $row['student_id']; ?>">

                        <button type="submit" class="student-action-button delete-button">Delete</button>
                    </form>
                </div>
            </td>
        </tr>
        <?php
            }

        } else {
            echo "<tr><td colspan='5'><div class='empty-students'>No students found.</div></td></tr>";
        }
        ?>

        </tbody>
    </table>
</div>

    <?php

$start_record = $total_records > 0 ? $offset + 1 : 0;
$end_record = min($offset + $per_page, $total_records);

$base_params = [
    'limit' => $per_page
];

if ($search !== "") {
    $base_params['search'] = $search;
}

?>

<div class="pagination-container">

    <div class="pagination-info">
        Showing <?php echo $start_record; ?>
        to <?php echo $end_record; ?>
        of <?php echo $total_records; ?> students
    </div>

    <form method="GET" action="students.php">

        <?php if ($search !== "") { ?>
            <input type="hidden" name="search"
                   value="<?php echo htmlspecialchars($search); ?>">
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

            $previous_url = "students.php?" . http_build_query($previous_params);
        ?>

            <a href="<?php echo htmlspecialchars($previous_url); ?>">
                Previous
            </a>

        <?php
        } else {
        ?>

            <span class="disabled">Previous</span>

        <?php
        }

        // Page numbers
        for ($i = 1; $i <= $total_pages; $i++) {

            $page_params = array_merge($base_params, [
                'page' => $i
            ]);

            $page_url = "students.php?" . http_build_query($page_params);

            if ($i == $page) {
        ?>

                <span class="active"><?php echo $i; ?></span>

            <?php
            } else {
            ?>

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

            $next_url = "students.php?" . http_build_query($next_params);
            ?>

            <a href="<?php echo htmlspecialchars($next_url); ?>">
                Next
            </a>

        <?php
        } else {
        ?>

            <span class="disabled">Next</span>

        <?php } ?>

    </div>

</div>

    <br>
    <a href="index.php">Back to Book Inventory</a>

    <?php
$stmt->close();
?>

</body>
</html>