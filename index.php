<?php

// Redirect if not logged in
require_once "auth_check.php";
require_once "db.php";

// Get search input
$search = trim($_GET['search'] ?? '');

// Get selected records per page
$allowed_limits = [10, 25, 50];
$per_page = (int)($_GET['limit'] ?? 10);

if (!in_array($per_page, $allowed_limits, true)) {
    $per_page = 10;
}

// Get current page
$page = max(1, (int)($_GET['page'] ?? 1));

// Prepare search condition
$search_term = "%" . $search . "%";

// Count matching books
if ($search !== "") {

    $count_sql = "SELECT COUNT(*) AS total
                  FROM books
                  WHERE title LIKE ?
                  OR author LIKE ?
                  OR isbn LIKE ?";

    $count_stmt = $conn->prepare($count_sql);

    $count_stmt->bind_param(
        "sss",
        $search_term,
        $search_term,
        $search_term
    );

} else {

    $count_sql = "SELECT COUNT(*) AS total FROM books";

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

// Get books for the current page
if ($search !== "") {

    $sql = "SELECT * FROM books
            WHERE title LIKE ?
            OR author LIKE ?
            OR isbn LIKE ?
            ORDER BY title ASC
            LIMIT ? OFFSET ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "sssii",
        $search_term,
        $search_term,
        $search_term,
        $per_page,
        $offset
    );

} else {

    $sql = "SELECT * FROM books
            ORDER BY title ASC
            LIMIT ? OFFSET ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ii",
        $per_page,
        $offset
    );
}

$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html>
<head>
    <title>Library Management System</title>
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

<div class="inventory-page-header">
    <div>
        <p class="page-eyebrow">Catalog</p>
        <h1>Book Inventory</h1>
        <p class="page-description">Manage titles, monitor stock, and update the library collection.</p>
    </div>
    <a href="add_book.php" class="button-link add-book-button">+ Add New Book</a>
</div>

<form method="GET" action="index.php" class="inventory-search-card">
    <div class="inventory-search-field">
        <label for="book-inventory-search">Search books</label>
        <input
            id="book-inventory-search"
            type="search"
            name="search"
            placeholder="Title, author, or ISBN..."
            value="<?php echo htmlspecialchars($search); ?>"
        >
    </div>
    <div class="inventory-search-actions">
        <button type="submit" class="filter-submit">Search</button>
        <a href="index.php" class="filter-clear">Clear</a>
    </div>
</form>

<div class="inventory-results-heading">
    <div>
        <h2>Collection</h2>
        <p><?php echo $total_records; ?> title<?php echo $total_records == 1 ? "" : "s"; ?> found</p>
    </div>
</div>

