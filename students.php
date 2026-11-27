<?php

//Redirects to login page if not logged in
require_once "auth_check.php";
require_once "db.php";

$search = trim($_GET['search'] ?? '');

if ($search != "") {

    $sql = "SELECT * FROM students
            WHERE first_name LIKE ?
            OR last_name LIKE ?
            OR student_number LIKE ?
            OR course LIKE ?
            ORDER BY last_name ASC";

    $stmt = $conn->prepare($sql);

    $search_term = "%" . $search . "%";

    $stmt->bind_param(
        "ssss",
        $search_term,
        $search_term,
        $search_term,
        $search_term
    );

    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $sql = "SELECT * FROM students ORDER BY last_name ASC";
    $result = $conn->query($sql);

}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Management</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h1>Student Management</h1>

    <nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="index.php">Book Inventory</a>
    <a href="students.php">Students</a>
    <a href="borrowings.php">Borrowings</a>
</nav>

<form method="GET" action="students.php">

    <input
        type="text"
        name="search"
        placeholder="Search name, student number, or course..."
        value="<?php echo htmlspecialchars($search); ?>"
    >

    <button type="submit">Search</button>

    <a href="students.php">Clear Search</a>

</form>

<br>

    <a href="add_student.php">Register New Student</a>
    <br><br>

    <div class="table-container">

    <table border="1" cellpadding="10">

        <tr>
            <th>Student ID</th>
            <th>First Name</th>
            <th>Last Name</th>
            <th>Student Number</th>
            <th>Course</th>
            <th>Year Level</th>
            <th>Contact Number</th>
            <th>Action</th>
        </tr>

        <?php
        if ($result && $result->num_rows > 0) {

            while ($row = $result->fetch_assoc()) {
        ?>

        <tr>
            <td><?php echo htmlspecialchars($row['student_id']); ?></td>
            <td><?php echo htmlspecialchars($row['first_name']); ?></td>
            <td><?php echo htmlspecialchars($row['last_name']); ?></td>
            <td><?php echo htmlspecialchars($row['student_number']); ?></td>
            <td><?php echo htmlspecialchars($row['course'] ?? ''); ?></td>
            <td><?php echo htmlspecialchars($row['year_level'] ?? ''); ?></td>
            <td><?php echo htmlspecialchars($row['contact_number'] ?? ''); ?></td>
            <td>
    <a href="edit_student.php?id=<?php echo $row['student_id']; ?>">
        Edit
    </a>

    <a href="student_history.php?id=<?php echo $row['student_id']; ?>">
    View History
</a>

    <form action="delete_student.php" method="POST"
          onsubmit="return confirm('Are you sure you want to delete this student?');">

        <input type="hidden" name="student_id"
               value="<?php echo $row['student_id']; ?>">

        <button type="submit">Delete</button>
    </form>
</td>
        <?php
            }

        } else {
            echo "<tr><td colspan='8'>No students found.</td></tr>";
        }
        ?>

    </table>
</div>

    <br>
    <a href="index.php">Back to Book Inventory</a>

</body>
</html>