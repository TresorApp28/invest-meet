<?php
require_once '../../includes/auth_check.php';

if (!isset($_GET['id'])) {
    header('Location: messagerie.php');
    exit;
}

include '../../config/database.php';

$conversation_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Vérifier que l'utilisateur fait partie de la conversation
$query = "SELECT c.*, 
                 u1.id as user1_id, u1.prenom as user1_prenom, u1.nom as user1_nom, u1.type as user1_type,
                 u2.id as user2_id, u2.prenom as user2_prenom, u2.nom as user2_nom, u2.type as user2_type
          FROM conversations c 
          JOIN users u1 ON c.user1_id = u1.id 
          JOIN users u2 ON c.user2_id = u2.id 
          WHERE c.id = :conversation_id AND (c.user1_id = :user_id OR c.user2_id = :user_id2)";
$stmt = $db->prepare($query);
$stmt->bindParam(':conversation_id', $conversation_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':user_id2', $user_id);
$stmt->execute();

$conversation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$conversation) {
    header('Location: messagerie.php');
    exit;
}

// Déterminer l'autre utilisateur
if ($conversation['user1_id'] == $user_id) {
    $other_user = [
        'id' => $conversation['user2_id'],
        'prenom' => $conversation['user2_prenom'],
        'nom' => $conversation['user2_nom'],
        'type' => $conversation['user2_type']
    ];
} else {
    $other_user = [
        'id' => $conversation['user1_id'],
        'prenom' => $conversation['user1_prenom'],
        'nom' => $conversation['user1_nom'],
        'type' => $conversation['user1_type']
    ];
}

// Récupérer les messages
$query_messages = "SELECT m.*, 
                          u.prenom, u.nom, u.type,
                          CASE WHEN m.expediteur_id = :user_id THEN 1 ELSE 0 END as is_own
                   FROM messages m 
                   JOIN users u ON m.expediteur_id = u.id 
                   WHERE m.expediteur_id IN (:user_id, :other_user_id) 
                   AND m.destinataire_id IN (:user_id2, :other_user_id2)
                   ORDER BY m.created_at ASC";
$stmt_messages = $db->prepare($query_messages);
$stmt_messages->bindParam(':user_id', $user_id);
$stmt_messages->bindParam(':other_user_id', $other_user['id']);
$stmt_messages->bindParam(':user_id2', $user_id);
$stmt_messages->bindParam(':other_user_id2', $other_user['id']);
$stmt_messages->execute();
$messages = $stmt_messages->fetchAll(PDO::FETCH_ASSOC);

// Marquer les messages comme lus
$query_update = "UPDATE messages SET lu = TRUE 
                 WHERE destinataire_id = :user_id AND expediteur_id = :other_user_id AND lu = FALSE";
$stmt_update = $db->prepare($query_update);
$stmt_update->bindParam(':user_id', $user_id);
$stmt_update->bindParam(':other_user_id', $other_user['id']);
$stmt_update->execute();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invest Meet - Plateforme de mise en relation</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <header class="login-header">
        <div class="logo-container">
            <img src="../../assets/images/logos/meet.jpg" alt="Invest Meet" class="logo-img">
            <h1 class="logo-text">INVEST MEET</h1>
        </div>
    </header>


<div class="dashboard-container">
    <!-- Sidebar selon le type d'utilisateur -->
    <?php if ($_SESSION['user_type'] === 'porteur'): ?>
        <?php include '../porteur/porteur_sidebar.php'; ?>
    <?php elseif ($_SESSION['user_type'] === 'investisseur'): ?>
        <?php include '../investisseur/investisseur_sidebar.php'; ?>
    <?php else: ?>
        <?php include '../admin/admin_sidebar.php'; ?>
    <?php endif; ?>
    
    <main class="dashboard-main">
        <div class="conversation-header">
            <div class="conversation-info">
                <a href="messagerie.php" class="back-button">← Retour</a>
                <h1>Conversation avec <?php echo htmlspecialchars($other_user['prenom'] . ' ' . $other_user['nom']); ?></h1>
                <span class="user-type type-<?php echo $other_user['type']; ?>">
                    <?php 
                    $types = [
                        'porteur' => 'Porteur',
                        'investisseur' => 'Investisseur', 
                        'admin' => 'Admin'
                    ];
                    echo $types[$other_user['type']] ?? $other_user['type'];
                    ?>
                </span>
            </div>
        </div>

        <div class="conversation-container">
            <!-- Messages -->
            <div class="messages-container" id="messagesContainer">
                <?php if (!empty($messages)): ?>
                    <?php foreach ($messages as $message): ?>
                        <div class="message <?php echo $message['is_own'] ? 'own-message' : 'other-message'; ?>">
                            <div class="message-content">
                                <div class="message-header">
                                    <strong><?php echo htmlspecialchars($message['prenom'] . ' ' . $message['nom']); ?></strong>
                                    <span class="message-time"><?php echo formatDate($message['created_at'], 'd/m/Y H:i'); ?></span>
                                </div>
                                <div class="message-text">
                                    <?php echo nl2br(htmlspecialchars($message['contenu'])); ?>
                                </div>
                                <?php if ($message['lu'] && $message['is_own']): ?>
                                    <div class="message-status">✓ Lu</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-messages">
                        <p>Aucun message dans cette conversation.</p>
                        <p>Soyez le premier à envoyer un message !</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Formulaire d'envoi -->
            <div class="message-form-container">
                <form action="../../actions/messages/envoyer_message.php" method="POST" class="message-form" id="messageForm">
                    <input type="hidden" name="conversation_id" value="<?php echo $conversation_id; ?>">
                    <input type="hidden" name="destinataire_id" value="<?php echo $other_user['id']; ?>">
                    
                    <div class="message-input-group">
                        <textarea name="contenu" placeholder="Tapez votre message..." required rows="3" id="messageInput"></textarea>
                        <button type="submit" class="btn btn-primary send-button">📤 Envoyer</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<script>
// Scroll automatique vers le bas
function scrollToBottom() {
    const container = document.getElementById('messagesContainer');
    container.scrollTop = container.scrollHeight;
}

// Scroll au chargement
document.addEventListener('DOMContentLoaded', function() {
    scrollToBottom();
});

// Gestion du formulaire
document.getElementById('messageForm').addEventListener('submit', function(e) {
    const messageInput = document.getElementById('messageInput');
    if (messageInput.value.trim() === '') {
        e.preventDefault();
        return;
    }
    
    // Ici on pourrait ajouter une animation d'envoi
    this.querySelector('.send-button').disabled = true;
    this.querySelector('.send-button').textContent = 'Envoi...';
});

// Auto-refresh des messages (optionnel)
setInterval(function() {
    // Implémenter l'auto-refresh si nécessaire
}, 30000); // Toutes les 30 secondes
</script>
<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>