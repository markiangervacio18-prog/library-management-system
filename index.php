<?php

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";

// Get the search input
$search = trim($_GET['search'] ?? '');

// Check if the user entered something
if ($search != "") {

    $sql = "SELECT * FROM books
            WHERE title LIKE ?
            OR author LIKE ?
            OR isbn LIKE ?
            ORDER BY title ASC";

    $stmt = $conn->prepare($sql);

    $search_term = "%" . $search . "%";

    $stmt->bind_param(
        "sss",
        $search_term,
        $search_term,
        $search_term
    );

    $stmt->execute();

    $result = $stmt->get_result();

} else {

    // Display all books if search is empty
    $sql = "SELECT * FROM books ORDER BY title ASC";

    $result = $conn->query($sql);
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Library Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

 <h1>Library Management System</h1>

<nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="index.php">Book Inventory</a>
    <a href="students.php">Students</a>
    <a href="borrowings.php">Borrowings</a>
</nav>

<h2>Book Inventory</h2>

<form method="GET" action="index.php">

    <input
        type="text"
        name="search"
        placeholder="Search title, author, or ISBN..."
        value="<?php echo htmlspecialchars($search); ?>"
    >

    <button type="submit">Search</button>

    <a href="index.php">Clear Search</a>

</form>

<br>

<a href="add_book.php" class="button-link">+ Add New Book</a>

<br><br>

<div class="table-container">
    <table>
    <tr>
        <th>Book ID</th>
        <th>Title</th>
        <th>Author</th>
        <th>Publisher</th>
        <th>ISBN</th>
        <th>Category</th>
        <th>Publication Year</th>
        <th>Total Copies</th>
        <th>Available Copies</th>
        <th>Borrowed Copies</th>
        <th>Availability</th>
        <th>Action</th>
    </tr>

    <?php
    if ($result && $result->num_rows > 0) {

        while ($row = $result->fetch_assoc()) {

            $borrowed_copies =
                $row['total_copies'] - $row['available_copies'];

            if ($row['available_copies'] == 0) {
                $status = "Out of Stock";
            } elseif ($row['available_copies'] <= 2) {
                $status = "Low Stock";
            } else {
                $status = "Available";
            }
    ?>

    <tr>
        <td><?php echo htmlspecialchars($row['book_id']); ?></td>
        <td><?php echo htmlspecialchars($row['title']); ?></td>
        <td><?php echo htmlspecialchars($row['author']); ?></td>
        <td><?php echo htmlspecialchars($row['publisher'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($row['isbn'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($row['category'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($row['publication_year'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($row['total_copies']); ?></td>
        <td><?php echo htmlspecialchars($row['available_copies']); ?></td>
        <td><?php echo htmlspecialchars($borrowed_copies); ?></td>
        <td><?php echo htmlspecialchars($status); ?></td>

        <td>
            <a href="edit_book.php?id=<?php echo $row['book_id']; ?>">
                Edit
            </a>

            <form action="delete_book.php" method="POST"
                  onsubmit="return confirm('Are you sure you want to delete this book?');">

                <input type="hidden" name="book_id"
                       value="<?php echo $row['book_id']; ?>">

                <button type="submit">Delete</button>
            </form>
        </td>
    </tr>

    <?php
        }

    } else {
        echo "<tr><td colspan='12'>No books found.</td></tr>";
    }
    ?>   

    </table>
</div>

</body>
</html>