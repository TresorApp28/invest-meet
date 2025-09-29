<?php
session_start();
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../pages/commun/messagerie.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

$expediteur_id = $_SESSION['user_id'];
$destinataire_id = $_POST['destinataire_id'];
$contenu = trim($_POST['contenu']);
$conversation_id = $_POST['conversation_id'] ?? null;

// Validation
$errors = [];

if (empty($destinataire_id) || empty($contenu)) {
    $errors[] = "Destinataire et contenu sont obligatoires";
}

if (strlen($contenu) > 10000) {
    $errors[] = "Le message est trop long (max 10 000 caractères)";
}

// Vérifier que le destinataire existe
if (empty($errors)) {
    $query_check = "SELECT id FROM users WHERE id = :destinataire_id AND id != :expediteur_id";
    $stmt_check = $db->prepare($query_check);
    $stmt_check->bindParam(':destinataire_id', $destinataire_id);
    $stmt_check->bindParam(':expediteur_id', $expediteur_id);
    $stmt_check->execute();

    if ($stmt_check->rowCount() === 0) {
        $errors[] = "Destinataire invalide";
    }
}

if (empty($errors)) {
    try {
        $db->beginTransaction();

        // Insérer le message
        $query = "INSERT INTO messages (expediteur_id, destinataire_id, contenu, created_at) 
                  VALUES (:expediteur_id, :destinataire_id, :contenu, NOW())";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':expediteur_id', $expediteur_id);
        $stmt->bindParam(':destinataire_id', $destinataire_id);
        $stmt->bindParam(':contenu', $contenu);
        $stmt->execute();

        $message_id = $db->lastInsertId();

        // Mettre à jour ou créer la conversation
        $user1_id = min($expediteur_id, $destinataire_id);
        $user2_id = max($expediteur_id, $destinataire_id);

        $query_conv = "INSERT INTO conversations (user1_id, user2_id, dernier_message_id, dernier_message_at, nb_messages_non_lus) 
                       VALUES (:user1_id, :user2_id, :message_id, NOW(), 1)
                       ON DUPLICATE KEY UPDATE 
                       dernier_message_id = :message_id2, 
                       dernier_message_at = NOW(),
                       nb_messages_non_lus = nb_messages_non_lus + 1";
        
        $stmt_conv = $db->prepare($query_conv);
        $stmt_conv->bindParam(':user1_id', $user1_id);
        $stmt_conv->bindParam(':user2_id', $user2_id);
        $stmt_conv->bindParam(':message_id', $message_id);
        $stmt_conv->bindParam(':message_id2', $message_id);
        $stmt_conv->execute();

        // Créer une notification pour le destinataire
        $query_notif = "INSERT INTO notifications (user_id, type, titre, message, lien) 
                        VALUES (:user_id, 'message', 'Nouveau message', 
                                'Vous avez reçu un nouveau message de {$_SESSION['user_prenom']}', 
                                '../commun/conversation.php?id={$conversation_id}')";
        $stmt_notif = $db->prepare($query_notif);
        $stmt_notif->bindParam(':user_id', $destinataire_id);
        $stmt_notif->execute();

        $db->commit();

        $_SESSION['flash_message'] = "Message envoyé avec succès !";
        $_SESSION['flash_type'] = 'success';

    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['flash_message'] = "Erreur lors de l'envoi du message : " . $e->getMessage();
        $_SESSION['flash_type'] = 'error';
        error_log("Message send error: " . $e->getMessage());
    }
} else {
    $_SESSION['flash_message'] = implode(', ', $errors);
    $_SESSION['flash_type'] = 'error';
}

// Redirection
if ($conversation_id) {
    header('Location: ../../pages/commun/conversation.php?id=' . $conversation_id);
} else {
    header('Location: ../../pages/commun/messagerie.php');
}
exit;
?>