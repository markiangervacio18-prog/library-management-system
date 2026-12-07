<?php

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";
csrf_abort_if_invalid();

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = trim($_POST["title"]);
    $author = trim($_POST["author"]);
    $publisher = trim($_POST["publisher"]);
    $isbn = trim($_POST["isbn"]);
    $category = trim($_POST["category"]);
    $publication_year = trim($_POST["publication_year"]);
    $total_copies = filter_var(
        $_POST["total_copies"] ?? null,
        FILTER_VALIDATE_INT
    );

    if ($title == "" || $author == "") {
        $message = "Title and author are required.";
    } elseif ($total_copies === false || $total_copies < 1) {
        $message = "Total copies must be at least 1.";
    } else {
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
            <h1>Add New Book</h1>
            <p class="page-description">Add a title to the collection and record its available copies.</p>
        </div>
        <a href="index.php" class="history-back-link">← Back to Inventory</a>
    </div>

    <div class="edit-book-layout">
        <aside class="add-book-guidance">
            <span class="inventory-book-icon add-book-guidance-icon">B</span>
            <p class="page-eyebrow">New Catalog Record</p>
            <h2>Book Information</h2>
            <p class="guidance-description">
                Enter the book's core details so staff can find it in the inventory and during borrowing.
            </p>

            <div class="edit-profile-divider"></div>

            <div class="guidance-tip">
                <strong>Required details</strong>
                <span>Book title and author are needed to create a record.</span>
            </div>
            <div class="guidance-tip">
                <strong>ISBN</strong>
                <span>ISBN values should be unique when provided.</span>
            </div>
            <div class="guidance-tip">
                <strong>Starting stock</strong>
                <span>All copies entered below will be marked available initially.</span>
            </div>
        </aside>

        <form method="POST" class="edit-book-form">
            <?php csrf_field(); ?>

            <?php if ($message !== ""): ?>
                <?php $message_is_success = strpos($message, "successfully") !== false; ?>
                <div class="student-form-message <?php echo $message_is_success ? "success" : "error"; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <section class="student-form-section">
                <div class="student-form-section-heading">
                    <span class="student-form-section-icon">01</span>
                    <div>
                        <h2>Catalog Information</h2>
                        <p>Provide the book's title, author, and publication details.</p>
                    </div>
                </div>

                <div class="student-form-grid">
                    <div class="student-form-field">
                        <label for="book-title">Book title <span>*</span></label>
                        <input
                            id="book-title"
                            type="text"
                            name="title"
                            required
                        >
                    </div>

                    <div class="student-form-field">
                        <label for="book-author">Author <span>*</span></label>
                        <input
                            id="book-author"
                            type="text"
                            name="author"
                            required
                        >
                    </div>

                    <div class="student-form-field">
                        <label for="book-publisher">Publisher</label>
                        <input
                            id="book-publisher"
                            type="text"
                            name="publisher"
                            placeholder="Optional"
                        >
                    </div>

                    <div class="student-form-field">
                        <label for="book-isbn">ISBN</label>
                        <input
                            id="book-isbn"
                            type="text"
                            name="isbn"
                            placeholder="Optional"
                        >
                    </div>

                    <div class="student-form-field">
                        <label for="book-category">Category</label>
                        <input
                            id="book-category"
                            type="text"
                            name="category"
                            placeholder="e.g. Fiction, Science"
                        >
                    </div>

                    <div class="student-form-field">
                        <label for="publication-year">Publication year</label>
                        <input
                            id="publication-year"
                            type="number"
                            name="publication_year"
                            placeholder="Optional"
                        >
                    </div>
                </div>
            </section>

            <section class="student-form-section">
                <div class="student-form-section-heading">
                    <span class="student-form-section-icon">02</span>
                    <div>
                        <h2>Starting Inventory</h2>
                        <p>Choose how many copies will be added to the library.</p>
                    </div>
                </div>

                <div class="student-form-grid">
                    <div class="student-form-field student-form-field-full">
                        <label for="total-copies">Total copies <span>*</span></label>
                        <input
                            id="total-copies"
                            type="number"
                            name="total_copies"
                            min="1"
                            value="1"
                            required
                        >
                        <small class="edit-book-field-help">
                            The starting available-copy count will match this total.
                        </small>
                    </div>
                </div>
            </section>

            <div class="student-form-footer">
                <p><span>*</span> Required fields</p>
                <div>
                    <a href="index.php" class="student-form-cancel">Cancel</a>
                    <button type="submit" class="student-form-save">Add Book</button>
                </div>
            </div>
        </form>
    </div>

</body>
</html>