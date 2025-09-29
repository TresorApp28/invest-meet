<?php
require_once '../../includes/auth_check.php';

include '../../config/database.php';

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Récupérer les conversations
$query = "SELECT c.*, 
                 CASE 
                     WHEN c.user1_id = :user_id THEN u2.prenom
                     ELSE u1.prenom 
                 END as autre_prenom,
                 CASE 
                     WHEN c.user1_id = :user_id THEN u2.nom
                     ELSE u1.nom 
                 END as autre_nom,
                 CASE 
                     WHEN c.user1_id = :user_id THEN u2.type
                     ELSE u1.type 
                 END as autre_type,
                 m.contenu as dernier_message,
                 m.created_at as dernier_message_at
          FROM conversations c 
          JOIN users u1 ON c.user1_id = u1.id 
          JOIN users u2 ON c.user2_id = u2.id 
          LEFT JOIN messages m ON c.dernier_message_id = m.id 
          WHERE c.user1_id = :user_id OR c.user2_id = :user_id2 
          ORDER BY c.dernier_message_at DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':user_id2', $user_id);
$stmt->execute();
$conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les messages non lus
$query_non_lus = "SELECT COUNT(*) as total FROM messages WHERE destinataire_id = :user_id AND lu = FALSE";
$stmt_non_lus = $db->prepare($query_non_lus);
$stmt_non_lus->bindParam(':user_id', $user_id);
$stmt_non_lus->execute();
$total_non_lus = $stmt_non_lus->fetch(PDO::FETCH_ASSOC)['total'];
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
    <?php if ($user_type === 'porteur'): ?>
        <?php include '../porteur/porteur_sidebar.php'; ?>
    <?php elseif ($user_type === 'investisseur'): ?>
        <?php include '../../includes/investisseur_sidebar.php'; ?>
    <?php else: ?>
        <?php include '../admin/admin_sidebar.php'; ?>
    <?php endif; ?>
    
    <main class="dashboard-main">
        <div class="dashboard-header">
            <h1>💬 Messagerie</h1>
            <p>Communiquez avec les autres membres</p>
            <?php if ($total_non_lus > 0): ?>
                <span class="badge badge-notification"><?php echo $total_non_lus; ?> message(s) non lu(s)</span>
            <?php endif; ?>
        </div>

        <div class="messaging-container">
            <!-- Liste des conversations -->
            <div class="conversations-list">
                <div class="conversations-header">
                    <h3>Conversations</h3>
                </div>
                
                <?php if (!empty($conversations)): ?>
                    <?php foreach ($conversations as $conversation): ?>
                        <a href="conversation.php?id=<?php echo $conversation['id']; ?>" class="conversation-item <?php echo $conversation['nb_messages_non_lus'] > 0 ? 'unread' : ''; ?>">
                            <div class="conversation-avatar">
                                <?php echo strtoupper(substr($conversation['autre_prenom'], 0, 1) . substr($conversation['autre_nom'], 0, 1)); ?>
                            </div>
                            <div class="conversation-content">
                                <div class="conversation-header">
                                    <h4><?php echo htmlspecialchars($conversation['autre_prenom'] . ' ' . $conversation['autre_nom']); ?></h4>
                                    <span class="conversation-type type-<?php echo $conversation['autre_type']; ?>">
                                        <?php 
                                        $types = [
                                            'porteur' => 'Porteur',
                                            'investisseur' => 'Investisseur', 
                                            'admin' => 'Admin'
                                        ];
                                        echo $types[$conversation['autre_type']] ?? $conversation['autre_type'];
                                        ?>
                                    </span>
                                </div>
                                <?php if ($conversation['dernier_message']): ?>
                                    <p class="conversation-preview">
                                        <?php echo htmlspecialchars(substr($conversation['dernier_message'], 0, 50) . '...'); ?>
                                    </p>
                                <?php else: ?>
                                    <p class="conversation-preview text-muted">Aucun message</p>
                                <?php endif; ?>
                                <div class="conversation-meta">
                                    <?php if ($conversation['dernier_message_at']): ?>
                                        <span class="conversation-date"><?php echo formatDate($conversation['dernier_message_at'], 'd/m/Y H:i'); ?></span>
                                    <?php endif; ?>
                                    <?php if ($conversation['nb_messages_non_lus'] > 0): ?>
                                        <span class="unread-count"><?php echo $conversation['nb_messages_non_lus']; ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-conversations">
                        <p>Vous n'avez aucune conversation.</p>
                        <p class="text-muted">Les conversations apparaîtront lorsque vous contacterez d'autres membres.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Zone de message d'accueil -->
            <div class="messages-welcome">
                <div class="welcome-content">
                    <h3>💬 Bienvenue dans votre messagerie</h3>
                    <p>Sélectionnez une conversation pour commencer à discuter, ou contactez un membre depuis son profil.</p>
                    
                    <?php if ($user_type === 'investisseur'): ?>
                        <div class="welcome-actions">
                            <a href="projets.php" class="btn btn-primary">Découvrir des projets</a>
                        </div>
                    <?php elseif ($user_type === 'porteur'): ?>
                        <div class="welcome-actions">
                            <a href="../porteur/mes_projets.php" class="btn btn-primary">Voir mes projets</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>