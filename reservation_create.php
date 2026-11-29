
<?php
date_default_timezone_set('Africa/Casablanca');

session_start();

require_once "config/database.php";
require_once "includes/header.php";

// 1. Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// 2. Check if form was submitted
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: rooms.php");
    exit();
}

// 3. Get form data
$user_id = $_SESSION["user_id"];

$room_id = filter_input(INPUT_POST, "room_id", FILTER_VALIDATE_INT);

$reservation_date = $_POST["reservation_date"] ?? "";
$start_time = $_POST["start_time"] ?? "";
$end_time = $_POST["end_time"] ?? "";

// Function to display errors
function showError($message) {
    echo "<h2>Reservation Error</h2>";
    echo "<p>" . htmlspecialchars($message, ENT_QUOTES, "UTF-8") . "</p>";
    echo '<a href="javascript:history.back()">Go Back</a>';
    exit();
}

// 4. Check required fields
if (!$room_id || empty($reservation_date) ||
    empty($start_time) || empty($end_time)) {

    showError("Please fill in all the fields.");
}

// 5. Validate date format
$date_object = DateTime::createFromFormat("!Y-m-d", $reservation_date);

if (!$date_object || $date_object->format("Y-m-d") !== $reservation_date) {
    showError("Invalid reservation date.");
}

// Check that date is not in the past
$today = date("Y-m-d");

if ($reservation_date < $today) {
    showError("You cannot book a date in the past.");
}

// 6. Validate time format
$start_object = DateTime::createFromFormat("!H:i", $start_time);
$end_object = DateTime::createFromFormat("!H:i", $end_time);

if (
    !$start_object ||
    !$end_object ||
    $start_object->format("H:i") !== $start_time ||
    $end_object->format("H:i") !== $end_time
) {
    showError("Invalid time.");
}

// Check that ending time is after starting time
if ($end_time <= $start_time) {
    showError("Ending time must be after starting time.");
}

// Check that starting time is in the future
$current_time = date("H:i");

if ($reservation_date === $today && $start_time <= $current_time) {
    showError("Please choose a future starting time.");
}

// 7. Combine date and time
$start_datetime = $reservation_date . " " . $start_time . ":00";
$end_datetime = $reservation_date . " " . $end_time . ":00";

try {

    // 8. Check if room exists and is active
    $sql = "SELECT id FROM rooms
            WHERE id = :room_id
            AND is_active = 1";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ":room_id" => $room_id
    ]);

    if (!$stmt->fetch()) {
        showError("This room is not available.");
    }

    // 9. Check if room is already reserved
    $sql = "SELECT id FROM reservations
            WHERE room_id = :room_id
            AND status IN ('pending', 'confirmed')
            AND start_datetime < :end_datetime
            AND end_datetime > :start_datetime";

    $check = $conn->prepare($sql);

    $check->execute([
        ":room_id" => $room_id,
        ":end_datetime" => $end_datetime,
        ":start_datetime" => $start_datetime
    ]);

    $conflict = $check->fetch();

    if ($conflict) {
        showError("Sorry, this room is already booked during this time.");
    }

    // 10. Insert reservation into database
    $sql = "INSERT INTO reservations
            (user_id, room_id, start_datetime, end_datetime, status)
            VALUES
            (:user_id, :room_id, :start_datetime, :end_datetime, 'confirmed')";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ":user_id" => $user_id,
        ":room_id" => $room_id,
        ":start_datetime" => $start_datetime,
        ":end_datetime" => $end_datetime
    ]);

    // 11. Display confirmation page
    ?>

    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>Reservation Confirmed - Spaceo</title>

        <style>
            * {
                box-sizing: border-box;
            }

            body {
                background: #f4f6fa;
                font-family: Arial, sans-serif;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                padding: 20px;
            }

            .box {
                background: white;
                padding: 40px;
                border-radius: 15px;
                text-align: center;
                max-width: 450px;
                width: 100%;
                box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            }

            h1 {
                color: #187a35;
            }

            p {
                color: #555;
                line-height: 1.7;
            }

            a {
                display: inline-block;
                margin-top: 20px;
                padding: 13px 25px;
                background: #263b5e;
                color: white;
                text-decoration: none;
                border-radius: 7px;
            }
        </style>
    </head>

    <body>

        <div class="box">

            <h1>✓ Reservation Confirmed!</h1>

            <p>Your reservation has been successfully created.</p>

            <p>Your booking is now confirmed.</p>

            <a href="dashboard.php">View My Reservations</a>

        </div>

    </body>
    </html>

    <?php

} catch (PDOException $e) {

    // Display detailed error while developing
    showError("Database error: " . $e->getMessage());

}

?>
