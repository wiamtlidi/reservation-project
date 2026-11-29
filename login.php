
<?php
session_start();

require_once "config/database.php";

$error = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Adresse email invalide.";

    } else {
        try {
            $sql = "SELECT * FROM users WHERE email = :email";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':email' => $email]);

            $user = $stmt->fetch();

            if ($user && password_verify($password, $user["password"])) {

                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["id"];
                $_SESSION["user_name"] = $user["full_name"];
                $_SESSION["user_email"] = $user["email"];
                $_SESSION["user_role"] = $user["role"];

                if ($user["role"] === "admin") {
                    header("Location: admin/dashboard.php");
                    exit();
                } else {
                    header("Location: dashboard.php");
                    exit();
                }

            } else {
                $error = "Email ou mot de passe incorrect.";
            }

        } catch (PDOException $e) {
            $error = "Une erreur est survenue. Réessayez.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - SPACEo.</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body.login-page {
            background: #f8f7f4;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 80px 20px 30px;
        }

        .back-home {
            position: absolute;
            top: 25px;
            left: 6%;
            color: #304b3b;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s;
        }

        .back-home:hover {
            color: #7b9b7e;
            transform: translateX(-4px);
        }

        .login-container {
            background: #ffffff;
            width: 100%;
            max-width: 450px;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        .login-container h1 {
            text-align: center;
            color: #304b3b;
            margin-bottom: 10px;
        }

        .login-container .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 25px;
        }

        .login-container .form-group {
            margin-bottom: 18px;
        }

        .login-container label {
            display: block;
            margin-bottom: 7px;
            color: #222;
            font-weight: 600;
        }

        .login-container input {
            width: 100%;
            padding: 12px;
            border: 1px solid #d8ddd7;
            border-radius: 7px;
            font-size: 15px;
        }

        .login-container input:focus {
            outline: none;
            border-color: #7b9b7e;
            box-shadow: 0 0 5px rgba(123,155,126,0.3);
        }

        .login-container button {
            width: 100%;
            padding: 13px;
            background: #304b3b;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 16px;
            cursor: pointer;
            transition: 0.3s;
        }

        .login-container button:hover {
            background: #7b9b7e;
        }

        .login-container .error {
            background: #ffe5e5;
            color: #b00020;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 18px;
        }

        .login-container .register-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }

        .login-container .register-link a {
            color: #304b3b;
            text-decoration: none;
            font-weight: bold;
        }

        .login-container .register-link a:hover {
            color: #7b9b7e;
        }
    </style>
</head>

<body class="login-page">

    <a href="index.php" class="back-home">
        ← Back to Home
    </a>

    <div class="login-container">

        <h1>Welcome Back!</h1>

        <p class="subtitle">
            Login to your SPACEo. account.
        </p>

        <?php if (!empty($error)): ?>
            <div class="error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <div class="form-group">
                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                >
            </div>

            <button type="submit">Login</button>

        </form>

        <p class="register-link">
            Don't have an account?
            <a href="register.php">Create Account</a>
        </p>

    </div>

</body>
</html>