<div class="table-container inventory-table-container">
    <table class="inventory-table">
        <thead>
            <tr>
                <th>Book</th>
                <th>Publication Details</th>
                <th>Copies</th>
                <th>Stock Level</th>
                <th>Availability</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>

    <?php
    if ($result && $result->num_rows > 0) {

        while ($row = $result->fetch_assoc()) {

            $borrowed_copies =
                $row['total_copies'] - $row['available_copies'];
            $availability_percent = $row['total_copies'] > 0
                ? (int)round(($row['available_copies'] / $row['total_copies']) * 100)
                : 0;

            if ($row['available_copies'] == 0) {
                $status = "Out of Stock";
            } elseif ($row['available_copies'] <= 2) {
                $status = "Low Stock";
            } else {
                $status = "Available";
            }
    ?>

    <tr>
        <td data-label="Book">
            <div class="inventory-book-identity">
                <span class="inventory-book-icon">B</span>
                <div>
                    <strong><?php echo htmlspecialchars($row['title']); ?></strong>
                    <span><?php echo htmlspecialchars($row['author']); ?></span>
                    <small>Book ID #<?php echo htmlspecialchars($row['book_id']); ?></small>
                </div>
            </div>
        </td>
        <td data-label="Publication Details">
            <div class="inventory-publication-details">
                <?php if (!empty($row['publisher'])): ?>
                    <span><?php echo htmlspecialchars($row['publisher']); ?></span>
                <?php endif; ?>
                <?php if (!empty($row['isbn'])): ?>
                    <span>ISBN: <?php echo htmlspecialchars($row['isbn']); ?></span>
                <?php endif; ?>
                <div class="inventory-book-tags">
                    <?php if (!empty($row['category'])): ?>
                        <span class="inventory-tag"><?php echo htmlspecialchars($row['category']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($row['publication_year'])): ?>
                        <span class="inventory-tag"><?php echo htmlspecialchars($row['publication_year']); ?></span>
                    <?php endif; ?>
                    <?php if (empty($row['publisher']) && empty($row['isbn']) && empty($row['category']) && empty($row['publication_year'])): ?>
                        <span class="inventory-muted">No publication details</span>
                    <?php endif; ?>
                </div>
            </div>
        </td>
        <td data-label="Copies">
            <div class="inventory-copy-counts">
                <span><strong><?php echo htmlspecialchars($row['total_copies']); ?></strong> total</span>
                <span><strong><?php echo htmlspecialchars($row['available_copies']); ?></strong> available</span>
                <span><strong><?php echo htmlspecialchars($borrowed_copies); ?></strong> borrowed</span>
            </div>
        </td>
        <td data-label="Stock Level">
            <div class="inventory-stock-level">
                <div class="inventory-stock-track">
                    <span class="<?php echo $availability_percent <= 25 ? "low" : ""; ?>"
                          style="width: <?php echo $availability_percent; ?>%;"></span>
                </div>
                <small><?php echo $availability_percent; ?>% available</small>
            </div>
        </td>
        <td data-label="Availability">
            <span class="inventory-status-badge <?php echo strtolower(str_replace(" ", "-", $status)); ?>">
                <?php echo htmlspecialchars($status); ?>
            </span>
        </td>
        <td data-label="Actions">
            <div class="inventory-actions">
                <a class="inventory-action-button inventory-edit-button"
                   href="edit_book.php?id=<?php echo $row['book_id']; ?>">
                    Edit
                </a>

                <form action="delete_book.php" method="POST"
                      onsubmit="return confirm('Delete the book &quot;<?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?>&quot;?');">

                    <?php csrf_field(); ?>
                    <input type="hidden" name="book_id"
                           value="<?php echo $row['book_id']; ?>">

                    <button type="submit" class="inventory-action-button inventory-delete-button">Delete</button>
                </form>
            </div>
        </td>
    </tr>

    <?php
        }

    } else {
        echo "<tr><td colspan='6'><div class='empty-inventory'>No books found. Try a different search or add a new title.</div></td></tr>";
    }
    ?>

        </tbody>
    </table>
</div>

<!-- PAGINATION -->
<div class="pagination-container">

    <div class="pagination-info">

        <?php
        $start_record = $total_records > 0
            ? $offset + 1
            : 0;

        $end_record = min($offset + $per_page, $total_records);
        ?>

        Showing <?php echo $start_record; ?>
        to <?php echo $end_record; ?>
        of <?php echo $total_records; ?> books

    </div>

    <form method="GET" action="index.php">

        <input
            type="hidden"
            name="search"
            value="<?php echo htmlspecialchars($search); ?>"
        >

        <label for="limit">Show:</label>

        <select name="limit" id="limit" onchange="this.form.submit()">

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

        <?php if ($page > 1): ?>

            <a href="?page=<?php echo $page - 1; ?>&limit=<?php echo $per_page; ?>&search=<?php echo urlencode($search); ?>">
                Previous
            </a>

        <?php else: ?>

            <span class="disabled">Previous</span>

        <?php endif; ?>


        <?php for ($i = 1; $i <= $total_pages; $i++): ?>

            <?php if ($i == $page): ?>

                <span class="active">
                    <?php echo $i; ?>
                </span>

            <?php else: ?>

                <a href="?page=<?php echo $i; ?>&limit=<?php echo $per_page; ?>&search=<?php echo urlencode($search); ?>">
                    <?php echo $i; ?>
                </a>

            <?php endif; ?>

        <?php endfor; ?>


        <?php if ($page < $total_pages): ?>

            <a href="?page=<?php echo $page + 1; ?>&limit=<?php echo $per_page; ?>&search=<?php echo urlencode($search); ?>">
                Next
            </a>

        <?php else: ?>

            <span class="disabled">Next</span>

        <?php endif; ?>

    </div>

</div>

<?php
$stmt->close();
?>

</body>
</html>