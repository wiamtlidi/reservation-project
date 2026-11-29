
<?php

date_default_timezone_set("Africa/Casablanca");

session_start();

require_once "config/database.php";
require_once "includes/header.php";

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Accepter uniquement POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: dashboard.php");
    exit();
}

// Récupérer les données
$user_id = $_SESSION["user_id"];

$reservation_id = filter_input(
    INPUT_POST,
    "reservation_id",
    FILTER_VALIDATE_INT
);

if (!$reservation_id) {
    header("Location: dashboard.php?cancelled=error");
    exit();
}

// Annuler la réservation
$current_datetime = date("Y-m-d H:i:s");

$sql = "UPDATE reservations
        SET status = 'cancelled'
        WHERE id = :reservation_id
        AND user_id = :user_id
        AND status IN ('pending', 'confirmed')
        AND start_datetime > :current_datetime";

$stmt = $conn->prepare($sql);

$stmt->execute([
    ":reservation_id" => $reservation_id,
    ":user_id" => $user_id,
    ":current_datetime" => $current_datetime
]);

if ($stmt->rowCount() > 0) {
    header("Location: dashboard.php?cancelled=success");
    exit();
}

header("Location: dashboard.php?cancelled=error");
exit();

?>
