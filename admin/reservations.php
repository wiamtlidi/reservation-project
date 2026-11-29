
<?php

session_start();

require_once "../config/database.php";
require_once "../includes/header.php";
// ========================================
// 1. Vérifier les droits administrateur
// ========================================

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit();
}

// ========================================
// 2. Fonction de sécurité
// ========================================

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

$message = "";

// ========================================
// 3. Modifier le statut d'une réservation
// ========================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["reservation_id"], $_POST["status"])
) {

    $reservation_id = filter_var(
        $_POST["reservation_id"],
        FILTER_VALIDATE_INT
    );

    $newStatus = $_POST["status"];

    $allowedStatuses = [
        "pending",
        "confirmed",
        "cancelled"
    ];

    if (
        $reservation_id &&
        in_array($newStatus, $allowedStatuses, true)
    ) {

        $sql = "UPDATE reservations
                SET status = :status
                WHERE id = :id";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ":status" => $newStatus,
            ":id" => $reservation_id
        ]);

        if ($stmt->rowCount() > 0) {
            $message = "Reservation status updated successfully!";
        } else {
            $message = "No changes were made.";
        }

    } else {
        $message = "Invalid reservation or status.";
    }
}

// ========================================
// 4. Récupérer toutes les réservations
// ========================================

$sql = "SELECT
            reservations.id,
            reservations.start_datetime,
            reservations.end_datetime,
            reservations.status,
            users.full_name AS user_name,
            users.email AS user_email,
            rooms.name AS room_name

        FROM reservations

        INNER JOIN users
            ON reservations.user_id = users.id

        INNER JOIN rooms
            ON reservations.room_id = rooms.id

        ORDER BY reservations.start_datetime DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();

$reservations = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Reservations | Admin Spaceo</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            background: #f5f6fa;
            font-family: Arial, sans-serif;
        }

        .reservations-container {
            max-width: 1200px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .reservations-container h1 {
            margin-bottom: 10px;
        }

        .description {
            color: #777;
            margin-bottom: 30px;
        }

        .message {
            background: #e8f5e9;
            color: #1b5e20;
            padding: 14px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .table-container {
            background: white;
            border-radius: 10px;
            overflow-x: auto;
            box-shadow: 0 3px 15px rgba(0,0,0,0.04);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #f8f8f8;
            font-size: 13px;
            color: #555;
        }

        td {
            font-size: 14px;
        }

        .member-name {
            font-weight: bold;
            color: #222;
        }

        .member-email {
            color: #888;
            font-size: 12px;
        }

        .status-form select {
            padding: 9px;
            border: 1px solid #ddd;
            border-radius: 6px;
            cursor: pointer;
            background: white;
        }

        .empty-message {
            text-align: center;
            padding: 30px;
            color: #777;
        }

    </style>

</head>

<body>

<!-- ========================================
     NAVIGATION
========================================= -->

<header class="navbar">

    <a href="../index.php" class="logo">
        SPACE<span>o</span>
    </a>

    <ul class="nav-links">

        <li>
            <a href="dashboard.php">Dashboard</a>
        </li>

        <li>
            <a href="rooms.php">Spaces</a>
        </li>

        <li>
            <a href="add-room.php">Add Space</a>
        </li>

        <li>
            <a href="reservations.php">Reservations</a>
        </li>

        <li>
            <a href="users.php">Users</a>
        </li>

    </ul>

    <div class="nav-buttons">

        <a href="../logout.php" class="signup-btn">
            Logout
        </a>

    </div>

</header>


<!-- ========================================
     RESERVATIONS MANAGEMENT
========================================= -->

<main class="reservations-container">

    <h1>All Reservations</h1>

    <p class="description">
        View and manage all customer reservations.
    </p>


    <!-- SUCCESS OR ERROR MESSAGE -->

    <?php if ($message !== ""): ?>

        <div class="message">
            <?= e($message) ?>
        </div>

    <?php endif; ?>


    <!-- RESERVATIONS TABLE -->

    <div class="table-container">

        <table>

            <thead>

                <tr>

                    <th>Member</th>

                    <th>Space</th>

                    <th>Date</th>

                    <th>Time</th>

                    <th>Status</th>

                </tr>

            </thead>


            <tbody>

                <?php if (count($reservations) > 0): ?>

                    <?php foreach ($reservations as $reservation): ?>

                        <tr>

                            <!-- MEMBER -->

                            <td>

                                <div class="member-name">
                                    <?= e($reservation["user_name"]) ?>
                                </div>

                                <div class="member-email">
                                    <?= e($reservation["user_email"]) ?>
                                </div>

                            </td>


                            <!-- ROOM -->

                            <td>
                                <?= e($reservation["room_name"]) ?>
                            </td>


                            <!-- DATE -->

                            <td>
                                <?= e(
                                    date(
                                        "d/m/Y",
                                        strtotime($reservation["start_datetime"])
                                    )
                                ) ?>
                            </td>


                            <!-- TIME -->

                            <td>

                                <?= e(
                                    date(
                                        "H:i",
                                        strtotime($reservation["start_datetime"])
                                    )
                                ) ?>

                                -

                                <?= e(
                                    date(
                                        "H:i",
                                        strtotime($reservation["end_datetime"])
                                    )
                                ) ?>

                            </td>


                            <!-- STATUS -->

                            <td>

                                <form
                                    method="POST"
                                    class="status-form"
                                >

                                    <input
                                        type="hidden"
                                        name="reservation_id"
                                        value="<?= (int)$reservation["id"] ?>"
                                    >

                                    <select
                                        name="status"
                                        onchange="this.form.submit()"
                                    >

                                        <option
                                            value="pending"
                                            <?= $reservation["status"] === "pending" ? "selected" : "" ?>
                                        >
                                            Pending
                                        </option>

                                        <option
                                            value="confirmed"
                                            <?= $reservation["status"] === "confirmed" ? "selected" : "" ?>
                                        >
                                            Confirmed
                                        </option>

                                        <option
                                            value="cancelled"
                                            <?= $reservation["status"] === "cancelled" ? "selected" : "" ?>
                                        >
                                            Cancelled
                                        </option>

                                    </select>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="5" class="empty-message">
                            No reservations found.
                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</main>

</body>
</html>
