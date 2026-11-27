<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $student_id = (int)($_POST["student_id"] ?? 0);

    $book_quantities = $_POST["book_quantities"] ?? [];

    $selected_books = [];

    foreach ($book_quantities as $book_id => $quantity) {

        $book_id = (int)$book_id;
        $quantity = (int)$quantity;

        if ($book_id > 0 && $quantity > 0) {
            $selected_books[$book_id] = $quantity;
        }
    }

    if ($student_id <= 0 || empty($selected_books)) {

        $message = "Please select a student and at least one book.";

    } else {

        $conn->begin_transaction();

        try {

            // Create borrowing transaction
            $sql = "INSERT INTO borrowings
                    (student_id, borrow_date, due_date)
                    VALUES (?, CURDATE(),
                    DATE_ADD(CURDATE(), INTERVAL 7 DAY))";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $student_id);
            $stmt->execute();

            $borrowing_id = $conn->insert_id;

            // Prepare stock update
            $update_stock = $conn->prepare(
                "UPDATE books
                 SET available_copies = available_copies - ?
                 WHERE book_id = ?
                 AND available_copies >= ?"
            );

            // Prepare borrowed book insertion
            $insert_book = $conn->prepare(
                "INSERT INTO borrowed
                 (borrowing_id, book_id, quantity, condition_before)
                 VALUES (?, ?, ?, 'Good')"
            );

            foreach ($selected_books as $book_id => $quantity) {

                // Reduce available copies
                $update_stock->bind_param(
                    "iii",
                    $quantity,
                    $book_id,
                    $quantity
                );

                $update_stock->execute();

                if ($update_stock->affected_rows != 1) {
                    throw new Exception(
                        "Not enough available copies for book ID: " . $book_id
                    );
                }

                // Record borrowed book
                $insert_book->bind_param(
                    "iii",
                    $borrowing_id,
                    $book_id,
                    $quantity
                );

                $insert_book->execute();
            }

            $conn->commit();

            $message = "Borrowing created successfully!";

            $stmt->close();
            $update_stock->close();
            $insert_book->close();

        } catch (Throwable $e) {

            $conn->rollback();

            $message = "Borrowing failed: " . $e->getMessage();
        }
    }
}

// Retrieve registered students
$students = $conn->query(
    "SELECT * FROM students ORDER BY last_name"
);

// Retrieve available book records
$books = $conn->query(
    "SELECT * FROM books ORDER BY title"
);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Borrowing</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h1>Create Borrowing Transaction</h1>

    <p><?php echo htmlspecialchars($message); ?></p>

    <form method="POST">

        <label>Select Student:</label><br>

        <select name="student_id" required>
            <option value="">Choose a student</option>

            <?php while ($student = $students->fetch_assoc()) { ?>

                <option value="<?php echo $student['student_id']; ?>">
                    <?php
                    echo htmlspecialchars(
                        $student['first_name'] . " " .
                        $student['last_name'] . " (" .
                        $student['student_number'] . ")"
                    );
                    ?>
                </option>

            <?php } ?>

        </select>

        <br><br>

        <label>Select Books:</label>

        <p>Select one or more books.</p>

        <?php
$books_result = $conn->query(
    "SELECT * FROM books ORDER BY title ASC"
);

while ($book = $books_result->fetch_assoc()) {
?>
    <div>
        <label>
            <?php echo htmlspecialchars($book['title']); ?>
        </label>

        <p>
            Available:
            <?php echo $book['available_copies']; ?>
        </p>

        <input
            type="number"
            name="book_quantities[<?php echo $book['book_id']; ?>]"
            min="0"
            max="<?php echo $book['available_copies']; ?>"
            value="0"
            <?php echo $book['available_copies'] == 0 ? 'disabled' : ''; ?>
        >
    </div>
    <hr>
<?php
} ?>
        <br>

        <button type="submit">Confirm Borrowing</button>

    </form>

    <br>

    <a href="borrowings.php">Back to Borrowing Records</a>

</body>
</html>