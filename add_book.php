<?php

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = trim($_POST["title"]);
    $author = trim($_POST["author"]);
    $publisher = trim($_POST["publisher"]);
    $isbn = trim($_POST["isbn"]);
    $category = trim($_POST["category"]);
    $publication_year = trim($_POST["publication_year"]);
    $total_copies = (int)$_POST["total_copies"];

    if ($title == "" || $author == "") {
        $message = "Title and author are required.";
    } else {
        if ($total_copies < 1) {
    $message = "Total copies must be at least 1.";
} else {
    // Your existing INSERT and execute logic goes here.
}

        $sql = "INSERT INTO books
                (title, author, publisher, isbn, category, publication_year, total_copies, available_copies)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "ssssssii",
            $title,
            $author,
            $publisher,
            $isbn,
            $category,
            $publication_year,
            $total_copies,
            $total_copies
        );

        if ($stmt->execute()) {
            $message = "Book added successfully!";
        } else {
            $message = "Unable to add book. Check if the ISBN already exists.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add a Book</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h1>Add a New Book</h1>

    <p><?php echo htmlspecialchars($message); ?></p>

    <form method="POST"
    class="form-card">

        <label>Book Title:</label><br>
        <input type="text" name="title" required><br><br>

        <label>Author:</label><br>
        <input type="text" name="author" required><br><br>

        <label>Publisher:</label><br>
        <input type="text" name="publisher"><br><br>

        <label>ISBN:</label><br>
        <input type="text" name="isbn"><br><br>

        <label>Category:</label><br>
        <input type="text" name="category"><br><br>

        <label>Publication Year:</label><br>
        <input type="number" name="publication_year"><br><br>
        
        <label>Total Copies:</label>
        <input
        type="number"
        name="total_copies"
         min="1"
        value="1"
        required 
    >

        <button type="submit">Add Book</button>

    </form>

    <br>
    <a href="index.php">Back to Book Inventory</a>

</body>
</html>