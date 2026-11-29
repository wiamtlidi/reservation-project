
<?php

session_start();
require_once "includes/header.php";
require_once "config/database.php";

// 1. Vérifier si l'utilisateur est connecté
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

$error = "";
$success = "";

// 2. Récupérer les informations actuelles de l'utilisateur
$sql = "SELECT id, full_name, email
        FROM users
        WHERE id = :user_id";

$stmt = $conn->prepare($sql);

$stmt->execute([
    ":user_id" => $user_id
]);

$user = $stmt->fetch();

if (!$user) {
    die("User not found.");
}

// 3. Traiter le formulaire
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $new_password = $_POST["new_password"] ?? "";

    // Conserver les valeurs saisies pour les réafficher
    $user["full_name"] = $name;
    $user["email"] = $email;

    // Vérifier les champs obligatoires
    if ($name === "" || $email === "") {

        $error = "Name and email are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif ($new_password !== "" && strlen($new_password) < 8) {

        $error = "Password must contain at least 8 characters.";

    } else {

        // 4. Vérifier si l'adresse email est déjà utilisée
        $sql = "SELECT id
                FROM users
                WHERE email = :email
                AND id != :user_id";

        $check = $conn->prepare($sql);

        $check->execute([
            ":email" => $email,
            ":user_id" => $user_id
        ]);

        if ($check->fetch()) {

            $error = "This email is already used.";

        } else {

            // 5. Modifier les informations
            if ($new_password !== "") {

                // Hasher le nouveau mot de passe
                $hashed_password = password_hash(
                    $new_password,
                    PASSWORD_DEFAULT
                );

                $sql = "UPDATE users
                        SET full_name = :name,
                            email = :email,
                            password = :password
                        WHERE id = :user_id";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    ":name" => $name,
                    ":email" => $email,
                    ":password" => $hashed_password,
                    ":user_id" => $user_id
                ]);

            } else {

                // Modifier uniquement le nom et l'email
                $sql = "UPDATE users
                        SET full_name = :name,
                            email = :email
                        WHERE id = :user_id";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    ":name" => $name,
                    ":email" => $email,
                    ":user_id" => $user_id
                ]);
            }

            // 6. Actualiser les informations de session
            $_SESSION["user_name"] = $name;
            $_SESSION["user_email"] = $email;

            $success = "Profile updated successfully!";
        }
    }
}

// 7. Fonction pour sécuriser l'affichage
function escapeProfile($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Profile - Espaceo</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6fa;
            margin: 0;
            padding: 30px;
            color: #222;
        }

        .container {
            max-width: 550px;
            margin: 40px auto;
            background: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.06);
        }

        h1 {
            margin-top: 0;
            margin-bottom: 10px;
        }

        .description {
            color: #777;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: #555;
        }

        button {
            width: 100%;
            padding: 14px;
            background: #222;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-size: 15px;
        }

        button:hover {
            background: #444;
        }

        .error {
            color: #c62828;
            background: #ffe5e5;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .success {
            color: #13783b;
            background: #d1f5df;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .back {
            display: inline-block;
            margin-top: 22px;
            color: #222;
            text-decoration: none;
        }

        .back:hover {
            text-decoration: underline;
        }

        .optional {
            color: #888;
            font-size: 13px;
            font-weight: normal;
        }

    </style>

</head>

<body>

<div class="container">

    <h1>Edit My Profile</h1>

    <p class="description">
        Update your personal information.
    </p>

    <!-- Messages -->
    <?php if ($error !== ""): ?>

        <div class="error">
            <?= escapeProfile($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($success !== ""): ?>

        <div class="success">
            <?= escapeProfile($success) ?>
        </div>

    <?php endif; ?>

    <!-- Profile form -->
    <form method="POST" action="profile.php">

        <div class="form-group">

            <label for="name">
                Full Name
            </label>

            <input
                type="text"
                id="name"
                name="name"
                value="<?= escapeProfile($user["full_name"]) ?>"
                required
            >

        </div>

        <div class="form-group">

            <label for="email">
                Email Address
            </label>

            <input
                type="email"
                id="email"
                name="email"
                value="<?= escapeProfile($user["email"]) ?>"
                required
            >

        </div>

        <div class="form-group">

            <label for="new_password">
                New Password
                <span class="optional">(Optional)</span>
            </label>

            <input
                type="password"
                id="new_password"
                name="new_password"
                placeholder="Leave empty to keep your current password"
                minlength="8"
                autocomplete="new-password"
            >

        </div>

        <button type="submit">
            Save Changes
        </button>

    </form>

    <a href="dashboard.php" class="back">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>
