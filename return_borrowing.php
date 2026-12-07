<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";
csrf_abort_if_invalid();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id = (int)($_POST["borrowing_id"] ?? 0);

    if ($id <= 0) {
        die("Invalid borrowing ID.");
    }

    $conn->begin_transaction();

    try {

        // 1. Check the borrowing transaction
        $check = $conn->prepare(
            "SELECT borrowing_id
             FROM borrowings
             WHERE borrowing_id = ?
             AND return_date IS NULL
             AND borrowing_status IN ('Borrowed', 'Overdue')
             FOR UPDATE"
        );

        $check->bind_param("i", $id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows != 1) {
            throw new Exception("Invalid or already returned transaction.");
        }

        $check->close();

        // 2. Retrieve borrowed books
        $items = $conn->prepare(
            "SELECT book_id, quantity
             FROM borrowed
             WHERE borrowing_id = ?
             FOR UPDATE"
        );

        $items->bind_param("i", $id);
        $items->execute();

        $items->bind_result($book_id, $quantity);

        $borrowed_items = [];

        while ($items->fetch()) {
            $borrowed_items[] = [
                "book_id" => $book_id,
                "quantity" => $quantity
            ];
        }

        $items->close();

        if (empty($borrowed_items)) {
            throw new Exception("No borrowed books found.");
        }

        // 3. Restore available copies
        $restore = $conn->prepare(
            "UPDATE books
             SET available_copies = available_copies + ?
             WHERE book_id = ?
             AND available_copies + ? <= total_copies"
        );

        foreach ($borrowed_items as $item) {

            $book_id = $item["book_id"];
            $quantity = $item["quantity"];

            $restore->bind_param(
                "iii",
                $quantity,
                $book_id,
                $quantity
            );

            $restore->execute();

            if ($restore->affected_rows != 1) {
                throw new Exception(
                    "Inventory restoration failed for book ID: " . $book_id
                );
            }
        }

        $restore->close();

        // 4. Mark transaction as returned
        $update = $conn->prepare(
            "UPDATE borrowings
             SET return_date = CURDATE(),
                 borrowing_status = 'Returned'
             WHERE borrowing_id = ?
             AND return_date IS NULL"
        );

        $update->bind_param("i", $id);
        $update->execute();

        if ($update->affected_rows != 1) {
            throw new Exception("Unable to update borrowing status.");
        }

        $update->close();

        // 5. Save everything
        $conn->commit();

        header("Location: borrowings.php");
        exit();

    } catch (Throwable $e) {

        $conn->rollback();

        echo "Return failed: " .
             htmlspecialchars($e->getMessage());
    }

} else {

    echo "Invalid request.";
}

?>