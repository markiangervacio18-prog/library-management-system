<?php

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";
csrf_abort_if_invalid();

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

    // Get the submitted Total Copies value
    $copies_input = trim($_POST["total_copies"] ?? "");

    // Convert empty optional values to NULL
    $isbn = ($isbn == "") ? null : $isbn;
    $year = ($year == "") ? null : $year;

    // Check required fields
    if ($title == "" || $author == "") {

        $message = "Title and author are required.";

    } else {

        // Get the current inventory
        $check = $conn->prepare(
            "SELECT total_copies, available_copies
             FROM books
             WHERE book_id = ?"
        );

        $check->bind_param("i", $id);
        $check->execute();

        $check->bind_result($old_total, $old_available);

        if (!$check->fetch()) {
            die("Book not found.");
        }

        $check->close();

        // Calculate currently borrowed copies
        $borrowed_copies = $old_total - $old_available;

        // If Total Copies is blank, keep the existing value
        if ($copies_input == "") {

            $total_copies = $old_total;

        } else {

            $total_copies = filter_var(
                $copies_input,
                FILTER_VALIDATE_INT
            );

        }

        // Validate Total Copies
        if ($total_copies === false || $total_copies < 1) {

            $message = "Total copies must be at least 1.";

        } elseif ($total_copies < $borrowed_copies) {

            $message = "Total copies cannot be less than borrowed copies.";

        } else {

            // Calculate new available copies
            $new_available = $total_copies - $borrowed_copies;

            // Set publication year
            $publication_year = $year;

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

                $message = "Error updating book: " . $stmt->error;

            }

            $stmt->close();
        }
    }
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

    <div class="edit-book-page-header">
        <div>
            <p class="page-eyebrow">Book Catalog</p>
            <h1>Edit Book</h1>
            <p class="page-description">Update catalog information and manage the copy count.</p>
        </div>
        <a href="index.php" class="history-back-link">← Back to Inventory</a>
    </div>

    <div class="edit-book-layout">
        <aside class="edit-book-summary">
            <span class="inventory-book-icon edit-book-icon">B</span>
            <p class="page-eyebrow">Current Record</p>
            <h2><?php echo htmlspecialchars($book["title"]); ?></h2>
            <p class="edit-book-author"><?php echo htmlspecialchars($book["author"]); ?></p>
            <span class="edit-profile-id">Book ID #<?php echo htmlspecialchars($book["book_id"]); ?></span>

            <div class="edit-profile-divider"></div>

            <div class="edit-book-stock-summary">
                <div>
                    <span>Total copies</span>
                    <strong><?php echo htmlspecialchars($book["total_copies"]); ?></strong>
                </div>
                <div>
                    <span>Available</span>
                    <strong><?php echo htmlspecialchars($book["available_copies"]); ?></strong>
                </div>
                <div>
                    <span>Borrowed</span>
                    <strong><?php echo htmlspecialchars($book["total_copies"] - $book["available_copies"]); ?></strong>
                </div>
            </div>

            <div class="edit-book-stock-note">
                You can't set total copies lower than the number currently borrowed.
            </div>
        </aside>

        <form method="POST" class="edit-book-form">
            <?php csrf_field(); ?>

            <?php if (isset($message)): ?>
                <div class="student-form-message error">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <section class="student-form-section">
                <div class="student-form-section-heading">
                    <span class="student-form-section-icon">01</span>
                    <div>
                        <h2>Catalog Information</h2>
                        <p>Update the book's title, author, and publication details.</p>
                    </div>
                </div>

                <div class="student-form-grid">
                    <div class="student-form-field">
                        <label for="book-title">Book title <span>*</span></label>
                        <input
                            id="book-title"
                            type="text"
                            name="title"
                            value="<?php echo htmlspecialchars($book['title']); ?>"
                            required
                        >
                    </div>

                    <div class="student-form-field">
                        <label for="book-author">Author <span>*</span></label>
                        <input
                            id="book-author"
                            type="text"
                            name="author"
                            value="<?php echo htmlspecialchars($book['author']); ?>"
                            required
                        >
                    </div>

                    <div class="student-form-field">
                        <label for="book-publisher">Publisher</label>
                        <input
                            id="book-publisher"
                            type="text"
                            name="publisher"
                            value="<?php echo htmlspecialchars($book['publisher'] ?? ''); ?>"
                        >
                    </div>

                    <div class="student-form-field">
                        <label for="book-isbn">ISBN</label>
                        <input
                            id="book-isbn"
                            type="text"
                            name="isbn"
                            value="<?php echo htmlspecialchars($book['isbn'] ?? ''); ?>"
                        >
                    </div>

                    <div class="student-form-field">
                        <label for="book-category">Category</label>
                        <input
                            id="book-category"
                            type="text"
                            name="category"
                            value="<?php echo htmlspecialchars($book['category'] ?? ''); ?>"
                        >
                    </div>

                    <div class="student-form-field">
                        <label for="publication-year">Publication year</label>
                        <input
                            id="publication-year"
                            type="number"
                            name="publication_year"
                            value="<?php echo htmlspecialchars($book['publication_year'] ?? ''); ?>"
                        >
                    </div>
                </div>
            </section>

            <section class="student-form-section">
                <div class="student-form-section-heading">
                    <span class="student-form-section-icon">02</span>
                    <div>
                        <h2>Inventory</h2>
                        <p>Adjust the total number of copies owned by the library.</p>
                    </div>
                </div>

                <div class="student-form-grid">
                    <div class="student-form-field student-form-field-full">
                        <label for="total-copies">Total copies</label>
                        <input
                            id="total-copies"
                            type="number"
                            name="total_copies"
                            min="1"
                            placeholder="Current total: <?php echo htmlspecialchars($book['total_copies']); ?> (leave blank to keep)"
                        >
                        <small class="edit-book-field-help">
                            Currently borrowed: <?php echo htmlspecialchars($book['total_copies'] - $book['available_copies']); ?>.
                            Available copies will be recalculated automatically.
                        </small>
                    </div>
                </div>
            </section>

            <div class="student-form-footer">
                <p>Changes update the existing catalog record.</p>
                <div>
                    <a href="index.php" class="student-form-cancel">Cancel</a>
                    <button type="submit" class="student-form-save">Save Changes</button>
                </div>
            </div>
        </form>
    </div>

</body>
</html>