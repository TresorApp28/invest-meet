<?php
require_once '../../includes/auth_check.php';
requireUserType('investisseur', '../../pages/index.php');

include '../../config/database.php';

$investisseur_id = $_SESSION['investisseur_id'];

// Récupérer les contacts
$query = "SELECT cp.*, 
                 p.titre, p.montant_recherche, p.statut as projet_statut,
                 u.prenom, u.nom, u.email, u.telephone,
                 c.nom as categorie_nom,
                 (SELECT COUNT(*) FROM messages m WHERE m.projet_id = p.id AND m.expediteur_id = u.id AND m.destinataire_id = :user_id) as nb_messages
          FROM contacts_projets cp 
          JOIN projets p ON cp.projet_id = p.id 
          JOIN porteurs pt ON p.porteur_id = pt.id 
          JOIN users u ON pt.user_id = u.id 
          LEFT JOIN categories c ON p.categorie_id = c.id 
          WHERE cp.investisseur_id = :investisseur_id 
          ORDER BY cp.created_at DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':investisseur_id', $investisseur_id);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <?php include '../../includes/investisseur_sidebar.php'; ?>
    
    <main class="dashboard-main">
        <div class="dashboard-header">
            <h1>🤝 Mes contacts</h1>
            <p>Retrouvez tous les porteurs que vous avez contactés</p>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid">
            <?php
            $total_contacts = count($contacts);
            $contacts_acceptes = count(array_filter($contacts, function($c) { return $c['statut'] === 'accepte'; }));
            $contacts_attente = count(array_filter($contacts, function($c) { return $c['statut'] === 'en_attente'; }));
            $projets_favoris = 0; // À implémenter si besoin
            ?>
            
            <div class="stat-card">
                <div class="stat-icon">🤝</div>
                <div class="stat-info">
                    <h3><?php echo $total_contacts; ?></h3>
                    <p>Contacts total</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-info">
                    <h3><?php echo $contacts_acceptes; ?></h3>
                    <p>Contacts acceptés</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-info">
                    <h3><?php echo $contacts_attente; ?></h3>
                    <p>En attente</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💬</div>
                <div class="stat-info">
                    <h3><?php echo array_sum(array_column($contacts, 'nb_messages')); ?></h3>
                    <p>Messages échangés</p>
                </div>
            </div>
        </div>

        <!-- Liste des contacts -->
        <div class="contacts-list">
            <?php if (!empty($contacts)): ?>
                <?php foreach ($contacts as $contact): ?>
                    <div class="contact-card">
                        <div class="contact-header">
                            <div class="contact-user">
                                <div class="user-avatar-small">
                                    <?php echo strtoupper(substr($contact['prenom'], 0, 1) . substr($contact['nom'], 0, 1)); ?>
                                </div>
                                <div class="user-info">
                                    <h3><?php echo htmlspecialchars($contact['prenom'] . ' ' . $contact['nom']); ?></h3>
                                    <p class="user-email">📧 <?php echo htmlspecialchars($contact['email']); ?></p>
                                    <?php if ($contact['telephone']): ?>
                                        <p class="user-phone">📞 <?php echo htmlspecialchars($contact['telephone']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="contact-status">
                                <span class="status-badge status-<?php echo $contact['statut']; ?>">
                                    <?php 
                                    $statuts = [
                                        'en_attente' => 'En attente',
                                        'accepte' => 'Accepté',
                                        'refuse' => 'Refusé'
                                    ];
                                    echo $statuts[$contact['statut']] ?? $contact['statut'];
                                    ?>
                                </span>
                                <span class="contact-date">Contacté le <?php echo formatDate($contact['created_at']); ?></span>
                            </div>
                        </div>

                        <div class="contact-project">
                            <h4>Projet : <?php echo htmlspecialchars($contact['titre']); ?></h4>
                            <div class="project-details">
                                <span class="category"><?php echo htmlspecialchars($contact['categorie_nom']); ?></span>
                                <span class="amount">💰 <?php echo number_format($contact['montant_recherche'], 0, ',', ' '); ?> €</span>
                                <span class="projet-statut status-badge status-<?php echo $contact['projet_statut']; ?>">
                                    <?php echo getStatusLabel($contact['projet_statut']); ?>
                                </span>
                            </div>
                        </div>

                        <div class="contact-actions">
                            <a href="../commun/messagerie.php?user_id=<?php echo $contact['id']; ?>" class="btn btn-primary">
                                💬 Envoyer un message
                            </a>
                            <a href="projet_detail.php?id=<?php echo $contact['projet_id']; ?>" class="btn btn-outline">
                                👁️ Voir le projet
                            </a>
                            
                            <?php if ($contact['statut'] === 'en_attente'): ?>
                                <span class="text-muted">⏳ En attente de réponse</span>
                            <?php elseif ($contact['statut'] === 'accepte'): ?>
                                <span class="text-success">✅ Le porteur a accepté votre contact</span>
                            <?php elseif ($contact['statut'] === 'refuse'): ?>
                                <span class="text-danger">❌ Le porteur a décliné votre contact</span>
                            <?php endif; ?>
                        </div>

                        <?php if ($contact['nb_messages'] > 0): ?>
                            <div class="contact-messages">
                                <small>💬 <?php echo $contact['nb_messages']; ?> message(s) échangé(s)</small>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>Vous n'avez contacté aucun porteur pour le moment.</p>
                    <p class="text-muted">Explorez les projets et contactez les porteurs qui vous intéressent.</p>
                    <div class="empty-actions">
                        <a href="projets.php" class="btn btn-primary">🔍 Découvrir des projets</a>
                        <a href="recherche.php" class="btn btn-outline">🎯 Recherche avancée</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>