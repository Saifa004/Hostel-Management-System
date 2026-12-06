
<?php
session_start();

require_once "db.php";

// Check admin login
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin-login.php");
    exit();
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$search = trim($_GET["q"] ?? "");
$searchText = strtolower($search);
$like = "%" . $search . "%";

// Safely display database information
function e($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// Execute prepared SELECT queries
function fetchRows($conn, $sql, $types = "", $params = []) {

    $stmt = $conn->prepare($sql);

    if ($types !== "") {
        $bindParams = [];

        foreach ($params as $key => $value) {
            $bindParams[$key] = &$params[$key];
        }

        array_unshift($bindParams, $types);

        call_user_func_array(
            [$stmt, "bind_param"],
            $bindParams
        );
    }

    $stmt->execute();

    $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    return $result;
}


// Initialize result arrays
$students = [];
$studentDetails = [];

$rooms = [];
$roomStudents = [];

$applications = [];
$payments = [];
$notices = [];

$errorMessage = "";
$category = "keyword";


// Determine search category
if (preg_match('/^R\d+$/i', $search)) {
    $category = "room";
}
elseif (strpos($searchText, "student") !== false) {
    $category = "student";
}
elseif (
    strpos($searchText, "room") !== false ||
    strpos($searchText, "seat") !== false ||
    strpos($searchText, "allocation") !== false ||
    strpos($searchText, "available") !== false
) {
    $category = "room";
}
elseif (
    strpos($searchText, "application") !== false ||
    strpos($searchText, "accommodation") !== false
) {
    $category = "application";
}
elseif (strpos($searchText, "payment") !== false) {
    $category = "payment";
}
elseif (strpos($searchText, "notice") !== false) {
    $category = "notice";
}


// Search database
try {

    if ($search !== "") {

        /*
        =========================================
        1. STUDENT SEARCH
        =========================================
        */

        if ($category === "student" || $category === "keyword") {

            $students = fetchRows(
                $conn,
                "SELECT Student_ID, Student_Name,
                        Student_Department, Semester,
                        Student_Email, Phone_Number,
                        Guardian_Name, Guardian_Contact
                 FROM student
                 WHERE Student_ID = ?
                    OR Student_Name LIKE ?
                 ORDER BY Student_Name",
                "ss",
                [$search, $like]
            );

            foreach ($students as $student) {

                $id = $student["Student_ID"];

                $studentDetails[$id] = [
                    "profile" => $student,
                    "allocations" => [],
                    "applications" => [],
                    "payments" => []
                ];

                // Room allocation information
                $studentDetails[$id]["allocations"] = fetchRows(
                    $conn,
                    "SELECT a.Allocation_ID,
                            a.Allocation_Date,
                            a.Allocation_Status,
                            r.Room_ID,
                            r.Room_Number,
                            r.Floor,
                            r.Room_Capacity,
                            r.Current_Student,
                            r.Available_Seats
                     FROM allocation a
                     INNER JOIN room r
                         ON a.Room_ID = r.Room_ID
                     WHERE a.Student_ID = ?
                     ORDER BY a.Allocation_ID DESC",
                    "s",
                    [$id]
                );

                // Application information
                $studentDetails[$id]["applications"] = fetchRows(
                    $conn,
                    "SELECT Application_ID,
                            Application_Date,
                            Application_Type,
                            Application_Reason,
                            Application_Status,
                            Admin_Remarks
                     FROM application
                     WHERE Student_ID = ?
                     ORDER BY Application_ID DESC",
                    "s",
                    [$id]
                );

                // Payment information
                $studentDetails[$id]["payments"] = fetchRows(
                    $conn,
                    "SELECT Payment_ID,
                            Payment_Type,
                            Amount,
                            Payment_Date,
                            Payment_Method,
                            Payment_Status
                     FROM payment
                     WHERE Student_ID = ?
                     ORDER BY Payment_ID DESC",
                    "s",
                    [$id]
                );
            }
        }


        /*
        =========================================
        2. ROOM SEARCH
        =========================================
        */

        if ($category === "room") {

            $rooms = fetchRows(
                $conn,
                "SELECT Room_ID, Room_Number, Floor,
                        Room_Capacity, Current_Student,
                        Available_Seats
                 FROM room
                 WHERE Room_ID LIKE ?
                    OR CAST(Room_Number AS CHAR) LIKE ?
                    OR CAST(Floor AS CHAR) LIKE ?
                 ORDER BY Room_Number",
                "sss",
                [$like, $like, $like]
            );

            // Search all rooms when the keyword is "rooms"
            if (
                in_array($searchText, [
                    "room",
                    "rooms",
                    "room information"
                ])
            ) {
                $rooms = fetchRows(
                    $conn,
                    "SELECT Room_ID, Room_Number, Floor,
                            Room_Capacity, Current_Student,
                            Available_Seats
                     FROM room
                     ORDER BY Room_Number"
                );
            }

            // Find students allocated to each matching room
            foreach ($rooms as $room) {

                $roomID = $room["Room_ID"];

                $roomStudents[$roomID] = fetchRows(
                    $conn,
                    "SELECT s.Student_ID, s.Student_Name,
                            s.Student_Department, s.Semester,
                            a.Allocation_Date,
                            a.Allocation_Status
                     FROM allocation a
                     INNER JOIN student s
                         ON a.Student_ID = s.Student_ID
                     WHERE a.Room_ID = ?
                       AND a.Allocation_Status = 'Active'
                     ORDER BY s.Student_Name",
                    "s",
                    [$roomID]
                );
            }
        }


        /*
        =========================================
        3. APPLICATION SEARCH
        =========================================
        */

        if ($category === "application") {

            $applications = fetchRows(
                $conn,
                "SELECT a.Application_ID,
                        a.Student_ID,
                        s.Student_Name,
                        a.Application_Date,
                        a.Application_Type,
                        a.Application_Reason,
                        a.Application_Status,
                        a.Admin_Remarks
                 FROM application a
                 LEFT JOIN student s
                     ON a.Student_ID = s.Student_ID
                 WHERE CAST(a.Application_ID AS CHAR) LIKE ?
                    OR a.Student_ID LIKE ?
                    OR s.Student_Name LIKE ?
                    OR a.Application_Type LIKE ?
                    OR a.Application_Status LIKE ?
                    OR a.Application_Date LIKE ?
                 ORDER BY a.Application_ID DESC",
                "ssssss",
                [$like, $like, $like, $like, $like, $like]
            );

            if (
                in_array($searchText, [
                    "application",
                    "applications",
                    "application records"
                ])
            ) {
                $applications = fetchRows(
                    $conn,
                    "SELECT a.Application_ID,
                            a.Student_ID,
                            s.Student_Name,
                            a.Application_Date,
                            a.Application_Type,
                            a.Application_Reason,
                            a.Application_Status,
                            a.Admin_Remarks
                     FROM application a
                     LEFT JOIN student s
                         ON a.Student_ID = s.Student_ID
                     ORDER BY a.Application_ID DESC"
                );
            }
        }


        /*
        =========================================
        4. PAYMENT SEARCH
        =========================================
        */

        if ($category === "payment") {

            $payments = fetchRows(
                $conn,
                "SELECT p.Payment_ID,
                        p.Student_ID,
                        s.Student_Name,
                        p.Payment_Type,
                        p.Amount,
                        p.Payment_Date,
                        p.Payment_Method,
                        p.Payment_Status
                 FROM payment p
                 LEFT JOIN student s
                     ON p.Student_ID = s.Student_ID
                 WHERE CAST(p.Payment_ID AS CHAR) LIKE ?
                    OR p.Student_ID LIKE ?
                    OR s.Student_Name LIKE ?
                    OR p.Payment_Type LIKE ?
                    OR p.Payment_Method LIKE ?
                    OR p.Payment_Status LIKE ?
                    OR p.Payment_Date LIKE ?
                 ORDER BY p.Payment_ID DESC",
                "sssssss",
                [$like, $like, $like, $like, $like, $like, $like]
            );

            if (
                in_array($searchText, [
                    "payment",
                    "payments",
                    "payment records"
                ])
            ) {
                $payments = fetchRows(
                    $conn,
                    "SELECT p.Payment_ID,
                            p.Student_ID,
                            s.Student_Name,
                            p.Payment_Type,
                            p.Amount,
                            p.Payment_Date,
                            p.Payment_Method,
                            p.Payment_Status
                     FROM payment p
                     LEFT JOIN student s
                         ON p.Student_ID = s.Student_ID
                     ORDER BY p.Payment_ID DESC"
                );
            }
        }


        /*
        =========================================
        5. NOTICE SEARCH
        =========================================
        */

        if ($category === "notice") {

            $notices = fetchRows(
                $conn,
                "SELECT Notice_ID, Notice_Title,
                        Notice_Content, Publish_Date
                 FROM notice
                 WHERE CAST(Notice_ID AS CHAR) LIKE ?
                    OR Notice_Title LIKE ?
                    OR Notice_Content LIKE ?
                    OR Publish_Date LIKE ?
                 ORDER BY Publish_Date DESC",
                "ssss",
                [$like, $like, $like, $like]
            );

            if (
                in_array($searchText, [
                    "notice",
                    "notices",
                    "notice records"
                ])
            ) {
                $notices = fetchRows(
                    $conn,
                    "SELECT Notice_ID, Notice_Title,
                            Notice_Content, Publish_Date
                     FROM notice
                     ORDER BY Publish_Date DESC"
                );
            }
        }


        /*
        =========================================
        6. DATE SEARCH
        =========================================
        */

        if (
            preg_match('/^\d{4}-\d{2}(-\d{2})?$/', $search)
        ) {

            $applications = fetchRows(
                $conn,
                "SELECT a.Application_ID,
                        a.Student_ID,
                        s.Student_Name,
                        a.Application_Date,
                        a.Application_Type,
                        a.Application_Reason,
                        a.Application_Status,
                        a.Admin_Remarks
                 FROM application a
                 LEFT JOIN student s
                     ON a.Student_ID = s.Student_ID
                 WHERE a.Application_Date LIKE ?
                 ORDER BY a.Application_ID DESC",
                "s",
                [$like]
            );

            $payments = fetchRows(
                $conn,
                "SELECT p.Payment_ID,
                        p.Student_ID,
                        s.Student_Name,
                        p.Payment_Type,
                        p.Amount,
                        p.Payment_Date,
                        p.Payment_Method,
                        p.Payment_Status
                 FROM payment p
                 LEFT JOIN student s
                     ON p.Student_ID = s.Student_ID
                 WHERE p.Payment_Date LIKE ?
                 ORDER BY p.Payment_ID DESC",
                "s",
                [$like]
            );

            $notices = fetchRows(
                $conn,
                "SELECT Notice_ID, Notice_Title,
                        Notice_Content, Publish_Date
                 FROM notice
                 WHERE Publish_Date LIKE ?
                 ORDER BY Publish_Date DESC",
                "s",
                [$like]
            );

            $dateAllocations = fetchRows(
                $conn,
                "SELECT a.Allocation_ID,
                        a.Student_ID,
                        s.Student_Name,
                        r.Room_Number,
                        r.Room_ID,
                        a.Allocation_Date,
                        a.Allocation_Status
                 FROM allocation a
                 LEFT JOIN student s
                     ON a.Student_ID = s.Student_ID
                 LEFT JOIN room r
                     ON a.Room_ID = r.Room_ID
                 WHERE a.Allocation_Date LIKE ?
                 ORDER BY a.Allocation_ID DESC",
                "s",
                [$like]
            );
        }
    }

} catch (mysqli_sql_exception $e) {

    $errorMessage = "Database error: " . $e->getMessage();
}


// Initialize date allocation results
$dateAllocations = $dateAllocations ?? [];


// Count all displayed results
$totalResults = count($students)
              + count($rooms)
              + count($applications)
              + count($payments)
              + count($notices)
              + count($dateAllocations);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Search Results - Admin Portal</title>

    <link rel="stylesheet" href="css/admin-dashboard.css">

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #F3F6F5;
            color: #333;
        }

        .search-container {
            width: 90%;
            max-width: 1100px;
            margin: 35px auto;
        }

        .search-heading {
            color: #185C42;
            margin-bottom: 10px;
            font-size: 25px;
        }

        .search-description {
            margin-bottom: 25px;
            font-size: 14px;
        }

        .search-count {
            margin-bottom: 20px;
            font-size: 14px;
        }

        .result-section {
            background: white;
            padding: 22px;
            margin-bottom: 22px;
            border-radius: 9px;
            border: 1px solid #DFE8E2;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        .result-section h2 {
            color: #185C42;
            font-size: 19px;
            margin-bottom: 15px;
        }

        .result-item {
            padding: 13px;
            border: 1px solid #E5EAE7;
            border-radius: 6px;
            margin-bottom: 10px;
            line-height: 1.8;
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .result-item:last-child {
            margin-bottom: 0;
        }

        .result-item strong {
            color: #185C42;
        }

        .no-results {
            background: white;
            padding: 25px;
            border-radius: 8px;
            text-align: center;
            color: #555;
            border: 1px solid #DFE8E2;
        }

        .error-message {
            background: #FCEAEA;
            color: #A52A2A;
            border: 1px solid #EBC0C0;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            overflow-wrap: anywhere;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 22px;
            color: #185C42;
            text-decoration: none;
            font-weight: bold;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .status {
            display: inline-block;
            padding: 4px 9px;
            border-radius: 4px;
            background: #EAF3ED;
            color: #185C42;
            font-size: 12px;
            font-weight: bold;
        }

        /* Room information and allocated students side by side */

        .room-details-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            margin-bottom: 20px;
            align-items: start;
        }

        .room-details-box {
            background: #FFFFFF;
            border: 1px solid #E5EAE7;
            border-radius: 7px;
            padding: 15px;
            min-width: 0;
        }

        .room-details-box h2 {
            color: #185C42;
            font-size: 18px;
            margin-bottom: 13px;
        }

        .room-details-box .result-item {
            margin-bottom: 0;
        }

        @media(max-width: 700px) {

            .room-details-container {
                grid-template-columns: 1fr;
            }

        }

        @media(max-width: 600px) {

            .search-container {
                width: 94%;
                margin: 22px auto;
            }

            .result-section {
                padding: 16px;
            }

        }

    </style>

</head>

<body>

<header>
    <div>
        <h1>Hostel Management System</h1>
        <p>Admin Search Results</p>
    </div>
</header>


<div class="search-container">

    <a href="admin-dashboard.php" class="back-link">
        &larr; Back to Dashboard
    </a>

    <h2 class="search-heading">Search Results</h2>

    <p class="search-description">
        Search keyword:
        <strong><?php echo e($search); ?></strong>
    </p>


    <?php if ($errorMessage !== ""): ?>

        <div class="error-message">
            <?php echo e($errorMessage); ?>
        </div>

    <?php elseif ($search === ""): ?>

        <div class="no-results">
            Please enter a keyword in the search box.
        </div>

    <?php elseif ($totalResults === 0): ?>

        <div class="no-results">
            <h3>No Results Found</h3>
            <p>Try searching with another ID, name, date, or keyword.</p>
        </div>

    <?php else: ?>

        <p class="search-count">
            Total matching results:
            <strong><?php echo $totalResults; ?></strong>
        </p>


        <!-- STUDENT RESULTS -->

        <?php if (!empty($studentDetails)): ?>

            <?php foreach ($studentDetails as $details): ?>

                <?php $student = $details["profile"]; ?>

                <div class="result-section">

                    <h2>Student Information</h2>

                    <div class="result-item">

                        <strong>Student ID:</strong>
                        <?php echo e($student["Student_ID"]); ?><br>

                        <strong>Name:</strong>
                        <?php echo e($student["Student_Name"]); ?><br>

                        <strong>Department:</strong>
                        <?php echo e($student["Student_Department"]); ?><br>

                        <strong>Semester:</strong>
                        <?php echo e($student["Semester"]); ?><br>

                        <strong>Email:</strong>
                        <?php echo e($student["Student_Email"]); ?><br>

                        <strong>Phone Number:</strong>
                        <?php echo e($student["Phone_Number"]); ?><br>

                        <strong>Guardian Name:</strong>
                        <?php echo e($student["Guardian_Name"]); ?><br>

                        <strong>Guardian Contact:</strong>
                        <?php echo e($student["Guardian_Contact"]); ?>

                    </div>


                    <!-- STUDENT ROOM INFORMATION -->

                    <h2>Room Information</h2>

                    <?php if (!empty($details["allocations"])): ?>

                        <?php foreach ($details["allocations"] as $row): ?>

                            <div class="result-item">

                                <strong>Room ID:</strong>
                                <?php echo e($row["Room_ID"]); ?><br>

                                <strong>Room Number:</strong>
                                <?php echo e($row["Room_Number"]); ?><br>

                                <strong>Floor:</strong>
                                <?php echo e($row["Floor"]); ?><br>

                                <strong>Room Capacity:</strong>
                                <?php echo e($row["Room_Capacity"]); ?><br>

                                <strong>Available Seats:</strong>
                                <?php echo e($row["Available_Seats"]); ?><br>

                                <strong>Allocation Date:</strong>
                                <?php echo e($row["Allocation_Date"]); ?><br>

                                <strong>Allocation Status:</strong>
                                <?php echo e($row["Allocation_Status"]); ?>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="result-item">
                            No room allocation records found.
                        </div>

                    <?php endif; ?>


                    <!-- STUDENT APPLICATION INFORMATION -->

                    <h2>Application Information</h2>

                    <?php if (!empty($details["applications"])): ?>

                        <?php foreach ($details["applications"] as $row): ?>

                            <div class="result-item">

                                <strong>Application ID:</strong>
                                <?php echo e($row["Application_ID"]); ?><br>

                                <strong>Date:</strong>
                                <?php echo e($row["Application_Date"]); ?><br>

                                <strong>Type:</strong>
                                <?php echo e($row["Application_Type"]); ?><br>

                                <strong>Reason:</strong>
                                <?php echo e($row["Application_Reason"]); ?><br>

                                <strong>Status:</strong>
                                <span class="status">
                                    <?php echo e($row["Application_Status"]); ?>
                                </span><br>

                                <strong>Admin Remarks:</strong>
                                <?php echo e($row["Admin_Remarks"]); ?>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="result-item">
                            No application records found.
                        </div>

                    <?php endif; ?>


                    <!-- STUDENT PAYMENT INFORMATION -->

                    <h2>Payment Information</h2>

                    <?php if (!empty($details["payments"])): ?>

                        <?php foreach ($details["payments"] as $row): ?>

                            <div class="result-item">

                                <strong>Payment ID:</strong>
                                <?php echo e($row["Payment_ID"]); ?><br>

                                <strong>Payment Type:</strong>
                                <?php echo e($row["Payment_Type"]); ?><br>

                                <strong>Amount:</strong>
                                ৳<?php echo number_format((float)$row["Amount"], 2); ?><br>

                                <strong>Payment Date:</strong>
                                <?php echo e($row["Payment_Date"]); ?><br>

                                <strong>Payment Method:</strong>
                                <?php echo e($row["Payment_Method"]); ?><br>

                                <strong>Payment Status:</strong>
                                <span class="status">
                                    <?php echo e($row["Payment_Status"]); ?>
                                </span>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="result-item">
                            No payment records found.
                        </div>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>


        <!-- ROOM RESULTS: SIDE BY SIDE -->

        <?php if (!empty($rooms)): ?>

            <?php foreach ($rooms as $row): ?>

                <div class="room-details-container">

                    <!-- LEFT SIDE: ROOM INFORMATION -->

                    <div class="room-details-box">

                        <h2>Room Information</h2>

                        <div class="result-item">

                            <strong>Room ID:</strong>
                            <?php echo e($row["Room_ID"]); ?><br>

                            <strong>Room Number:</strong>
                            <?php echo e($row["Room_Number"]); ?><br>

                            <strong>Floor:</strong>
                            <?php echo e($row["Floor"]); ?><br>

                            <strong>Room Capacity:</strong>
                            <?php echo e($row["Room_Capacity"]); ?><br>

                            <strong>Current Students:</strong>
                            <?php echo e($row["Current_Student"]); ?><br>

                            <strong>Available Seats:</strong>
                            <?php echo e($row["Available_Seats"]); ?>

                        </div>

                    </div>


                    <!-- RIGHT SIDE: ALLOCATED STUDENTS -->

                    <div class="room-details-box">

                        <h2>
                            Allocated Students - <?php echo e($row["Room_Number"]); ?>
                        </h2>

                        <?php if (!empty($roomStudents[$row["Room_ID"]])): ?>

                            <?php foreach ($roomStudents[$row["Room_ID"]] as $student): ?>

                                <div class="result-item">

                                    <strong>Student ID:</strong>
                                    <?php echo e($student["Student_ID"]); ?><br>

                                    <strong>Name:</strong>
                                    <?php echo e($student["Student_Name"]); ?><br>

                                    <strong>Department:</strong>
                                    <?php echo e($student["Student_Department"]); ?><br>

                                    <strong>Semester:</strong>
                                    <?php echo e($student["Semester"]); ?><br>

                                    <strong>Allocation Date:</strong>
                                    <?php echo e($student["Allocation_Date"]); ?>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="result-item">
                                No students are currently allocated to this room.
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>


        <!-- APPLICATION RESULTS -->

        <?php if (!empty($applications)): ?>

            <div class="result-section">

                <h2>Application Records</h2>

                <?php foreach ($applications as $row): ?>

                    <div class="result-item">

                        <strong>Application ID:</strong>
                        <?php echo e($row["Application_ID"]); ?><br>

                        <strong>Student ID:</strong>
                        <?php echo e($row["Student_ID"]); ?><br>

                        <strong>Student Name:</strong>
                        <?php echo e($row["Student_Name"]); ?><br>

                        <strong>Date:</strong>
                        <?php echo e($row["Application_Date"]); ?><br>

                        <strong>Type:</strong>
                        <?php echo e($row["Application_Type"]); ?><br>

                        <strong>Reason:</strong>
                        <?php echo e($row["Application_Reason"]); ?><br>

                        <strong>Status:</strong>
                        <span class="status">
                            <?php echo e($row["Application_Status"]); ?>
                        </span><br>

                        <strong>Admin Remarks:</strong>
                        <?php echo e($row["Admin_Remarks"]); ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- PAYMENT RESULTS -->

        <?php if (!empty($payments)): ?>

            <div class="result-section">

                <h2>Payment Records</h2>

                <?php foreach ($payments as $row): ?>

                    <div class="result-item">

                        <strong>Payment ID:</strong>
                        <?php echo e($row["Payment_ID"]); ?><br>

                        <strong>Student ID:</strong>
                        <?php echo e($row["Student_ID"]); ?><br>

                        <strong>Student Name:</strong>
                        <?php echo e($row["Student_Name"]); ?><br>

                        <strong>Payment Type:</strong>
                        <?php echo e($row["Payment_Type"]); ?><br>

                        <strong>Amount:</strong>
                        ৳<?php echo number_format((float)$row["Amount"], 2); ?><br>

                        <strong>Payment Date:</strong>
                        <?php echo e($row["Payment_Date"]); ?><br>

                        <strong>Payment Method:</strong>
                        <?php echo e($row["Payment_Method"]); ?><br>

                        <strong>Payment Status:</strong>
                        <span class="status">
                            <?php echo e($row["Payment_Status"]); ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- NOTICE RESULTS -->

        <?php if (!empty($notices)): ?>

            <div class="result-section">

                <h2>Notice Records</h2>

                <?php foreach ($notices as $row): ?>

                    <div class="result-item">

                        <strong>Notice ID:</strong>
                        <?php echo e($row["Notice_ID"]); ?><br>

                        <strong>Title:</strong>
                        <?php echo e($row["Notice_Title"]); ?><br>

                        <strong>Content:</strong><br>
                        <?php echo nl2br(e($row["Notice_Content"])); ?><br>

                        <strong>Published Date:</strong>
                        <?php echo e($row["Publish_Date"]); ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- DATE ALLOCATION RESULTS -->

        <?php if (!empty($dateAllocations)): ?>

            <div class="result-section">

                <h2>Room Allocation Records</h2>

                <?php foreach ($dateAllocations as $row): ?>

                    <div class="result-item">

                        <strong>Allocation ID:</strong>
                        <?php echo e($row["Allocation_ID"]); ?><br>

                        <strong>Student ID:</strong>
                        <?php echo e($row["Student_ID"]); ?><br>

                        <strong>Student Name:</strong>
                        <?php echo e($row["Student_Name"]); ?><br>

                        <strong>Room ID:</strong>
                        <?php echo e($row["Room_ID"]); ?><br>

                        <strong>Room Number:</strong>
                        <?php echo e($row["Room_Number"]); ?><br>

                        <strong>Allocation Date:</strong>
                        <?php echo e($row["Allocation_Date"]); ?><br>

                        <strong>Status:</strong>
                        <?php echo e($row["Allocation_Status"]); ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>

</body>
</html>
