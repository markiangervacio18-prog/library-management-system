<?php

require_once "auth_check.php";
require_once "db.php";
csrf_abort_if_invalid();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Get the borrowing ID
    $borrowing_id = (int)($_POST["borrowing_id"] ?? 0);

    if ($borrowing_id <= 0) {
        die("Invalid borrowing ID.");
    }

    // Record the fine payment
    $sql = "UPDATE borrowings
            SET fine_payment_status = 'Paid',
                amount_paid = fine_amount,
                payment_date = CURDATE()
            WHERE borrowing_id = ?
            AND fine_amount > 0
            AND fine_payment_status = 'Unpaid'
            AND return_date IS NOT NULL";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param("i", $borrowing_id);

    if ($stmt->execute()) {

        if ($stmt->affected_rows == 1) {

            header("Location: borrowings.php");
            exit();

        } else {

            echo "Payment could not be recorded. The fine may already be paid, or the borrowing may not have been returned.";

        }

    } else {

        echo "Payment failed: " .
             htmlspecialchars($stmt->error);

    }

    $stmt->close();

} else {

    echo "Invalid request.";

}

?>