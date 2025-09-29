<?php
require_once '../../includes/auth_check.php';
require_once '../../includes/admin_check.php';
requireAdmin();
include '../../config/database.php';

// Statistiques globales
$query = "SELECT * FROM vue_statistiques_globales";
$stmt = $db->prepare($query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Derniers utilisateurs inscrits
$query = "SELECT u.*, 
                 CASE 
                     WHEN u.type = 'porteur' THEN p.nom_entreprise
                     WHEN u.type = 'investisseur' THEN i.type_investisseur
                     ELSE 'Administrateur'
                 END as detail
          FROM users u 
          LEFT JOIN porteurs p ON u.id = p.user_id 
          LEFT JOIN investisseurs i ON u.id = i.user_id 
          ORDER BY u.created_at DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$nouveaux_utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Projets en attente de validation
$query = "SELECT p.*, u.prenom, u.nom, c.nom as categorie_nom 
          FROM projets p 
          JOIN porteurs pt ON p.porteur_id = pt.id 
          JOIN users u ON pt.user_id = u.id 
          LEFT JOIN categories c ON p.categorie_id = c.id 
          WHERE p.statut = 'en_attente' 
          ORDER BY p.created_at DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$projets_attente = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <!-- Sidebar Admin -->
    <aside class="dashboard-sidebar">
        <div class="user-info">
            <div class="user-avatar admin">
                <?php echo strtoupper(substr($_SESSION['user_prenom'], 0, 1) . substr($_SESSION['user_nom'], 0, 1)); ?>
            </div>
            <h3><?php echo htmlspecialchars($_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom']); ?></h3>
            <p>Administrateur</p>
        </div>
        
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item active">
                📊 Tableau de bord
            </a>
            <a href="utilisateurs.php" class="nav-item">
                👥 Utilisateurs
            </a>
            <a href="projets.php" class="nav-item">
                📋 Projets
            </a>
            <a href="statistiques.php" class="nav-item">
                📈 Statistiques
            </a>
            <a href="parametres.php" class="nav-item">
                ⚙️ Paramètres
            </a>
            <a href="../../actions/auth/logout.php" class="nav-item logout">
                🚪 Déconnexion
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dashboard-header">
            <h1>Tableau de bord Administrateur</h1>
            <p>Gestion de la plateforme Invest Meet</p>
        </div>

        <!-- Statistiques globales -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_porteurs'] ?? 0; ?></h3>
                    <p>Porteurs</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💼</div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_investisseurs'] ?? 0; ?></h3>
                    <p>Investisseurs</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🚀</div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_projets_actifs'] ?? 0; ?></h3>
                    <p>Projets actifs</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_projets_finances'] ?? 0; ?></h3>
                    <p>Projets financés</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats['total_montant_recherche'] ?? 0, 0, ',', ' '); ?> €</h3>
                    <p>Montant recherché</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💵</div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats['total_montant_collecte'] ?? 0, 0, ',', ' '); ?> €</h3>
                    <p>Montant collecté</p>
                </div>
            </div>
        </div>

        <!-- Actions rapides admin -->
        <div class="quick-actions">
            <h2>Actions rapides</h2>
            <div class="actions-grid">
                <a href="utilisateurs.php" class="action-card">
                    <div class="action-icon">👥</div>
                    <h3>Gérer les utilisateurs</h3>
                    <p>Visualisez et gérez tous les utilisateurs</p>
                </a>
                <a href="projets.php" class="action-card">
                    <div class="action-icon">📋</div>
                    <h3>Modérer les projets</h3>
                    <p>Validez ou modérez les projets soumis</p>
                </a>
                <a href="statistiques.php" class="action-card">
                    <div class="action-icon">📈</div>
                    <h3>Voir les statistiques</h3>
                    <p>Analyses détaillées de la plateforme</p>
                </a>
                <a href="parametres.php" class="action-card">
                    <div class="action-icon">⚙️</div>
                    <h3>Paramètres</h3>
                    <p>Configurez la plateforme</p>
                </a>
            </div>
        </div>

        <div class="admin-sections">
            <!-- Projets en attente -->
            <div class="recent-section">
                <div class="section-header">
                    <h2>Projets en attente de validation</h2>
                    <a href="projets.php?filter=attente" class="view-all">Voir tout</a>
                </div>
                
                <?php if (!empty($projets_attente)): ?>
                    <div class="admin-list">
                        <?php foreach ($projets_attente as $projet): ?>
                            <div class="admin-item">
                                <div class="item-main">
                                    <h4><?php echo htmlspecialchars($projet['titre']); ?></h4>
                                    <p>Par <?php echo htmlspecialchars($projet['prenom'] . ' ' . $projet['nom']); ?></p>
                                    <span class="category"><?php echo htmlspecialchars($projet['categorie_nom']); ?></span>
                                </div>
                                <div class="item-actions">
                                    <a href="projet_detail.php?id=<?php echo $projet['id']; ?>" class="btn btn-small">Voir</a>
                                    <a href="../../actions/admin/valider_projet.php?id=<?php echo $projet['id']; ?>&action=valider" class="btn btn-primary btn-small">Valider</a>
                                    <a href="../../actions/admin/valider_projet.php?id=<?php echo $projet['id']; ?>&action=rejeter" class="btn btn-outline btn-small">Rejeter</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <p>Aucun projet en attente de validation.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Nouveaux utilisateurs -->
            <div class="recent-section">
                <div class="section-header">
                    <h2>Nouveaux utilisateurs</h2>
                    <a href="utilisateurs.php" class="view-all">Voir tout</a>
                </div>
                
                <?php if (!empty($nouveaux_utilisateurs)): ?>
                    <div class="admin-list">
                        <?php foreach ($nouveaux_utilisateurs as $user): ?>
                            <div class="admin-item">
                                <div class="item-main">
                                    <h4><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></h4>
                                    <p><?php echo htmlspecialchars($user['email']); ?></p>
                                    <span class="user-type type-<?php echo $user['type']; ?>">
                                        <?php 
                                        $types = [
                                            'porteur' => 'Porteur',
                                            'investisseur' => 'Investisseur', 
                                            'admin' => 'Admin'
                                        ];
                                        echo $types[$user['type']] ?? $user['type'];
                                        ?>
                                    </span>
                                    <?php if ($user['detail'] && $user['type'] !== 'admin'): ?>
                                        <small><?php echo htmlspecialchars($user['detail']); ?></small>
                                    <?php endif; ?>
                                </div>
                                <div class="item-meta">
                                    <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <p>Aucun nouvel utilisateur.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>