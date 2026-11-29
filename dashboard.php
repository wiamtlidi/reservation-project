
<?php

session_start();

require_once "config/database.php";
require_once "includes/header.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$user_name = $_SESSION["user_name"] ?? "User";

$sql = "SELECT
            reservations.id,
            reservations.start_datetime,
            reservations.end_datetime,
            reservations.status,
            rooms.name AS room_name
        FROM reservations
        INNER JOIN rooms
        ON reservations.room_id = rooms.id
        WHERE reservations.user_id = :user_id
        ORDER BY reservations.start_datetime DESC";

$stmt = $conn->prepare($sql);

$stmt->execute([
    ":user_id" => $user_id
]);

$reservations = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Dashboard - SPACEo.</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>

        body.dashboard-page {
            background: #f8f7f4;
            color: #222;
            font-family: Arial, sans-serif;
        }

        .dashboard-header {
            background: white;
            padding: 18px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 12px rgba(0,0,0,0.07);
        }

        .dashboard-header .logo {
            font-size: 27px;
            font-weight: bold;
            color: #222;
            text-decoration: none;
        }

        .dashboard-header .logo span {
            color: #7b9b7e;
        }

        .dashboard-nav {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .dashboard-nav a {
            text-decoration: none;
            color: #333;
            transition: 0.3s;
        }

        .dashboard-nav a:hover {
            color: #7b9b7e;
        }

        .dashboard-nav .logout {
            color: #c0392b;
        }

        .dashboard-container {
            max-width: 1100px;
            margin: 50px auto;
            padding: 20px;
        }

        .welcome {
            margin-bottom: 30px;
        }

        .welcome h1 {
            color: #304b3b;
            margin-bottom: 10px;
        }

        .welcome p {
            color: #666;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.04);
        }

        .card h2 {
            color: #304b3b;
        }

        .reservation {
            border: 1px solid #e5e9e0;
            padding: 20px;
            border-radius: 10px;
            margin-top: 15px;
            background: #fff;
        }

        .reservation h3 {
            margin-bottom: 12px;
            color: #304b3b;
        }

        .reservation p {
            margin: 8px 0;
            color: #666;
        }

        .status {
            display: inline-block;
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        .status.confirmed {
            background: #d1f5df;
            color: #13783b;
        }

        .status.pending {
            background: #fff0c2;
            color: #916300;
        }

        .status.cancelled {
            background: #ffe0e0;
            color: #c62828;
        }

        .btn {
            display: inline-block;
            background: #304b3b;
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 7px;
            margin-top: 15px;
            transition: 0.3s;
        }

        .btn:hover {
            background: #7b9b7e;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #777;
        }

        .cancel-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 11px 18px;
            border-radius: 7px;
            cursor: pointer;
            margin-top: 15px;
        }

        .cancel-btn:hover {
            background: #b02a37;
        }

        @media (max-width: 650px) {
            .dashboard-header {
                flex-direction: column;
                gap: 18px;
            }

            .dashboard-nav {
                flex-wrap: wrap;
                justify-content: center;
            }
        }

    </style>

</head>

<body class="dashboard-page">

<header class="dashboard-header">

    <a href="index.php" class="logo">
        SPACE<span>o.</span>
    </a>

    <nav class="dashboard-nav">
        <a href="index.php">Home</a>
        <a href="rooms.php">Explore Spaces</a>
        <a href="profile.php">Edit Profile</a>
        <a href="logout.php" class="logout">Logout</a>
    </nav>

</header>

<div class="dashboard-container">

    <div class="welcome">

        <h1>
            Welcome, <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?>!
        </h1>

        <p>Manage your reservations and discover your next workspace.</p>

        <a href="rooms.php" class="btn">Book a Room →</a>

    </div>

    <div class="card">

        <h2>My Reservations</h2>

        <?php if (count($reservations) > 0): ?>

            <?php foreach ($reservations as $reservation): ?>

                <div class="reservation">

                    <h3>
                        <?= htmlspecialchars($reservation["room_name"], ENT_QUOTES, 'UTF-8') ?>
                    </h3>

                    <p>
                        <strong>Start:</strong>
                        <?= date("d/m/Y H:i", strtotime($reservation["start_datetime"])) ?>
                    </p>

                    <p>
                        <strong>End:</strong>
                        <?= date("d/m/Y H:i", strtotime($reservation["end_datetime"])) ?>
                    </p>

                    <p>
                        <strong>Status:</strong>

                        <span class="status <?= htmlspecialchars($reservation["status"], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($reservation["status"], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </p>

                    <?php

                    $now = new DateTime(
                        "now",
                        new DateTimeZone("Africa/Casablanca")
                    );

                    $start = new DateTime($reservation["start_datetime"]);

                    ?>

                    <?php if (
                        in_array($reservation["status"], ["pending", "confirmed"]) &&
                        $start > $now
                    ): ?>

                        <form action="reservation_cancel.php" method="POST"
                              onsubmit="return confirm('Are you sure you want to cancel this reservation?');">

                            <input
                                type="hidden"
                                name="reservation_id"
                                value="<?= (int)$reservation["id"] ?>"
                            >

                            <button type="submit" class="cancel-btn">
                                Cancel Reservation
                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">

                <h3>No reservations yet.</h3>

                <p>You haven't booked any rooms.</p>

                <a href="rooms.php" class="btn">
                    Explore Rooms
                </a>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
