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

    <h1>Library Management System</h1>
    
    <nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="index.php">Book Inventory</a>
    <a href="students.php">Students</a>
    <a href="borrowings.php">Borrowings</a>
    <a href="logout.php">Logout</a>
</nav>

    <h2>Dashboard</h2>

<h3>Library Overview</h3>

<div class="dashboard-cards">

    <div class="dashboard-card blue">
        <h3>Total Book Titles</h3>
        <p><?php echo $total_books; ?></p>
    </div>

    <div class="dashboard-card green">
        <h3>Total Physical Copies</h3>
        <p><?php echo $total_copies; ?></p>
    </div>

    <div class="dashboard-card teal">
        <h3>Available Copies</h3>
        <p><?php echo $available_copies; ?></p>
    </div>

    <div class="dashboard-card purple">
        <h3>Registered Students</h3>
        <p><?php echo $total_students; ?></p>
    </div>

    <div class="dashboard-card orange">
        <h3>Active Borrowings</h3>
        <p><?php echo $active_borrowings; ?></p>
    </div>

    <div class="dashboard-card red">
        <h3>Overdue Transactions</h3>
        <p><?php echo $total_overdue; ?></p>
    </div>

<div class="dashboard-cards">

    <hr>

</body>
</html>