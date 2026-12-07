<?php

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";
csrf_abort_if_invalid();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id = (int)$_POST["book_id"];

    if ($id > 0) {
        $check = $conn->prepare(
            "SELECT title FROM books WHERE book_id = ?"
        );
        $check->bind_param("i", $id);
        $check->execute();
        $book = $check->get_result()->fetch_assoc();
        $check->close();

        if (!$book) {
            die("Book not found.");
        }

        $references = $conn->prepare(
            "SELECT COUNT(*) AS total
             FROM borrowed
             WHERE book_id = ?"
        );
        $references->bind_param("i", $id);
        $references->execute();
        $borrowing_count = (int)$references->get_result()->fetch_assoc()["total"];
        $references->close();

        if ($borrowing_count > 0) {
            die("Cannot delete \"" .
                htmlspecialchars($book["title"]) .
                "\" because borrowing records exist for this book.");
        }

        $sql = "DELETE FROM books WHERE book_id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            header("Location: index.php");
            exit();
        } else {
            echo "Unable to delete book. It may be referenced by a borrowing record.";
        }

        $stmt->close();

    } else {
        echo "Invalid book ID.";
    }

} else {
    echo "Invalid request.";
}

?>