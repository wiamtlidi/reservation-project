
<?php
session_start();

require_once "../config/database.php";

// Vérifier que l'utilisateur est admin
if (!isset($_SESSION["user_id"]) || ($_SESSION["user_role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

// Fonction pour sécuriser l'affichage
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$message = "";

// TRAITEMENT DES ACTIONS
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";
    $room_id = (int)($_POST["room_id"] ?? 0);

    // SUPPRIMER UN ESPACE
    if ($action === "delete_room" && $room_id > 0) {

        $checkRoom = $conn->prepare(
            "SELECT id, image_url FROM rooms WHERE id = :id"
        );
        $checkRoom->execute(["id" => $room_id]);
        $roomToDelete = $checkRoom->fetch();

        if (!$roomToDelete) {

            header("Location: rooms.php?delete=notfound");
            exit();

        } else {

            $check = $conn->prepare(
                "SELECT COUNT(*) FROM reservations WHERE room_id = :id"
            );

            $check->execute(["id" => $room_id]);
            $reservationCount = (int)$check->fetchColumn();

            if ($reservationCount > 0) {

                header("Location: rooms.php?delete=reserved");
                exit();

            } else {

                $delete = $conn->prepare(
                    "DELETE FROM rooms WHERE id = :id"
                );

                $delete->execute(["id" => $room_id]);

                if (!empty($roomToDelete["image_url"])) {
                    $imagePath = "../" . $roomToDelete["image_url"];

                    if (is_file($imagePath)) {
                        unlink($imagePath);
                    }
                }

                header("Location: rooms.php?delete=success");
                exit();
            }
        }
    }

    // UPLOAD IMAGE
    if ($action === "upload_image" && $room_id > 0) {

        if (
            !isset($_FILES["room_image"]) ||
            $_FILES["room_image"]["error"] !== UPLOAD_ERR_OK
        ) {

            $message = "Erreur pendant l'envoi de l'image.";

        } else {

            $file = $_FILES["room_image"];

            if ($file["size"] > 5 * 1024 * 1024) {

                $message = "L'image ne doit pas dépasser 5 MB.";

            } else {

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file["tmp_name"]);

                $allowed = [
                    "image/jpeg" => "jpg",
                    "image/png"  => "png",
                    "image/webp" => "webp"
                ];

                if (!isset($allowed[$mime])) {

                    $message = "Format invalide. Utilise JPG, PNG ou WEBP.";

                } else {

                    $check = $conn->prepare(
                        "SELECT id FROM rooms WHERE id = :id"
                    );

                    $check->execute(["id" => $room_id]);

                    if (!$check->fetch()) {

                        $message = "Salle introuvable.";

                    } else {

                        $extension = $allowed[$mime];

                        $fileName = "room_" . $room_id . "_" .
                                    bin2hex(random_bytes(8)) . "." . $extension;

                        $uploadDir = "../assets/images/";

                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }

                        $destination = $uploadDir . $fileName;

                        if (move_uploaded_file($file["tmp_name"], $destination)) {

                            $imagePath = "assets/images/" . $fileName;

                            $update = $conn->prepare(
                                "UPDATE rooms
                                 SET image_url = :image
                                 WHERE id = :id"
                            );

                            $update->execute([
                                "image" => $imagePath,
                                "id" => $room_id
                            ]);

                            header("Location: rooms.php?upload=success");
                            exit();

                        } else {

                            $message = "Impossible d'enregistrer l'image.";
                        }
                    }
                }
            }
        }
    }

    // ACTIVER OU DESACTIVER UNE SALLE
    if ($action === "toggle_status" && $room_id > 0) {

        $status = (int)($_POST["status"] ?? 0);

        $update = $conn->prepare(
            "UPDATE rooms
             SET is_active = :status
             WHERE id = :id"
        );

        $update->execute([
            "status" => $status,
            "id" => $room_id
        ]);

        header("Location: rooms.php");
        exit();
    }
}

// MESSAGES
if (isset($_GET["upload"]) && $_GET["upload"] === "success") {
    $message = "Image téléchargée avec succès !";
}

