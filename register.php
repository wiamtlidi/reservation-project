
<?php
session_start();

require_once "config/database.php";
require_once "includes/header.php";

$error = "";
$success = "";

$name = "";
$email = "";

// Fonction pour sécuriser l'affichage
function e($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Traitement du formulaire
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Récupération des données
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    // Vérification des champs
    if (empty($name) || empty($email) ||
        empty($password) || empty($confirm_password)) {

        $error = "Veuillez remplir tous les champs.";

    } elseif (strlen($name) > 100) {

        $error = "Le nom ne doit pas dépasser 100 caractères.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Veuillez entrer une adresse email valide.";

    } elseif (strlen($password) < 8) {

        $error = "Le mot de passe doit contenir au moins 8 caractères.";

    } elseif ($password !== $confirm_password) {

        $error = "Les mots de passe ne correspondent pas.";

    } else {

        try {

            // Vérifier si l'email existe déjà
            $sql = "SELECT id FROM users WHERE email = :email";

            $check = $conn->prepare($sql);

            $check->execute([
                ':email' => $email
            ]);

            if ($check->fetch()) {

                $error = "Cet email est déjà utilisé.";

            } else {

                // Crypter le mot de passe
                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Insérer le nouvel utilisateur
                $sql = "INSERT INTO users
                        (name, email, password, role)
                        VALUES
                        (:name, :email, :password, 'user')";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':password' => $hashed_password
                ]);

                $success = "Votre compte a été créé avec succès !";

                // Vider les champs
                $name = "";
                $email = "";
            }

        } catch (PDOException $e) {

            $error = "Une erreur est survenue lors de l'inscription.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Inscription - Spaceo</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6fa;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            background: white;
            width: 100%;
            max-width: 450px;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        h1 {
            text-align: center;
            color: #263b5e;
            margin-bottom: 10px;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            color: #333;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: #4169a1;
        }

        button {
            width: 100%;
            padding: 13px;
            background: #263b5e;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #365786;
        }

        .error {
            background: #ffe5e5;
            color: #b00020;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 18px;
        }

        .success {
            background: #e3f8e8;
            color: #187a35;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 18px;
        }

        /* Messages du mot de passe */
        .password-message {
            font-size: 13px;
            margin-top: 7px;
        }

        .password-error {
            color: #b00020;
        }

        .password-success {
            color: #187a35;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }

        .login-link a {
            color: #263b5e;
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>

<body>

    <div class="container">

        <h1>Join Spaceo</h1>

        <p class="subtitle">
            Create your account and discover your workspace.
        </p>

        <?php if (!empty($error)): ?>
            <div class="error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="success">
                <?= e($success) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <div class="form-group">
                <label for="name">Full Name</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?= e($name) ?>"
                    placeholder="Enter your full name"
                    maxlength="100"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= e($email) ?>"
                    placeholder="Enter your email"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="At least 8 characters"
                    minlength="8"
                    required
                >

                <p id="passwordMessage" class="password-message"></p>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Confirm your password"
                    required
                >

                <p id="confirmMessage" class="password-message"></p>
            </div>

            <button type="submit">
                Create Account
            </button>

        </form>

        <p class="login-link">
            Already have an account?
            <a href="login.php">Login</a>
        </p>

    </div>

    <script>

        const password = document.getElementById("password");
        const confirmPassword = document.getElementById("confirm_password");

        const passwordMessage = document.getElementById("passwordMessage");
        const confirmMessage = document.getElementById("confirmMessage");

        // Vérifier la longueur du mot de passe
        password.addEventListener("input", function () {

            const length = password.value.length;

            if (length === 0) {

                passwordMessage.textContent = "";

            } else if (length < 8) {

                passwordMessage.textContent =
                    "✖ Password is too short (minimum 8 characters).";

                passwordMessage.className =
                    "password-message password-error";

            } else if (length <= 9) {

                passwordMessage.textContent =
                    "✔ Password length is accepted.";

                passwordMessage.className =
                    "password-message password-success";

            } else {

                passwordMessage.textContent =
                    "✔ Strong password length!";

                passwordMessage.className =
                    "password-message password-success";
            }

            checkConfirmPassword();
        });

        // Vérifier si les deux mots de passe correspondent
        confirmPassword.addEventListener("input", checkConfirmPassword);

        function checkConfirmPassword() {

            if (confirmPassword.value.length === 0) {

                confirmMessage.textContent = "";

            } else if (password.value === confirmPassword.value) {

                confirmMessage.textContent =
                    "✔ Passwords match.";

                confirmMessage.className =
                    "password-message password-success";

            } else {

                confirmMessage.textContent =
                    "✖ Passwords do not match.";

                confirmMessage.className =
                    "password-message password-error";
            }
        }

    </script>

</body>
</html>
