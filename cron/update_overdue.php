<?php

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    die("This maintenance task must be run from the command line.");
}

require_once dirname(__DIR__) . "/db.php";

$sql = "UPDATE borrowings
        SET borrowing_status = 'Overdue',
            fine_amount = DATEDIFF(CURDATE(), due_date) * 5,
            fine_payment_status =
                CASE
                    WHEN fine_payment_status = 'Paid' THEN 'Paid'
                    ELSE 'Unpaid'
                END
        WHERE due_date < CURDATE()
        AND return_date IS NULL";

if (!$conn->query($sql)) {
    fwrite(STDERR, "Unable to update overdue borrowings: " . $conn->error . PHP_EOL);
    exit(1);
}

echo "Updated overdue borrowings. " .
    $conn->affected_rows . " record(s) changed." . PHP_EOL;
