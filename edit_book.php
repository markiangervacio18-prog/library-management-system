<?php

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";

// Get the book ID from the URL
$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($id <= 0) {
    die("Invalid book ID.");
}

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = trim($_POST["title"]);
    $author = trim($_POST["author"]);
    $publisher = trim($_POST["publisher"]);
    $isbn = trim($_POST["isbn"]);
    $category = trim($_POST["category"]);
    $year = trim($_POST["publication_year"]);
    $total_copies = (int)$_POST["total_copies"];

    // Convert empty optional values to NULL
    $isbn = ($isbn == "") ? null : $isbn;
    $year = ($year == "") ? null : $year;

    if ($title == "" || $author == "") {
        die("Title and author are required.");
    }

    // Get the current inventory
    $check = $conn->prepare(
    "SELECT total_copies, available_copies
     FROM books
     WHERE book_id = ?"
    );

    $check->bind_param("i", $id);
    $check->execute();

    $check->bind_result($old_total, $old_available);
    $check->fetch();

    $check->close();

     // Calculate currently borrowed copies
    $borrowed_copies = $old_total - $old_available;

     // Calculate new available copies
    $new_available = $total_copies - $borrowed_copies;

    if ($total_copies < 1) {

    $message = "Total copies must be at least 1.";

} elseif ($total_copies < $borrowed_copies) {

    $message = "Total copies cannot be less than borrowed copies.";

} else {

    // Execute your existing UPDATE statement here.
}

    // Update the existing book
    $sql = "UPDATE books
        SET title = ?,
            author = ?,
            publisher = ?,
            isbn = ?,
            category = ?,
            publication_year = ?,
            total_copies = ?,
            available_copies = ?
        WHERE book_id = ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ssssssiii",
        $title,
        $author,
        $publisher,
        $isbn,
        $category,
        $publication_year,
        $total_copies,
        $new_available,
        $id
    );

    if ($stmt->execute()) {
        header("Location: index.php");
        exit();
    } else {
        echo "Error updating book: " . $stmt->error;
    }

    $stmt->close();
}

// Retrieve the existing book information
$sql = "SELECT * FROM books WHERE book_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$book = $result->fetch_assoc();

if (!$book) {
    die("Book not found.");
}

$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Book</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h1>Edit Book Information</h1>

    <form method="POST">

        <label>Book Title:</label><br>
        <input type="text" name="title"
        value="<?php echo htmlspecialchars($book['title']); ?>" required>
        <br><br>

        <label>Author:</label><br>
        <input type="text" name="author"
        value="<?php echo htmlspecialchars($book['author']); ?>" required>
        <br><br>

        <label>Publisher:</label><br>
        <input type="text" name="publisher"
        value="<?php echo htmlspecialchars($book['publisher'] ?? ''); ?>">
        <br><br>

        <label>ISBN:</label><br>
        <input type="text" name="isbn"
        value="<?php echo htmlspecialchars($book['isbn'] ?? ''); ?>">
        <br><br>

        <label>Category:</label><br>
        <input type="text" name="category"
        value="<?php echo htmlspecialchars($book['category'] ?? ''); ?>">
        <br><br>

        <label>Publication Year:</label><br>
        <input type="number" name="publication_year"
        value="<?php echo htmlspecialchars($book['publication_year'] ?? ''); ?>">
        <br><br>

        <label>Total Copies:</label>
        <input
        type="number"
        name="total_copies"
        min="1"
        value="<?php echo htmlspecialchars($row['total_copies']); ?>"
        required
        >

        <button type="submit">Save Changes</button>

    </form>

    <br>
    <a href="index.php">Cancel</a>

</body>
</html>