if (isset($_GET["delete"])) {

    if ($_GET["delete"] === "success") {
        $message = "Room deleted successfully!";
    }

    if ($_GET["delete"] === "reserved") {
        $message = "This room cannot be deleted because it has reservations.";
    }

    if ($_GET["delete"] === "notfound") {
        $message = "Room not found.";
    }
}

// RECUPERER LES SALLES
$sql = "SELECT id, name, description, capacity,
               image_url, is_active
        FROM rooms
        ORDER BY id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();

$rooms = $stmt->fetchAll();

// STATISTIQUES
$totalRooms = count($rooms);
$activeRooms = 0;
$inactiveRooms = 0;

foreach ($rooms as $room) {

    if ($room["is_active"]) {
        $activeRooms++;
    } else {
        $inactiveRooms++;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Rooms - Spaceo</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            background: #f8f7f4;
        }

        .rooms-container {
            padding: 35px 5%;
        }

        /* BACK TO DASHBOARD */
        .back-dashboard {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 25px;
            color: #304b3b;
            text-decoration: none;
            font-size: 15px;
            font-weight: 600;
            transition: 0.3s ease;
        }

        .back-dashboard:hover {
            color: #7b9b7e;
            transform: translateX(-5px);
        }

        .back-dashboard .arrow {
            font-size: 21px;
        }

        /* PAGE TITLE */
        .rooms-container h1 {
            color: #304b3b;
            margin-bottom: 10px;
        }

        .rooms-container > p {
            color: #777;
            margin-bottom: 20px;
        }

        /* TABLE */
        .rooms-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            margin-top: 25px;
            border-radius: 10px;
            overflow: hidden;
        }

        .rooms-table th,
        .rooms-table td {
            padding: 14px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        .rooms-table th {
            background: #304b3b;
            color: white;
        }

        .rooms-table tbody tr:hover {
            background: #f5f8f5;
        }

        .room-image {
            width: 90px;
            height: 65px;
            object-fit: cover;
            border-radius: 7px;
        }

        .no-image {
            color: #999;
            font-size: 13px;
        }

        /* STATISTICS */
        .stats {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin: 20px 0;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            min-width: 130px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border-left: 4px solid #7b9b7e;
        }

        .stat-card h3 {
            color: #304b3b;
        }

        /* STATUS */
        .status-active {
            color: #527c5a;
            font-weight: bold;
        }

        .status-inactive {
            color: #8a987d;
            font-weight: bold;
        }

        /* ALL ACTION BUTTONS */
        .action-btn,
        .edit-btn {
            display: inline-block;
            padding: 9px 13px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            margin: 3px;
            transition: 0.3s ease;
        }

        /* EDIT BUTTON */
        .edit-btn {
            background: #304b3b;
            color: white;
        }

        .edit-btn:hover {
            background: #243a2d;        
        }
        /* UPLOAD BUTTON */
        .upload-btn {
            background: #b58b65;
            color: white;
        }

        .upload-btn:hover {
            background: #98724f;
        }

        /* ACTIVATE BUTTON */
        .activate-btn {
            background: #7b9b7e;
            color: white;
        }

        .activate-btn:hover {
            background: #648568;
        }

        /* DEACTIVATE BUTTON */
        .deactivate-btn {
            background: #d6b56d;
            color: #304b3b;
        }

        .deactivate-btn:hover {
            background: #c2a052;
        }

        /* DELETE BUTTON */
        .delete-btn {
            background: #b76e5d;
            color: white;
        }

        .delete-btn:hover {
            background: #995747;
        }

        /* MESSAGE */
        .message {
            padding: 12px;
            background: #e8f1e8;
            color: #304b3b;
            border-radius: 6px;
            margin: 15px 0;
        }

        .upload-form {
            margin: 5px 0;
        }

        /* RESPONSIVE */
        @media (max-width: 900px) {

            .rooms-container {
                overflow-x: auto;
            }

            .rooms-table {
                min-width: 850px;
            }
        }

    </style>
</head>

<body>

<div class="rooms-container">

    <!-- BACK TO DASHBOARD -->
    <a href="dashboard.php" class="back-dashboard">
        <span class="arrow">←</span>
        Back to Dashboard
    </a>

    <h1>Manage Rooms</h1>

    <p>Manage all the rooms available on Spaceo.</p>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <!-- STATISTICS -->
    <div class="stats">

        <div class="stat-card">
            <h3><?= $totalRooms ?></h3>
            <p>Total Rooms</p>
        </div>

        <div class="stat-card">
            <h3><?= $activeRooms ?></h3>
            <p>Active Rooms</p>
        </div>

        <div class="stat-card">
            <h3><?= $inactiveRooms ?></h3>
            <p>Inactive Rooms</p>
        </div>

    </div>

    <!-- ROOMS TABLE -->
    <table class="rooms-table">

        <thead>
            <tr>
                <th>ID</th>
                <th>Image</th>
                <th>Space Name</th>
                <th>Description</th>
                <th>Capacity</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

        <?php if (count($rooms) > 0): ?>

            <?php foreach ($rooms as $room): ?>

                <tr>

                    <td><?= (int)$room["id"] ?></td>

                    <td>
                        <?php if (!empty($room["image_url"])): ?>
                            <img
                                src="../<?= e($room["image_url"]) ?>"
                                class="room-image"
                                alt="<?= e($room["name"]) ?>"
                            >
                        <?php else: ?>
                            <span class="no-image">No image</span>
                        <?php endif; ?>
                    </td>

                    <td><?= e($room["name"]) ?></td>

                    <td><?= e($room["description"]) ?></td>

                    <td><?= (int)$room["capacity"] ?> persons</td>

                    <td>
                        <?php if ($room["is_active"]): ?>
                            <span class="status-active">Active</span>
                        <?php else: ?>
                            <span class="status-inactive">Inactive</span>
                        <?php endif; ?>
                    </td>

                    <td>

                        <!-- EDIT -->
                        <a
                            href="edit-room.php?id=<?= (int)$room["id"] ?>"
                            class="edit-btn"
                        >
                            Edit
                        </a>

                        <!-- UPLOAD IMAGE -->
                        <form
                            method="POST"
                            enctype="multipart/form-data"
                            class="upload-form"
                        >

                            <input
                                type="hidden"
                                name="room_id"
                                value="<?= (int)$room["id"] ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="upload_image"
                            >

                            <input
                                type="file"
                                name="room_image"
                                id="room-image-<?= (int)$room["id"] ?>"
                                accept="image/jpeg,image/png,image/webp"
                                required
                                hidden
                                onchange="this.form.submit()"
                            >

                            <label
                                for="room-image-<?= (int)$room["id"] ?>"
                                class="action-btn upload-btn"
                            >
                                Upload Image
                            </label>

                        </form>

                        <!-- ACTIVATE / DEACTIVATE -->
                        <form method="POST">

                            <input
                                type="hidden"
                                name="room_id"
                                value="<?= (int)$room["id"] ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="toggle_status"
                            >

                            <?php if ($room["is_active"]): ?>

                                <input
                                    type="hidden"
                                    name="status"
                                    value="0"
                                >

                                <button
                                    type="submit"
                                    class="action-btn deactivate-btn"
                                >
                                    Deactivate
                                </button>

                            <?php else: ?>

                                <input
                                    type="hidden"
                                    name="status"
                                    value="1"
                                >

                                <button
                                    type="submit"
                                    class="action-btn activate-btn"
                                >
                                    Activate
                                </button>

                            <?php endif; ?>

                        </form>

                        <!-- DELETE -->
                        <form
                            method="POST"
                            onsubmit="return confirm('Are you sure you want to delete this room?');"
                        >

                            <input
                                type="hidden"
                                name="room_id"
                                value="<?= (int)$room["id"] ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="delete_room"
                            >

                            <button
                                type="submit"
                                class="action-btn delete-btn"
                            >
                                Delete
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endforeach; ?>

        <?php else: ?>

            <tr>
                <td colspan="7">No rooms found.</td>
            </tr>

        <?php endif; ?>

        </tbody>

    </table>

</div>

</body>
</html>
