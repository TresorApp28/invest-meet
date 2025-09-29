<?php
require_once '../../includes/auth_check.php';

include '../../config/database.php';

$user_id = $_SESSION['user_id'];

// Récupérer les notifications
$query = "SELECT * FROM notifications 
          WHERE user_id = :user_id 
          ORDER BY created_at DESC 
          LIMIT 50";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compter les notifications non lues
$query_non_lues = "SELECT COUNT(*) as total FROM notifications WHERE user_id = :user_id AND lue = FALSE";
$stmt_non_lues = $db->prepare($query_non_lues);
$stmt_non_lues->bindParam(':user_id', $user_id);
$stmt_non_lues->execute();
$total_non_lues = $stmt_non_lues->fetch(PDO::FETCH_ASSOC)['total'];

// Marquer toutes comme lues si demandé
if (isset($_GET['marquer_lues']) && $_GET['marquer_lues'] == '1') {
    $query_marquer_lues = "UPDATE notifications SET lue = TRUE WHERE user_id = :user_id AND lue = FALSE";
    $stmt_marquer_lues = $db->prepare($query_marquer_lues);
    $stmt_marquer_lues->bindParam(':user_id', $user_id);
    $stmt_marquer_lues->execute();
    
    // Recharger les notifications
    $stmt->execute();
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $total_non_lues = 0;
}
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
        <div class="dashboard-header">
            <h1>🔔 Mes notifications</h1>
            <p>Restez informé de l'activité sur votre compte</p>
            
            <div class="notifications-actions">
                <?php if ($total_non_lues > 0): ?>
                    <span class="badge badge-notification"><?php echo $total_non_lues; ?> non lue(s)</span>
                    <a href="?marquer_lues=1" class="btn btn-outline btn-small">📭 Tout marquer comme lu</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Filtres -->
        <div class="notifications-filters">
            <a href="?filter=all" class="filter-btn <?php echo (!isset($_GET['filter']) || $_GET['filter'] == 'all') ? 'active' : ''; ?>">
                Toutes
            </a>
            <a href="?filter=unread" class="filter-btn <?php echo ($_GET['filter'] ?? '') == 'unread' ? 'active' : ''; ?>">
                Non lues
            </a>
            <a href="?filter=read" class="filter-btn <?php echo ($_GET['filter'] ?? '') == 'read' ? 'active' : ''; ?>">
                Lues
            </a>
        </div>

        <!-- Liste des notifications -->
        <div class="notifications-list">
            <?php if (!empty($notifications)): ?>
                <?php 
                // Filtrer selon le filtre actif
                $notifications_filtrees = $notifications;
                if (isset($_GET['filter'])) {
                    switch ($_GET['filter']) {
                        case 'unread':
                            $notifications_filtrees = array_filter($notifications, function($n) { return !$n['lue']; });
                            break;
                        case 'read':
                            $notifications_filtrees = array_filter($notifications, function($n) { return $n['lue']; });
                            break;
                    }
                }
                ?>
                
                <?php if (!empty($notifications_filtrees)): ?>
                    <?php foreach ($notifications_filtrees as $notification): ?>
                        <div class="notification-item <?php echo $notification['lue'] ? 'read' : 'unread'; ?>">
                            <div class="notification-icon">
                                <?php 
                                switch ($notification['type']) {
                                    case 'message': echo '💬'; break;
                                    case 'projet': echo '🚀'; break;
                                    case 'systeme': echo '⚙️'; break;
                                    case 'investissement': echo '💰'; break;
                                    default: echo '📢';
                                }
                                ?>
                            </div>
                            
                            <div class="notification-content">
                                <div class="notification-header">
                                    <h4><?php echo htmlspecialchars($notification['titre']); ?></h4>
                                    <span class="notification-time">
                                        <?php echo formatDate($notification['created_at'], 'd/m/Y H:i'); ?>
                                    </span>
                                </div>
                                
                                <p class="notification-message">
                                    <?php echo htmlspecialchars($notification['message']); ?>
                                </p>
                                
                                <?php if ($notification['lien']): ?>
                                    <div class="notification-actions">
                                        <a href="<?php echo htmlspecialchars($notification['lien']); ?>" class="btn btn-small">
                                            Voir
                                        </a>
                                        
                                        <?php if (!$notification['lue']): ?>
                                            <a href="../../actions/notifications/marquer_lue.php?id=<?php echo $notification['id']; ?>&return=notifications" 
                                               class="btn btn-outline btn-small">
                                                Marquer comme lu
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (!$notification['lue']): ?>
                                <div class="notification-status unread-dot"></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <p>Aucune notification correspondant à ce filtre.</p>
                        <a href="notifications.php" class="btn btn-primary">Voir toutes les notifications</a>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>Vous n'avez aucune notification.</p>
                    <p class="text-muted">Les notifications apparaîtront ici lorsque vous aurez de l'activité sur votre compte.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Actions de masse -->
        <?php if (!empty($notifications)): ?>
        <div class="notifications-bulk-actions">
            <form method="POST" action="../../actions/notifications/supprimer_toutes.php" 
                  onsubmit="return confirm('Supprimer toutes les notifications lues ?')">
                <button type="submit" class="btn btn-outline">
                    🗑️ Supprimer les notifications lues
                </button>
            </form>
        </div>
        <?php endif; ?>
    </main>
</div>

<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>