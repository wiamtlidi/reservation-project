
<?php
session_start();
require_once "../config/database.php";

// Vérifier que l'utilisateur est administrateur
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit();
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$message = "";
$error = "";

// Récupérer les catégories
$stmt = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

// Valeurs initiales
$name = "";
$category_id = "";
$description = "";
$capacity = "";
$hourly_price = "";
$equipment = "";
$image_url = "";

// Traitement du formulaire
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $category_id = $_POST["category_id"] ?? "";
    $description = trim($_POST["description"] ?? "");
    $capacity = $_POST["capacity"] ?? "";
    $hourly_price = $_POST["hourly_price"] ?? "";
    $equipment = trim($_POST["equipment"] ?? "");
    $image_url = trim($_POST["image_url"] ?? "");

    if (
        $name === "" ||
        !filter_var($category_id, FILTER_VALIDATE_INT) ||
        !filter_var($capacity, FILTER_VALIDATE_INT) ||
        (int)$capacity <= 0 ||
        !is_numeric($hourly_price) ||
        (float)$hourly_price < 0
    ) {
        $error = "Please enter valid information in all required fields.";
    } else {

        // Vérifier que la catégorie existe
        $checkCategory = $conn->prepare(
            "SELECT id FROM categories WHERE id = :id"
        );

        $checkCategory->execute([
            ":id" => (int)$category_id
        ]);

        if (!$checkCategory->fetch()) {
            $error = "Please select a valid category.";
        } else {

            // Vérifier si le nom existe déjà
            $checkName = $conn->prepare(
                "SELECT id FROM rooms WHERE name = :name"
            );

            $checkName->execute([
                ":name" => $name
            ]);

            if ($checkName->fetch()) {
                $error = "A space with this name already exists.";
            } else {

                // Insérer la nouvelle salle
                $sql = "INSERT INTO rooms
                        (category_id, name, description, capacity,
                         hourly_price, equipment, image_url, is_active)
                        VALUES
                        (:category_id, :name, :description, :capacity,
                         :hourly_price, :equipment, :image_url, 1)";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    ":category_id" => (int)$category_id,
                    ":name" => $name,
                    ":description" => $description,
                    ":capacity" => (int)$capacity,
                    ":hourly_price" => (float)$hourly_price,
                    ":equipment" => $equipment,
                    ":image_url" => $image_url
                ]);

                header("Location: rooms.php?added=success");
                exit();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add New Space | SPACEo.</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f8f7f4;
            font-family: Arial, sans-serif;
            color: #304b3b;
        }

        /* NAVBAR */
        .navbar {
            background: #ffffff;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(48, 75, 59, 0.06);
        }

        .navbar .logo {
            font-size: 27px;
            font-weight: bold;
            color: #304b3b;
            text-decoration: none;
        }

        .navbar .logo span {
            color: #7b9b7e;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 25px;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .nav-links a {
            color: #304b3b;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }

        .nav-links a:hover {
            color: #7b9b7e;
        }

        .signup-btn {
            background: #304b3b;
            color: white !important;
            padding: 11px 22px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s;
        }

        .signup-btn:hover {
            background: #7b9b7e;
        }

        /* MAIN CONTAINER */
        .form-container {
            max-width: 750px;
            margin: 45px auto;
            padding: 40px;
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(48, 75, 59, 0.08);
        }

        /* BACK TO DASHBOARD */
        .back-dashboard {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 25px;
            color: #304b3b;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }

        .back-dashboard:hover {
            color: #7b9b7e;
            transform: translateX(-4px);
        }

        .back-dashboard span {
            font-size: 20px;
        }

        /* TITLE */
        .form-container h1 {
            color: #304b3b;
            font-size: 30px;
            margin-bottom: 10px;
        }

        .description {
            color: #777;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        /* FORM */
        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 9px;
            color: #304b3b;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #d8ddd7;
            border-radius: 7px;
            background: #ffffff;
            font-size: 14px;
            color: #333;
            transition: 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #7b9b7e;
            box-shadow: 0 0 6px rgba(123, 155, 126, 0.25);
        }

        .form-group textarea {
            min-height: 110px;
            resize: vertical;
            font-family: Arial, sans-serif;
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: #aaa;
        }

        /* TWO COLUMNS */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        /* ADD BUTTON */
        .submit-btn {
            width: 100%;
            padding: 15px;
            background: #304b3b;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-size: 15px;
            font-weight: bold;
            transition: 0.3s;
        }

        .submit-btn:hover {
            background: #7b9b7e;
            transform: translateY(-2px);
        }

        /* ERROR MESSAGE */
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 14px;
            border-radius: 7px;
            margin-bottom: 22px;
            border-left: 4px solid #c62828;
        }

        /* BACK TO SPACES */
        .back-link {
            display: inline-block;
            margin-top: 23px;
            color: #304b3b;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: 0.3s;
        }

        .back-link:hover {
            color: #7b9b7e;
            transform: translateX(-3px);
        }

        /* RESPONSIVE */
        @media (max-width: 850px) {

            .navbar {
                flex-direction: column;
                gap: 20px;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
                gap: 15px;
            }

        }

        @media (max-width: 600px) {

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .form-container {
                margin: 20px;
                padding: 25px 20px;
            }

            .form-container h1 {
                font-size: 25px;
            }

        }

    </style>
</head>

<body>

<!-- NAVBAR -->
<header class="navbar">

    <a href="../index.php" class="logo">
        SPACE<span>o</span>
    </a>

    <ul class="nav-links">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="rooms.php">Spaces</a></li>
        <li><a href="add-rooms.php">Add Space</a></li>
        <li><a href="reservations.php">Reservations</a></li>
        <li><a href="users.php">Users</a></li>
    </ul>

    <div class="nav-buttons">
        <a href="../logout.php" class="signup-btn">Logout</a>
    </div>

</header>

<!-- FORM -->
<main class="form-container">

    <a href="dashboard.php" class="back-dashboard">
        <span>←</span>
        Back to Dashboard
    </a>

    <h1>Add a New Space</h1>

    <p class="description">
        Complete the information below to add a new space to spaceo.
    </p>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label for="name">Space Name *</label>
            <input
                type="text"
                id="name"
                name="name"
                value="<?= e($name) ?>"
                placeholder="Example: The Atlas Room"
                required
            >
        </div>

        <div class="form-group">
            <label for="category_id">Category *</label>

            <select id="category_id" name="category_id" required>
                <option value="">Select a category</option>

                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= (int)$category["id"] ?>"
                        <?= (string)$category_id === (string)$category["id"] ? "selected" : "" ?>
                    >
                        <?= e($category["name"]) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea
                id="description"
                name="description"
                placeholder="Describe this space..."
            ><?= e($description) ?></textarea>
        </div>

        <div class="form-row">

            <div class="form-group">
                <label for="capacity">Capacity (persons) *</label>
                <input
                    type="number"
                    id="capacity"
                    name="capacity"
                    min="1"
                    value="<?= e($capacity) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="hourly_price">Price per Hour (MAD) *</label>
                <input
                    type="number"
                    id="hourly_price"
                    name="hourly_price"
                    min="0"
                    step="0.01"
                    value="<?= e($hourly_price) ?>"
                    required
                >
            </div>

        </div>

        <div class="form-group">
            <label for="equipment">Equipment</label>
            <textarea
                id="equipment"
                name="equipment"
                placeholder="Wi-Fi, Projector, Whiteboard..."
            ><?= e($equipment) ?></textarea>
        </div>

        <div class="form-group">
            <label for="image_url">Image URL</label>
            <input
                type="text"
                id="image_url"
                name="image_url"
                value="<?= e($image_url) ?>"
                placeholder="assets/images/atlas-room.jpg"
            >
        </div>

        <button type="submit" class="submit-btn">
            Add Space
        </button>

    </form>

    <a href="rooms.php" class="back-link">
        ← Back to Spaces
    </a>

</main>

</body>
</html>
