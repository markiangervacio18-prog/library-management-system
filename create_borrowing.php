<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";
csrf_abort_if_invalid();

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
    <?php include "user_header.php"; ?>

    <h1>Create Borrowing</h1>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="index.php">Book Inventory</a>
        <a href="students.php">Students</a>
        <a href="borrowings.php">Borrowings</a>
        <?php if (($_SESSION["admin_role"] ?? "") === "super_admin"): ?>
            <a href="manage_admins.php">Manage Admins</a>
        <?php endif; ?>
    </nav>

    <?php if ($message !== ""): ?>
        <?php $success_message = strpos($message, "successfully") !== false; ?>
        <div class="borrow-message <?php echo $success_message ? "success" : "error"; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST" id="borrowing-form">
        <?php csrf_field(); ?>

        <div class="borrowing-layout">
            <section class="borrowing-panel">
                <div class="borrowing-panel-header">
                    <span class="step-number">1</span>
                    <div>
                        <h2>Select Student</h2>
                        <p>Search by name or student number.</p>
                    </div>
                </div>

                <input
                    type="search"
                    id="student-search"
                    class="borrow-search"
                    placeholder="Search student name or number..."
                    list="student-list"
                    autocomplete="off"
                >

                <datalist id="student-list">
                    <?php
                    $students->data_seek(0);
                    while ($student = $students->fetch_assoc()):
                        $student_name = $student["first_name"] . " " . $student["last_name"];
                        $student_label = $student_name . " (" . $student["student_number"] . ")";
                    ?>
                        <option
                            value="<?php echo htmlspecialchars($student_label); ?>"
                            data-student-id="<?php echo $student["student_id"]; ?>"
                        ></option>
                    <?php endwhile; ?>
                </datalist>

                <input type="hidden" name="student_id" id="student-id" value="0">
                <p id="student-selection-status" class="selection-status">
                    No student selected
                </p>

                <div class="borrowing-summary" id="borrowing-summary">
                    <h3>Borrowing Summary</h3>
                    <p id="summary-student">Student: Not selected</p>
                    <p id="summary-count">Selected books: 0</p>
                    <p id="summary-copies">Total copies: 0</p>
                    <p>Due date: 7 days after borrowing</p>
                </div>
            </section>

            <section class="borrowing-panel book-selection-panel">
                <div class="borrowing-panel-header">
                    <span class="step-number">2</span>
                    <div>
                        <h2>Select Books</h2>
                        <p>Search the inventory and choose copy quantities.</p>
                    </div>
                </div>

                <div class="book-search-row">
                    <input
                        type="search"
                        id="book-search"
                        class="borrow-search"
                        placeholder="Search title, author, ISBN, or category..."
                        autocomplete="off"
                        aria-label="Search books"
                    >
                    <button type="button" id="book-search-button" class="book-search-button">
                        Search
                    </button>
                </div>

                <div class="book-search-meta">
                    <span id="book-result-count">0 books</span>
                    <button type="button" id="clear-book-search" class="text-button">Clear search</button>
                </div>

                <div class="borrow-book-grid" id="borrow-book-grid">
                    <?php
                    $books_result = $conn->query(
                        "SELECT * FROM books ORDER BY title ASC"
                    );

                    while ($book = $books_result->fetch_assoc()):
                        $available = (int)$book["available_copies"];
                        $out_of_stock = $available === 0;
                        $search_text =
                            $book["title"] . " " .
                            $book["author"] . " " .
                            ($book["isbn"] ?? "") . " " .
                            ($book["category"] ?? "");
                    ?>
                        <article
                            class="borrow-book-card <?php echo $out_of_stock ? "out-of-stock" : ""; ?>"
                            data-search="<?php echo htmlspecialchars(strtolower($search_text)); ?>"
                        >
                            <div class="borrow-book-details">
                                <h3><?php echo htmlspecialchars($book["title"]); ?></h3>
                                <p class="book-author"><?php echo htmlspecialchars($book["author"]); ?></p>
                                <?php if (!empty($book["isbn"])): ?>
                                    <p class="book-isbn">ISBN: <?php echo htmlspecialchars($book["isbn"]); ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="book-availability">
                                <span class="availability-badge <?php echo $available <= 2 && !$out_of_stock ? "low" : ($out_of_stock ? "none" : "available"); ?>">
                                    <?php echo $out_of_stock ? "Out of stock" : $available . " available"; ?>
                                </span>
                            </div>

                            <div class="quantity-picker">
                                <button
                                    type="button"
                                    class="quantity-button decrease"
                                    data-book-id="<?php echo $book["book_id"]; ?>"
                                    <?php echo $out_of_stock ? "disabled" : ""; ?>
                                >-</button>
                                <input
                                    type="number"
                                    class="book-quantity"
                                    name="book_quantities[<?php echo $book["book_id"]; ?>]"
                                    data-title="<?php echo htmlspecialchars($book["title"]); ?>"
                                    min="0"
                                    max="<?php echo $available; ?>"
                                    value="0"
                                    <?php echo $out_of_stock ? "disabled" : ""; ?>
                                >
                                <button
                                    type="button"
                                    class="quantity-button increase"
                                    data-book-id="<?php echo $book["book_id"]; ?>"
                                    <?php echo $out_of_stock ? "disabled" : ""; ?>
                                >+</button>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>

                <div id="no-book-results" class="no-book-results" hidden>
                    <strong>No books found</strong>
                    <p>Try another title, author, ISBN, or category.</p>
                </div>
            </section>
        </div>

        <div class="borrowing-actions">
            <a href="borrowings.php" class="secondary-link">Cancel</a>
            <button type="submit" id="confirm-borrowing" class="confirm-borrowing" disabled>
                Confirm Borrowing
            </button>
        </div>
    </form>

    <script>
        const studentSearch = document.getElementById("student-search");
        const studentIdInput = document.getElementById("student-id");
        const studentStatus = document.getElementById("student-selection-status");
        const summaryStudent = document.getElementById("summary-student");
        const summaryCount = document.getElementById("summary-count");
        const summaryCopies = document.getElementById("summary-copies");
        const confirmButton = document.getElementById("confirm-borrowing");
        const bookSearch = document.getElementById("book-search");
        const bookSearchButton = document.getElementById("book-search-button");
        const bookCards = Array.from(document.querySelectorAll(".borrow-book-card"));
        const resultCount = document.getElementById("book-result-count");
        const clearSearch = document.getElementById("clear-book-search");
        const noBookResults = document.getElementById("no-book-results");

        function updateConfirmState() {
            const studentSelected = studentIdInput.value !== "0";
            const quantityInputs = Array.from(document.querySelectorAll(".book-quantity"));
            const selectedInputs = quantityInputs.filter(input => Number(input.value) > 0);
            const totalCopies = selectedInputs.reduce(
                (total, input) => total + Number(input.value),
                0
            );

            confirmButton.disabled = !(studentSelected && totalCopies > 0);
            summaryCount.textContent = "Selected books: " + selectedInputs.length;
            summaryCopies.textContent = "Total copies: " + totalCopies;

            return totalCopies;
        }

        studentSearch.addEventListener("input", function () {
            const options = Array.from(document.querySelectorAll("#student-list option"));
            const match = options.find(
                option => option.value.toLowerCase() === studentSearch.value.toLowerCase()
            );

            if (match) {
                studentIdInput.value = match.dataset.studentId;
                studentStatus.textContent = "Selected: " + match.value;
                summaryStudent.textContent = "Student: " + match.value;
            } else {
                studentIdInput.value = "0";
                studentStatus.textContent =
                    studentSearch.value ? "Choose a student from the suggestions" : "No student selected";
                summaryStudent.textContent = "Student: Not selected";
            }

            updateConfirmState();
        });

        function filterBooks() {
            const query = bookSearch.value
                .trim()
                .toLowerCase()
                .replace(/\s+/g, " ");
            let visibleCount = 0;

            bookCards.forEach(card => {
                const cardSearchText = (card.dataset.search || "")
                    .toLowerCase()
                    .replace(/\s+/g, " ");
                const matches = !query || cardSearchText.includes(query);
                card.hidden = !matches;
                if (matches) visibleCount++;
            });

            resultCount.textContent = visibleCount + (visibleCount === 1 ? " book" : " books");
            noBookResults.hidden = visibleCount !== 0 || query === "";

            document.getElementById("borrow-book-grid").hidden =
                visibleCount === 0 && query !== "";
        }

        bookSearch.addEventListener("input", filterBooks);
        bookSearch.addEventListener("keydown", function (event) {
            if (event.key === "Enter") {
                event.preventDefault();
                filterBooks();
                document.getElementById("borrow-book-grid").scrollIntoView({
                    behavior: "smooth",
                    block: "nearest"
                });
            }
        });

        bookSearchButton.addEventListener("click", function () {
            filterBooks();
            bookSearch.focus();
        });

        clearSearch.addEventListener("click", function () {
            bookSearch.value = "";
            filterBooks();
            bookSearch.focus();
        });

        document.querySelectorAll(".quantity-button").forEach(button => {
            button.addEventListener("click", function () {
                const card = button.closest(".borrow-book-card");
                const input = card.querySelector(".book-quantity");
                const current = Number(input.value) || 0;
                const maximum = Number(input.max);
                const change = button.classList.contains("increase") ? 1 : -1;

                input.value = Math.max(0, Math.min(maximum, current + change));
                card.classList.toggle("selected", Number(input.value) > 0);
                updateConfirmState();
            });
        });

        document.querySelectorAll(".book-quantity").forEach(input => {
            input.addEventListener("input", function () {
                const maximum = Number(input.max);
                let quantity = Number(input.value);

                if (!Number.isFinite(quantity) || quantity < 0) quantity = 0;
                if (quantity > maximum) quantity = maximum;

                input.value = quantity;
                input.closest(".borrow-book-card").classList.toggle(
                    "selected",
                    quantity > 0
                );
                updateConfirmState();
            });
        });

        filterBooks();
        updateConfirmState();
    </script>

</body>
</html>