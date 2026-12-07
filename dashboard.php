<?php

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";

// Count book titles
$books = $conn->query(
    "SELECT COUNT(*) AS total FROM books"
);
$total_books = $books->fetch_assoc()["total"];

// Count all physical copies
$copies = $conn->query(
    "SELECT COALESCE(SUM(total_copies), 0) AS total FROM books"
);
$total_copies = $copies->fetch_assoc()["total"];

// Count available copies
$available = $conn->query(
    "SELECT COALESCE(SUM(available_copies), 0) AS total FROM books"
);
$available_copies = $available->fetch_assoc()["total"];

// Count registered students
$students = $conn->query(
    "SELECT COUNT(*) AS total FROM students"
);
$total_students = $students->fetch_assoc()["total"];

// Count active borrowings
$borrowings = $conn->query(
    "SELECT COUNT(*) AS total
     FROM borrowings
     WHERE return_date IS NULL
     AND borrowing_status IN ('Borrowed', 'Overdue')"
);
$active_borrowings = $borrowings->fetch_assoc()["total"];

// Count overdue transactions
$overdue = $conn->query(
    "SELECT COUNT(*) AS total
     FROM borrowings
     WHERE return_date IS NULL
     AND due_date < CURDATE()"
);
$total_overdue = $overdue->fetch_assoc()["total"];

?>

<!DOCTYPE html>
<html>
<head>
    <title>Library Dashboard</title>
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
        <a href="logout.php">Logout</a>
    </nav>

    <header class="dashboard-page-header">
        <div>
            <p class="page-eyebrow">Library Overview</p>
            <h1>Dashboard</h1>
            <p class="page-description">A quick view of your collection, students, and current borrowing activity.</p>
        </div>
        <a href="create_borrowing.php" class="button-link dashboard-primary-action">
            + Create Borrowing
        </a>
    </header>

    <section class="dashboard-section">
        <div class="dashboard-section-heading">
            <div>
                <h2>At a glance</h2>
                <p>Current library totals and circulation status.</p>
            </div>
        </div>

        <div class="dashboard-cards">
            <article class="dashboard-card blue">
                <div class="dashboard-card-heading">
                    <span class="dashboard-icon">BK</span>
                    <span class="dashboard-card-label">Collection</span>
                </div>
                <h3>Total Book Titles</h3>
                <p><?php echo number_format((int)$total_books); ?></p>
                <span class="dashboard-card-footnote">Unique titles in the catalog</span>
            </article>

            <article class="dashboard-card green">
                <div class="dashboard-card-heading">
                    <span class="dashboard-icon">CP</span>
                    <span class="dashboard-card-label">Inventory</span>
                </div>
                <h3>Total Physical Copies</h3>
                <p><?php echo number_format((int)$total_copies); ?></p>
                <span class="dashboard-card-footnote">Copies owned by the library</span>
            </article>

            <article class="dashboard-card teal">
                <div class="dashboard-card-heading">
                    <span class="dashboard-icon">AV</span>
                    <span class="dashboard-card-label">In stock</span>
                </div>
                <h3>Available Copies</h3>
                <p><?php echo number_format((int)$available_copies); ?></p>
                <span class="dashboard-card-footnote">Ready to be borrowed</span>
            </article>

            <article class="dashboard-card purple">
                <div class="dashboard-card-heading">
                    <span class="dashboard-icon">ST</span>
                    <span class="dashboard-card-label">Community</span>
                </div>
                <h3>Registered Students</h3>
                <p><?php echo number_format((int)$total_students); ?></p>
                <span class="dashboard-card-footnote">Students registered in the system</span>
            </article>

            <article class="dashboard-card orange">
                <div class="dashboard-card-heading">
                    <span class="dashboard-icon">BR</span>
                    <span class="dashboard-card-label">On loan</span>
                </div>
                <h3>Active Borrowings</h3>
                <p><?php echo number_format((int)$active_borrowings); ?></p>
                <span class="dashboard-card-footnote">Transactions not yet returned</span>
            </article>

            <article class="dashboard-card red">
                <div class="dashboard-card-heading">
                    <span class="dashboard-icon">OD</span>
                    <span class="dashboard-card-label">
                        <?php echo (int)$total_overdue > 0 ? "Needs attention" : "On track"; ?>
                    </span>
                </div>
                <h3>Overdue Transactions</h3>
                <p><?php echo number_format((int)$total_overdue); ?></p>
                <span class="dashboard-card-footnote">
                    <?php echo (int)$total_overdue > 0
                        ? "Please review overdue items"
                        : "No overdue transactions"; ?>
                </span>
            </article>
        </div>
    </section>

    <section class="dashboard-quick-section">
        <div class="dashboard-section-heading">
            <div>
                <h2>Quick actions</h2>
                <p>Jump directly to a common library task.</p>
            </div>
        </div>

        <div class="dashboard-quick-links">
            <a href="index.php" class="dashboard-quick-link">
                <span class="quick-link-icon">01</span>
                <span>
                    <strong>Manage books</strong>
                    <small>Search the catalog and update inventory</small>
                </span>
                <span class="quick-link-arrow">→</span>
            </a>

            <a href="students.php" class="dashboard-quick-link">
                <span class="quick-link-icon">02</span>
                <span>
                    <strong>Manage students</strong>
                    <small>View student records and borrowing history</small>
                </span>
                <span class="quick-link-arrow">→</span>
            </a>

            <a href="borrowings.php" class="dashboard-quick-link">
                <span class="quick-link-icon">03</span>
                <span>
                    <strong>Review borrowings</strong>
                    <small>Manage returns, due dates, and fine payments</small>
                </span>
                <span class="quick-link-arrow">→</span>
            </a>
        </div>
    </section>

</body>
</html>