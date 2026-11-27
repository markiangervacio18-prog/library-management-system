<?php

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id = (int)$_POST["book_id"];

    if ($id > 0) {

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