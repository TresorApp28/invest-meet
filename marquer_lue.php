<?php
session_start();
require_once '../../config/database.php';

if (!isset($_GET['id'])) {
    header('Location: ../../pages/commun/notifications.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

$notification_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Vérifier que la notification appartient à l'utilisateur
$query = "UPDATE notifications SET lue = TRUE WHERE id = :id AND user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $notification_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();

// Redirection
$return_url = $_GET['return'] ?? 'notifications';
header('Location: ../../pages/commun/' . $return_url . '.php');
exit;
?>