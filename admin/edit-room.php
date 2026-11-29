
<?php

session_start();

require_once "../config/database.php";
require_once "../includes/header.php";
// 1. Vérifier les droits administrateur
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit();
}

// 2. Fonction de sécurité
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// 3. Récupérer l'ID de l'espace
$room_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$room_id) {
    die("Invalid space ID.");
}

// 4. Récupérer l'espace
$stmt = $conn->prepare("SELECT * FROM rooms WHERE id = :id");
$stmt->execute([":id" => $room_id]);
$room = $stmt->fetch();

if (!$room) {
    die("Space not found.");
}

// 5. Récupérer les catégories
$stmt = $conn->prepare("SELECT id, name FROM categories ORDER BY name ASC");
$stmt->execute();
$categories = $stmt->fetchAll();

$error = "";
$success = "";

// 6. Traiter le formulaire
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $category_id = filter_var($_POST["category_id"] ?? "", FILTER_VALIDATE_INT);
    $description = trim($_POST["description"] ?? "");
    $capacity = filter_var($_POST["capacity"] ?? "", FILTER_VALIDATE_INT);
    $hourly_price = $_POST["hourly_price"] ?? "";
    $equipment = trim($_POST["equipment"] ?? "");

    $image_url = $room["image_url"];

    // Vérifications
    if ($name === "") {
        $error = "Please enter the space name.";
    } elseif (!$category_id) {
        $error = "Please select a category.";
    } elseif (!$capacity || $capacity < 1) {
        $error = "Capacity must be at least 1.";
    } elseif (!is_numeric($hourly_price) || $hourly_price < 0) {
        $error = "Please enter a valid hourly price.";
    }

    // Vérifier que la catégorie existe
    if ($error === "") {
        $stmt = $conn->prepare("SELECT id FROM categories WHERE id = :id");
        $stmt->execute([":id" => $category_id]);

        if (!$stmt->fetch()) {
            $error = "Selected category does not exist.";
        }
    }

    // Vérifier le nom en double
    if ($error === "") {
        $stmt = $conn->prepare(
            "SELECT id FROM rooms
             WHERE name = :name AND id != :id"
        );

        $stmt->execute([
            ":name" => $name,
            ":id" => $room_id
        ]);

        if ($stmt->fetch()) {
            $error = "Another space already has this name.";
        }
    }

    // 7. Télécharger une nouvelle image si elle est sélectionnée
    if (
        $error === "" &&
        isset($_FILES["room_image"]) &&
        $_FILES["room_image"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES["room_image"]["error"] !== UPLOAD_ERR_OK) {
            $error = "Image upload failed.";
        } elseif ($_FILES["room_image"]["size"] > 5 * 1024 * 1024) {
            $error = "Image must not exceed 5 MB.";
        } else {

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES["room_image"]["tmp_name"]);
            finfo_close($finfo);

            $allowedTypes = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            if (!isset($allowedTypes[$mime])) {
                $error = "Only JPG, PNG and WEBP images are allowed.";
            } else {

                $uploadDir = __DIR__ . "/../assets/images/";

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $fileName = "room_" . $room_id . "_" .
                    bin2hex(random_bytes(8)) . "." .
                    $allowedTypes[$mime];

                $destination = $uploadDir . $fileName;

                if (move_uploaded_file(
                    $_FILES["room_image"]["tmp_name"],
                    $destination
                )) {
                    $image_url = "assets/images/" . $fileName;
                } else {
                    $error = "Unable to save the image.";
                }
            }
        }
    }

    // 8. Enregistrer les modifications
    if ($error === "") {

        $sql = "UPDATE rooms SET
                    name = :name,
                    category_id = :category_id,
                    description = :description,
                    capacity = :capacity,
                    hourly_price = :hourly_price,
                    equipment = :equipment,
                    image_url = :image_url
                WHERE id = :id";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ":name" => $name,
            ":category_id" => $category_id,
            ":description" => $description,
            ":capacity" => $capacity,
            ":hourly_price" => $hourly_price,
            ":equipment" => $equipment,
            ":image_url" => $image_url,
            ":id" => $room_id
        ]);

        header("Location: rooms.php?updated=success");
        exit();
    }
}

