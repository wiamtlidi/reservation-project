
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

// ========================================
// 3. Récupérer les statistiques
// ========================================

// Nombre total de salles
$sql = "SELECT COUNT(*) FROM rooms";
$totalSpaces = (int)$conn->query($sql)->fetchColumn();

// Nombre total d'utilisateurs
$sql = "SELECT COUNT(*) FROM users";
$totalUsers = (int)$conn->query($sql)->fetchColumn();

// Nombre total de réservations
$sql = "SELECT COUNT(*) FROM reservations";
$totalBookings = (int)$conn->query($sql)->fetchColumn();

// Nombre de réservations confirmées
$sql = "SELECT COUNT(*)
        FROM reservations
        WHERE status = 'confirmed'";

$totalConfirmed = (int)$conn->query($sql)->fetchColumn();

// Nombre de réservations annulées
$sql = "SELECT COUNT(*)
        FROM reservations
        WHERE status = 'cancelled'";

$totalCancelled = (int)$conn->query($sql)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Spaceo</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f5f6fa;
            font-family: Arial, sans-serif;
        }

        .admin-container {
            max-width: 1200px;
            margin: 50px auto;
            padding: 0 25px;
        }

        .admin-title {
            margin-bottom: 10px;
            color: #222;
        }

        .admin-description {
            color: #777;
            margin-bottom: 35px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
        }

        .stat-card {
            background: white;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.04);
        }

        .stat-card p {
            color: #777;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 0 0 15px;
        }

        .stat-card h2 {
            font-size: 32px;
            margin: 0;
            color: #222;
        }

        .admin-links {
            margin-top: 35px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .admin-link-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            text-decoration: none;
            color: #222;
            box-shadow: 0 3px 15px rgba(0,0,0,0.04);
            transition: 0.2s;
        }

        .admin-link-card:hover {
            transform: translateY(-4px);
        }

        .admin-link-card h3 {
            margin-top: 0;
        }

        .admin-link-card p {
            color: #777;
            font-size: 14px;
        }

        .admin-link-card span {
            font-weight: bold;
            color: #222;
        }

        @media (max-width: 800px) {
            .stats-grid,
            .admin-links {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 550px) {
            .stats-grid,
            .admin-links {
                grid-template-columns: 1fr;
            }
        }

    </style>

</head>

<body>

<!-- ========================================
     NAVIGATION BAR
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
     ADMIN DASHBOARD
========================================= -->

<main class="admin-container">

    <h1 class="admin-title">
        Admin Console
    </h1>

    <p class="admin-description">
        Overview of spaces, users and reservations.
    </p>


    <!-- STATISTICS -->

    <div class="stats-grid">

        <!-- Total Spaces -->

        <div class="stat-card">

            <p>TOTAL SPACES</p>

            <h2>
                <?= $totalSpaces ?>
            </h2>

        </div>


        <!-- Total Users -->

        <div class="stat-card">

            <p>TOTAL USERS</p>

            <h2>
                <?= $totalUsers ?>
            </h2>

        </div>


        <!-- Total Reservations -->

        <div class="stat-card">

            <p>TOTAL RESERVATIONS</p>

            <h2>
                <?= $totalBookings ?>
            </h2>

        </div>


        <!-- Confirmed Reservations -->

        <div class="stat-card">

            <p>CONFIRMED RESERVATIONS</p>

            <h2>
                <?= $totalConfirmed ?>
            </h2>

        </div>


        <!-- Cancelled Reservations -->

        <div class="stat-card">

            <p>CANCELLED RESERVATIONS</p>

            <h2>
                <?= $totalCancelled ?>
            </h2>

        </div>

    </div>


    <!-- ADMIN MANAGEMENT LINKS -->

    <div class="admin-links">

        <a href="rooms.php" class="admin-link-card">

            <h3>Manage Spaces</h3>

            <p>
                View, edit and manage all available rooms.
            </p>

            <span>Manage Rooms →</span>

        </a>


        <a href="add-room.php" class="admin-link-card">

            <h3>Add New Space</h3>

            <p>
                Add a new meeting room or workspace.
            </p>

            <span>Add Space →</span>

        </a>


        <a href="reservations.php" class="admin-link-card">

            <h3>Manage Reservations</h3>

            <p>
                View and manage customer reservations.
            </p>

            <span>View Reservations →</span>

        </a>


        <a href="users.php" class="admin-link-card">

            <h3>Manage Users</h3>

            <p>
                View registered users and their accounts.
            </p>

            <span>View Users →</span>

        </a>

    </div>

</main>

</body>

</html>
