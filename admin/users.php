
<?php

session_start();

require_once "../config/database.php";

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
// 3. MODIFIER LE ROLE D'UN UTILISATEUR
// ========================================

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $userId = filter_input(INPUT_POST, "user_id", FILTER_VALIDATE_INT);
    $newRole = $_POST["role"] ?? "";

    // Vérifier les données
    if (!$userId || !in_array($newRole, ["user", "admin"], true)) {

        $message = "Invalid information.";

    } 
    // Empêcher l'administrateur de modifier son propre rôle
    elseif ($userId === (int)$_SESSION["user_id"]) {

        $message = "You cannot change your own role.";

    } 
    else {

        // Vérifier que l'utilisateur existe
        $checkSql = "SELECT id FROM users WHERE id = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->execute([$userId]);

        if ($checkStmt->fetch()) {

            // Modifier le rôle
            $updateSql = "UPDATE users SET role = ? WHERE id = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->execute([$newRole, $userId]);

            $message = "User role updated successfully!";

        } else {

            $message = "User not found.";

        }
    }
}

// ========================================
// 4. Récupérer tous les utilisateurs
// ========================================

$sql = "SELECT id, full_name, email, role, created_at
        FROM users
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();

$users = $stmt->fetchAll();

// Statistiques
$totalUsers = count($users);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Users | Admin Spaceo</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            background: #f5f6fa;
            font-family: Arial, sans-serif;
        }

        .users-container {
            max-width: 1200px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .users-description {
            color: #777;
            margin-bottom: 30px;
        }

        .users-summary {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.04);
        }

        .users-summary p {
            color: #777;
            margin: 0 0 8px;
            font-size: 13px;
            font-weight: bold;
        }

        .users-summary h2 {
            margin: 0;
            font-size: 30px;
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
            min-width: 800px;
        }

        th, td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #f8f8f8;
            color: #555;
            font-size: 13px;
        }

        td {
            font-size: 14px;
        }

        .role {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .user-role {
            background: #e3f2fd;
            color: #1565c0;
        }

        .admin-role {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .empty-message {
            text-align: center;
            padding: 30px;
            color: #777;
        }

        /* MESSAGE */

        .success-message {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .error-message {
            background: #ffebee;
            color: #c62828;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        /* ROLE BUTTON */

        .role-btn {
            border: none;
            padding: 9px 14px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
        }

        .make-admin {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .make-user {
            background: #e3f2fd;
            color: #1565c0;
        }

        .role-btn:hover {
            opacity: 0.8;
        }

        .disabled-text {
            color: #999;
            font-size: 12px;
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
     USERS MANAGEMENT
========================================= -->

<main class="users-container">

    <h1>Manage Users</h1>

    <p class="users-description">
        View all registered members and administrators.
    </p>


    <!-- MESSAGE -->

    <?php if ($message !== ""): ?>

        <div class="<?= strpos($message, 'successfully') !== false
            ? 'success-message'
            : 'error-message' ?>">

            <?= e($message) ?>

        </div>

    <?php endif; ?>


    <!-- TOTAL USERS -->

    <div class="users-summary">

        <p>TOTAL REGISTERED USERS</p>

        <h2><?= $totalUsers ?></h2>

    </div>


    <!-- USERS TABLE -->

    <div class="table-container">

        <table>

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Full Name</th>

                    <th>Email Address</th>

                    <th>Role</th>

                    <th>Registration Date</th>

                    <th>Action</th>

                </tr>

            </thead>


            <tbody>

                <?php if (count($users) > 0): ?>

                    <?php foreach ($users as $user): ?>

                        <tr>

                            <td>
                                <?= (int)$user["id"] ?>
                            </td>

                            <td>
                                <strong>
                                    <?= e($user["full_name"]) ?>
                                </strong>
                            </td>

                            <td>
                                <?= e($user["email"]) ?>
                            </td>

                            <td>

                                <?php if ($user["role"] === "admin"): ?>

                                    <span class="role admin-role">
                                        Admin
                                    </span>

                                <?php else: ?>

                                    <span class="role user-role">
                                        User
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= e(
                                    date(
                                        "d/m/Y",
                                        strtotime($user["created_at"])
                                    )
                                ) ?>
                            </td>

                            <!-- ACTION -->

                            <td>

                                <?php if ((int)$user["id"] !== (int)$_SESSION["user_id"]): ?>

                                    <form method="POST">

                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= (int)$user["id"] ?>"
                                        >

                                        <?php if ($user["role"] === "admin"): ?>

                                            <input
                                                type="hidden"
                                                name="role"
                                                value="user"
                                            >

                                            <button
                                                type="submit"
                                                class="role-btn make-user"
                                                onclick="return confirm('Are you sure you want to remove admin privileges from this user?')"
                                            >
                                                Make User
                                            </button>

                                        <?php else: ?>

                                            <input
                                                type="hidden"
                                                name="role"
                                                value="admin"
                                            >

                                            <button
                                                type="submit"
                                                class="role-btn make-admin"
                                                onclick="return confirm('Are you sure you want to make this user an admin?')"
                                            >
                                                Make Admin
                                            </button>

                                        <?php endif; ?>

                                    </form>

                                <?php else: ?>

                                    <span class="disabled-text">
                                        Current account
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="6" class="empty-message">
                            No users found.
                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</main>

</body>

</html>