// 9. Valeurs à afficher dans le formulaire
$formName = $_POST["name"] ?? $room["name"];
$formCategory = $_POST["category_id"] ?? $room["category_id"];
$formDescription = $_POST["description"] ?? $room["description"];
$formCapacity = $_POST["capacity"] ?? $room["capacity"];
$formPrice = $_POST["hourly_price"] ?? $room["hourly_price"];
$formEquipment = $_POST["equipment"] ?? $room["equipment"];

$imageSrc = "";

if (!empty($room["image_url"])) {
    $imageSrc = preg_match("/^https?:\/\//i", $room["image_url"])
        ? $room["image_url"]
        : "../" . $room["image_url"];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Space | Espaceo Admin</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            background: #f5f6fa;
            font-family: Arial, sans-serif;
        }

        .edit-container {
            max-width: 750px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
        }

        .edit-container h1 {
            margin-bottom: 10px;
        }

        .description {
            color: #777;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .current-image {
            width: 180px;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
            display: block;
            margin-bottom: 12px;
        }

        .save-btn {
            background: #222;
            color: white;
            padding: 13px 22px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
        }

        .save-btn:hover {
            background: #444;
        }

        .back-btn {
            display: inline-block;
            margin-left: 10px;
            color: #555;
            text-decoration: none;
        }

        .error {
            background: #ffebee;
            color: #c62828;
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

    </style>

</head>

<body>

<header class="navbar">

    <a href="../index.php" class="logo">
        SPACE<span>o</span>
    </a>

    <ul class="nav-links">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="rooms.php">Spaces</a></li>
        <li><a href="add-room.php">Add Space</a></li>
        <li><a href="reservations.php">Reservations</a></li>
        <li><a href="users.php">Users</a></li>
    </ul>

    <div class="nav-buttons">
        <a href="../logout.php" class="signup-btn">Logout</a>
    </div>

</header>


<main class="edit-container">

    <h1>Edit Space</h1>

    <p class="description">
        Update the information and image of this space.
    </p>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>


    <form method="POST" enctype="multipart/form-data">

        <div class="form-group">

            <label>Space Name</label>

            <input
                type="text"
                name="name"
                value="<?= e($formName) ?>"
                required
            >

        </div>


        <div class="form-group">

            <label>Category</label>

            <select name="category_id" required>

                <option value="">Select a category</option>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= (int)$category["id"] ?>"
                        <?= (string)$formCategory === (string)$category["id"] ? "selected" : "" ?>
                    >
                        <?= e($category["name"]) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <div class="form-group">

            <label>Description</label>

            <textarea name="description"><?= e($formDescription) ?></textarea>

        </div>


        <div class="form-group">

            <label>Capacity (persons)</label>

            <input
                type="number"
                name="capacity"
                min="1"
                value="<?= e($formCapacity) ?>"
                required
            >

        </div>


        <div class="form-group">

            <label>Price per Hour (DH)</label>

            <input
                type="number"
                name="hourly_price"
                min="0"
                step="0.01"
                value="<?= e($formPrice) ?>"
                required
            >

        </div>


        <div class="form-group">

            <label>Equipment</label>

            <textarea name="equipment"><?= e($formEquipment) ?></textarea>

        </div>


        <div class="form-group">

            <label>Current Image</label>

            <?php if ($imageSrc !== ""): ?>

                <img
                    src="<?= e($imageSrc) ?>"
                    alt="<?= e($room["name"]) ?>"
                    class="current-image"
                >

            <?php else: ?>

                <p>No image uploaded yet.</p>

            <?php endif; ?>

            <label>Choose a New Image (optional)</label>

            <input
                type="file"
                name="room_image"
                accept="image/jpeg,image/png,image/webp"
            >

            <small>JPG, PNG or WEBP. Maximum size: 5 MB.</small>

        </div>


        <button type="submit" class="save-btn">
            Save Changes
        </button>

        <a href="rooms.php" class="back-btn">
            Cancel
        </a>

    </form>

</main>

</body>
</html>
